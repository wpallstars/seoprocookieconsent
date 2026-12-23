<?php
/**
 * Admin controller for Tools → Personal Data Requests: menu, assets, notices
 * and view dispatch.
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
        add_action('admin_post_' . self::ACTION, array('SEOProCookieConsent_Data_Requests_Actions', 'handle_post'));
        add_action('admin_post_seoprocookieconsent_data_requests_cleanup', array(__CLASS__, 'handle_cleanup'));
    }

    /** Handle manual on-demand retention cleanup from the list screen. */
    public static function handle_cleanup() {
        if (!current_user_can('manage_options') || is_network_admin()) {
            wp_die(esc_html__('You cannot manage personal data requests.', 'seoprocookieconsent'), '', array('response' => 403));
        }
        check_admin_referer('seoprocookieconsent_data_requests_cleanup');
        SEOProCookieConsent_Data_Request_Lifecycle::cleanup();
        wp_safe_redirect(add_query_arg(array('page' => self::PAGE, self::NOTICE_ARG => 'cleanup_done'), admin_url('tools.php')));
        exit;
    }

    /** Add Tools → Personal Data Requests (site admin only). */
    public static function menu() {
        if (is_network_admin()) {
            return;
        }
        $counts     = SEOProCookieConsent_Data_Request_Lifecycle::counts();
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
            SEOProCookieConsent_Data_Requests_List_View::render_list($status, $paged);
        }
        echo '</div>';
    }

    /** Render one-shot status notice after redirect. */
    private static function render_notice() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only message code stripped by removable_query_args.
        $code = isset($_GET[self::NOTICE_ARG]) ? sanitize_key(wp_unslash($_GET[self::NOTICE_ARG])) : '';
        if ('' === $code) {
            return;
        }
        $messages = array(
            'updated'                    => array('success', __('Request updated.', 'seoprocookieconsent')),
            'cleanup_done'               => array('success', __('Retention cleanup ran and updated the last-run record.', 'seoprocookieconsent')),
            'id_requested'               => array('success', __('Proof-of-identity email sent and 4-week deadline paused.', 'seoprocookieconsent')),
            'proof_verified'             => array('success', __('Identity marked verified and 4-week deadline resumed.', 'seoprocookieconsent')),
            'wp_export_created'          => array('success', __('WordPress Export Personal Data request created. Run the export under Tools → Export Personal Data.', 'seoprocookieconsent')),
            'wp_erase_created'           => array('success', __('WordPress Erase Personal Data request created. Complete erasure under Tools → Erase Personal Data.', 'seoprocookieconsent')),
            'verify_identity_first'      => array('warning', __('Mark requester identity and authority verified before creating a WordPress export or erasure request.', 'seoprocookieconsent')),
            'confirm_verify_required'    => array('warning', __('Tick all required identity and authority confirmation boxes before marking this request verified.', 'seoprocookieconsent')),
            'confirm_export_required'    => array('warning', __('Tick the verification safeguard checkbox before creating a WordPress export request.', 'seoprocookieconsent')),
            'confirm_erase_required'     => array('warning', __('Tick the verification safeguard checkbox before creating a WordPress erasure request.', 'seoprocookieconsent')),
            'confirm_authority_required' => array('warning', __('Confirm signed written third-party authorisation before exporting or erasing another person\'s data.', 'seoprocookieconsent')),
            'verify_before_complete'     => array('warning', __('Verify identity before marking a fulfilled request completed, or select a closure/refusal reason if no personal data was disclosed or deleted.', 'seoprocookieconsent')),
            'wp_error'                   => array('warning', __('Could not create the WordPress privacy request (a matching open request may already exist under Tools → Export/Erase Personal Data).', 'seoprocookieconsent')),
            'mail_failed'                => array('warning', __('Status updated, but the email could not be sent. Check your site mail settings.', 'seoprocookieconsent')),
            'update_failed'              => array('warning', __('Could not update this request.', 'seoprocookieconsent')),
            'not_found'                  => array('warning', __('Request not found.', 'seoprocookieconsent')),
        );
        if (!isset($messages[$code])) {
            return;
        }
        list($kind, $text) = $messages[$code];
        $class             = 'warning' === $kind ? 'spcc-dsar-admin__callout spcc-dsar-admin__callout--warning' : 'spcc-dsar-admin__callout';
        echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($text) . '</p></div>';
    }
}
