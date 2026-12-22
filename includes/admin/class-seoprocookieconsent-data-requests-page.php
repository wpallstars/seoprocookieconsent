<?php
/**
 * Admin controller for Tools → Personal Data Requests: menu, assets, POST
 * workflow handlers, redirect notices and requester follow-up emails.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 * SPDX-FileCopyrightText: 2026 Marcus Quinn
 * Additional terms (GPL-3.0 section 7(b)): ATTRIBUTION.txt
 * Provenance: wpas-647035161c3dc0ef. Copies, even of part, keep these lines.
 *
 * @package SEOProCookieConsent
 * @since 1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

final class SEOProCookieConsent_Data_Requests_Page {

    const PAGE = 'seoprocookieconsent-requests';
    const ACTION = 'seoprocookieconsent_data_request_action';
    const NOTICE_ARG = 'spcc_dsar_msg';

    /** Registered screen hook suffix. @var string */
    private static $hook = '';

    /** Register admin menu, theme screen hook and POST handler. */
    public static function boot() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'), 15);
        add_filter('seoprocookieconsent_admin_theme_screens', array(__CLASS__, 'theme_screens'));
        add_filter('removable_query_args', array(__CLASS__, 'removable_args'));
        add_action('admin_post_' . self::ACTION, array(__CLASS__, 'handle_post'));
    }

    /** Add Tools → Personal Data Requests (site admin only). */
    public static function menu() {
        if (is_network_admin()) {
            return;
        }
        $counts     = SEOProCookieConsent_Data_Request_Store::counts();
        $active     = (int) $counts['open'] + (int) $counts['awaiting_id'] + (int) $counts['in_progress'];
        $menu_title = __('Personal Data Requests', 'seoprocookieconsent');
        if ($active > 0) {
            $menu_title .= ' <span class="awaiting-mod">' . (int) $active . '</span>';
        }
        self::$hook = (string) add_management_page(
            __('Personal Data Requests', 'seoprocookieconsent'),
            $menu_title,
            'manage_options',
            self::PAGE,
            array(__CLASS__, 'render')
        );
    }

    /**
     * Join the shared Light / Dark / System admin colour mode before head paint.
     *
     * @param string[] $screens Registered screen hooks.
     * @return string[]
     */
    public static function theme_screens($screens) {
        $screens   = (array) $screens;
        $screens[] = 'tools_page_' . self::PAGE;
        if ('' !== self::$hook) {
            $screens[] = self::$hook;
        }
        return array_values(array_unique($screens));
    }

    /**
     * Enqueue the shared plugin header stylesheet and screen styles.
     *
     * @param string $hook Current admin screen hook.
     */
    public static function enqueue($hook) {
        if ($hook !== self::$hook && 'tools_page_' . self::PAGE !== $hook) {
            return;
        }
        SEOProCookieConsent_Admin_Manager::enqueue_header();
        $css = 'assets/css/data-requests-admin.css';
        wp_enqueue_style(
            'seoprocookieconsent-data-requests-admin',
            SEOProCookieConsent::asset_url($css),
            array('seoprocookieconsent-header'),
            SEOProCookieConsent_Setup::asset_version($css)
        );
    }

    /**
     * Remove one-shot notice query arg after redirect.
     *
     * @param string[] $args Removable args.
     * @return string[]
     */
    public static function removable_args($args) {
        $args[] = self::NOTICE_ARG;
        return $args;
    }

    /** Handle POST workflow actions on a request. */
    public static function handle_post() {
        if (!current_user_can('manage_options') || is_network_admin()) {
            wp_die(esc_html__('You cannot manage personal data requests.', 'seoprocookieconsent'), '', array('response' => 403));
        }
        check_admin_referer(self::ACTION);

        $id   = isset($_POST['request_id']) ? absint($_POST['request_id']) : 0;
        $op   = isset($_POST['operation']) ? sanitize_key(wp_unslash($_POST['operation'])) : '';
        $row  = SEOProCookieConsent_Data_Request_Store::get($id);
        $user = wp_get_current_user();
        $who  = $user instanceof WP_User && '' !== $user->user_login ? $user->user_login : 'admin';

        if (!$row) {
            self::redirect(array(self::NOTICE_ARG => 'not_found'));
            return;
        }
        self::dispatch_post($op, $id, $row, $who);
    }

    /** Render the list screen or one request's detail screen. */
    public static function render() {
        if (!current_user_can('manage_options') || is_network_admin()) {
            wp_die(esc_html__('You cannot view personal data requests.', 'seoprocookieconsent'), '', array('response' => 403));
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation parameters.
        $req_id = isset($_GET['request']) ? absint($_GET['request']) : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter parameter.
        $status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : 'all';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination parameter.
        $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;

        echo '<div class="wrap spcc-wrap">';
        SEOProCookieConsent_Admin_Manager::render_header();
        self::render_notice();
        if ($req_id > 0) {
            SEOProCookieConsent_Data_Requests_View::render_detail($req_id);
        } else {
            SEOProCookieConsent_Data_Requests_View::render_list($status, $paged);
        }
        echo '</div>';
    }

    /**
     * Dispatch a validated POST operation to its handler.
     *
     * @param string              $op  Operation key.
     * @param int                 $id  Request ID.
     * @param array<string,mixed> $row Hydrated row.
     * @param string              $who Acting admin login.
     */
    private static function dispatch_post($op, $id, array $row, $who) {
        if ('request_id' === $op) {
            self::op_request_id($id, $row, $who);
        } elseif ('resume_verified' === $op) {
            self::op_resume_verified($id, $who);
        } elseif ('wp_export' === $op || 'wp_erase' === $op) {
            self::op_wp_core($op, $id, $who);
        } elseif ('update' === $op) {
            self::op_update($id, $row, $who);
        } else {
            self::redirect(array('request' => $id));
        }
    }

    /**
     * Send proof-of-identity email and pause the 4-week statutory clock.
     *
     * @param int                 $id  Request ID.
     * @param array<string,mixed> $row Hydrated row.
     * @param string              $who Acting admin login.
     */
    private static function op_request_id($id, array $row, $who) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $custom = isset($_POST['id_message']) ? sanitize_textarea_field(wp_unslash($_POST['id_message'])) : '';
        $sent   = self::send_identity_request_email($row, $custom);
        SEOProCookieConsent_Data_Request_Store::update(
            $id,
            array(
                'status'          => 'awaiting_id',
                'identity_status' => 'proof_requested',
                'event'           => 'proof_requested',
                'note'            => $sent
                    ? __('Sent additional proof of identity request email; 4-week clock paused.', 'seoprocookieconsent')
                    : __('Marked awaiting proof of identity (email failed to send); 4-week clock paused.', 'seoprocookieconsent'),
            ),
            $who
        );
        self::redirect(array('request' => $id, self::NOTICE_ARG => $sent ? 'id_requested' : 'mail_failed'));
    }

    /**
     * Mark identity verified and resume the 4-week statutory clock.
     *
     * @param int    $id  Request ID.
     * @param string $who Acting admin login.
     */
    private static function op_resume_verified($id, $who) {
        SEOProCookieConsent_Data_Request_Store::update(
            $id,
            array(
                'status'          => 'in_progress',
                'identity_status' => 'proof_verified',
                'event'           => 'proof_verified',
                'note'            => __('Identity and authority verified; statutory clock resumed.', 'seoprocookieconsent'),
            ),
            $who
        );
        self::redirect(array('request' => $id, self::NOTICE_ARG => 'proof_verified'));
    }

    /**
     * Create a confirmed WordPress Core Export or Erase request.
     *
     * @param string $op  Operation: wp_export or wp_erase.
     * @param int    $id  Request ID.
     * @param string $who Acting admin login.
     */
    private static function op_wp_core($op, $id, $who) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        if ('wp_erase' === $op && empty($_POST['confirm_verified_erase'])) {
            self::redirect(array('request' => $id, self::NOTICE_ARG => 'confirm_erase_required'));
            return;
        }
        $wp_action = 'wp_export' === $op ? 'export_personal_data' : 'remove_personal_data';
        $ok_notice = 'wp_export' === $op ? 'wp_export_created' : 'wp_erase_created';
        $res       = SEOProCookieConsent_Data_Request_Matcher::create_wp_core_request($id, $wp_action, $who);
        self::redirect(array('request' => $id, self::NOTICE_ARG => is_wp_error($res) ? 'wp_error' : $ok_notice));
    }

    /**
     * Update status, identity state, refusal reason, extension and optional requester email.
     *
     * @param int                 $id  Request ID.
     * @param array<string,mixed> $row Hydrated row.
     * @param string              $who Acting admin login.
     */
    private static function op_update($id, array $row, $who) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $status      = isset($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : (string) $row['status'];
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $id_status   = isset($_POST['identity_status']) ? sanitize_key(wp_unslash($_POST['identity_status'])) : (string) $row['identity_status'];
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $reason      = isset($_POST['outcome_reason']) ? sanitize_key(wp_unslash($_POST['outcome_reason'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $extend_days = isset($_POST['extend_days']) ? absint($_POST['extend_days']) : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $note        = isset($_POST['admin_note']) ? sanitize_textarea_field(wp_unslash($_POST['admin_note'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $send_reply  = !empty($_POST['send_reply']);

        $updated = SEOProCookieConsent_Data_Request_Store::update(
            $id,
            array(
                'status'          => $status,
                'identity_status' => $id_status,
                'outcome_reason'  => $reason,
                'extend_days'     => $extend_days,
                'note'            => $note,
                'event'           => $extend_days > 0 ? 'extended' : ('status_' . $status),
            ),
            $who
        );
        if (is_wp_error($updated)) {
            self::redirect(array('request' => $id, self::NOTICE_ARG => 'update_failed'));
            return;
        }
        $notice = 'updated';
        if ($send_reply && '' !== trim($note) && !self::send_outcome_email($updated, $note)) {
            $notice = 'mail_failed';
        }
        self::redirect(array('request' => $id, self::NOTICE_ARG => $notice));
    }

    /**
     * Send an email asking for proportionate proof of identity (and signed
     * third-party written authority when applicable).
     *
     * @param array<string,mixed> $row    Request row.
     * @param string              $custom Optional admin note.
     * @return bool
     */
    private static function send_identity_request_email(array $row, $custom) {
        $site    = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Identity verification needed for request %2$s', 'seoprocookieconsent'), $site, (string) $row['reference']);
        $lines   = array(
            /* translators: %s: requester name. */
            sprintf(__('Hello %s,', 'seoprocookieconsent'), (string) $row['requester_name']),
            '',
            /* translators: 1: request reference, 2: site name. */
            sprintf(__('To protect personal data before processing your request (%1$s) on %2$s, we need to confirm your identity.', 'seoprocookieconsent'), (string) $row['reference'], $site),
        );
        if ('other' === $row['on_behalf_of']) {
            $lines[] = __('Because you are acting on behalf of someone else, please also provide signed written authorisation from the data subject confirming you are authorised to make this request (this also applies to spouses and relatives).', 'seoprocookieconsent');
        }
        if ('' !== trim($custom)) {
            $lines[] = '';
            $lines[] = $custom;
        }
        $lines[] = '';
        $lines[] = __('Please reply to this email with proportionate confirmation of your identity. Do not send passwords or payment card details.', 'seoprocookieconsent');
        $lines[] = __('Our four-week response period is paused while we wait for confirmation and will resume as soon as we receive it.', 'seoprocookieconsent');

        $headers = array('Reply-To: ' . SEOProCookieConsent_Data_Request_UI::notification_email());
        return (bool) wp_mail((string) $row['requester_email'], $subject, implode("\n", $lines), $headers);
    }

    /**
     * Send an admin response / outcome note to the requester.
     *
     * @param array<string,mixed> $row  Updated row.
     * @param string              $note Response message.
     * @return bool
     */
    private static function send_outcome_email(array $row, $note) {
        $site      = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $st_labels = SEOProCookieConsent_Data_Requests_View::status_labels();
        $st_label  = $st_labels[(string) $row['status']] ?? (string) $row['status'];
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Progress on personal data request %2$s', 'seoprocookieconsent'), $site, (string) $row['reference']);
        $lines   = array(
            /* translators: %s: requester name. */
            sprintf(__('Hello %s,', 'seoprocookieconsent'), (string) $row['requester_name']),
            '',
            /* translators: 1: request reference, 2: status label. */
            sprintf(__('Current status of your personal data request (%1$s): %2$s.', 'seoprocookieconsent'), (string) $row['reference'], $st_label),
            '',
            $note,
        );
        $headers = array('Reply-To: ' . SEOProCookieConsent_Data_Request_UI::notification_email());
        return (bool) wp_mail((string) $row['requester_email'], $subject, implode("\n", $lines), $headers);
    }

    /**
     * Redirect back to Tools → Personal Data Requests.
     *
     * @param array<string,mixed> $args Query arguments.
     */
    private static function redirect(array $args) {
        wp_safe_redirect(add_query_arg(array_merge(array('page' => self::PAGE), $args), admin_url('tools.php')));
        exit;
    }

    /** Render one-shot status notice after redirect. */
    private static function render_notice() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only message code stripped by removable_query_args.
        $code = isset($_GET[self::NOTICE_ARG]) ? sanitize_key(wp_unslash($_GET[self::NOTICE_ARG])) : '';
        if ('' === $code) {
            return;
        }
        $messages = array(
            'updated'                => array('success', __('Request updated.', 'seoprocookieconsent')),
            'id_requested'           => array('success', __('Proof-of-identity email sent and 4-week deadline paused.', 'seoprocookieconsent')),
            'proof_verified'         => array('success', __('Identity marked verified and 4-week deadline resumed.', 'seoprocookieconsent')),
            'wp_export_created'      => array('success', __('WordPress Export Personal Data request created. Run the export under Tools → Export Personal Data.', 'seoprocookieconsent')),
            'wp_erase_created'       => array('success', __('WordPress Erase Personal Data request created. Complete erasure under Tools → Erase Personal Data.', 'seoprocookieconsent')),
            'confirm_erase_required' => array('warning', __('Tick the verification safeguard checkbox before creating a WordPress erasure request.', 'seoprocookieconsent')),
            'wp_error'               => array('warning', __('Could not create the WordPress privacy request (a matching open request may already exist under Tools → Export/Erase Personal Data).', 'seoprocookieconsent')),
            'mail_failed'            => array('warning', __('Status updated, but the email could not be sent. Check your site mail settings.', 'seoprocookieconsent')),
            'update_failed'          => array('warning', __('Could not update this request.', 'seoprocookieconsent')),
            'not_found'              => array('warning', __('Request not found.', 'seoprocookieconsent')),
        );
        if (!isset($messages[$code])) {
            return;
        }
        list($kind, $text) = $messages[$code];
        $class             = 'warning' === $kind ? 'spcc-dsar-admin__callout spcc-dsar-admin__callout--warning' : 'spcc-dsar-admin__callout';
        echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($text) . '</p></div>';
    }
}
