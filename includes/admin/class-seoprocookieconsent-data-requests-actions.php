<?php
/**
 * Admin POST workflow actions for Tools → Personal Data Requests.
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

final class SEOProCookieConsent_Data_Requests_Actions {

    /** Handle POST workflow actions on a request. */
    public static function handle_post() {
        if (!current_user_can('manage_options') || is_network_admin()) {
            wp_die(esc_html__('You cannot manage personal data requests.', 'seoprocookieconsent'), '', array('response' => 403));
        }
        check_admin_referer(SEOProCookieConsent_Data_Requests_Page::ACTION);

        $id  = isset($_POST['request_id']) ? absint($_POST['request_id']) : 0;
        $op  = self::post_key('operation', '');
        $row = SEOProCookieConsent_Data_Request_Store::get($id);
        if (!$row) {
            self::redirect(array(SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => 'not_found'));
            return;
        }
        $user = wp_get_current_user();
        self::dispatch_post($op, $id, $row, $user->user_login ?: 'admin');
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
            self::op_resume_verified($id, $row, $who);
        } elseif ('wp_export' === $op || 'wp_erase' === $op) {
            self::op_wp_core($op, $id, $row, $who);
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
        $sent   = SEOProCookieConsent_Data_Request_Mail::send_identity_request_email($row, $custom);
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
        self::redirect(array('request' => $id, SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => $sent ? 'id_requested' : 'mail_failed'));
    }

    /**
     * Mark identity verified (with explicit checks) and resume the 4-week clock.
     *
     * @param int                 $id  Request ID.
     * @param array<string,mixed> $row Hydrated row.
     * @param string              $who Acting admin login.
     */
    private static function op_resume_verified($id, array $row, $who) {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $checked_id   = !empty($_POST['confirm_id_checked']);
        $checked_auth = 'other' !== (string) $row['on_behalf_of'] || !empty($_POST['confirm_authority_checked']);
        $method       = isset($_POST['verify_method']) ? sanitize_text_field(wp_unslash($_POST['verify_method'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        if (!$checked_id || !$checked_auth) {
            self::redirect(array('request' => $id, SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => 'confirm_verify_required'));
            return;
        }
        $note = '' !== $method
            ? sprintf(/* translators: %s: identity verification method note. */ __('Identity and authority verified (%s); statutory clock resumed.', 'seoprocookieconsent'), $method)
            : __('Identity and authority verified; statutory clock resumed.', 'seoprocookieconsent');
        SEOProCookieConsent_Data_Request_Store::update(
            $id,
            array(
                'status'          => 'in_progress',
                'identity_status' => 'proof_verified',
                'event'           => 'proof_verified',
                'note'            => $note,
            ),
            $who
        );
        self::redirect(array('request' => $id, SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => 'proof_verified'));
    }

    /**
     * Create a confirmed WordPress Core Export or Erase request after identity verification.
     *
     * @param string              $op  Operation: wp_export or wp_erase.
     * @param int                 $id  Request ID.
     * @param array<string,mixed> $row Hydrated row.
     * @param string              $who Acting admin login.
     */
    private static function op_wp_core($op, $id, array $row, $who) {
        $guard = self::wp_core_guard_error($op, $row);
        if ('' !== $guard) {
            self::redirect(array('request' => $id, SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => $guard));
            return;
        }
        $wp_action = 'wp_export' === $op ? 'export_personal_data' : 'remove_personal_data';
        $ok_notice = 'wp_export' === $op ? 'wp_export_created' : 'wp_erase_created';
        $res       = SEOProCookieConsent_Data_Request_Matcher::create_wp_core_request($id, $wp_action, $who);
        self::redirect(array('request' => $id, SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => is_wp_error($res) ? 'wp_error' : $ok_notice));
    }

    /**
     * Check verification and confirmation prerequisites for WP Core Export/Erase handoff.
     *
     * @param string              $op  Operation: wp_export or wp_erase.
     * @param array<string,mixed> $row Hydrated row.
     * @return string Error notice code, or '' when all checks pass.
     */
    private static function wp_core_guard_error($op, array $row) {
        if ('proof_verified' !== (string) ($row['identity_status'] ?? '')) {
            return 'verify_identity_first';
        }
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $is_export = 'wp_export' === $op;
        if (empty($_POST[$is_export ? 'confirm_verified_export' : 'confirm_verified_erase'])) {
            return $is_export ? 'confirm_export_required' : 'confirm_erase_required';
        }
        if ('other' === (string) $row['on_behalf_of'] && empty($_POST['confirm_written_authority'])) {
            return 'confirm_authority_required';
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        return '';
    }

    /**
     * Update status, identity state, refusal reason, extension and optional requester email.
     *
     * @param int                 $id  Request ID.
     * @param array<string,mixed> $row Hydrated row.
     * @param string              $who Acting admin login.
     */
    private static function op_update($id, array $row, $who) {
        $input   = self::read_update_input($row);
        $changes = $input['changes'];
        if ('completed' === $changes['status'] && 'proof_verified' !== $changes['identity_status'] && '' === (string) $changes['outcome_reason']) {
            self::redirect(array('request' => $id, SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => 'verify_before_complete'));
            return;
        }
        $updated = SEOProCookieConsent_Data_Request_Store::update($id, $changes, $who);
        if (is_wp_error($updated)) {
            self::redirect(array('request' => $id, SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => 'update_failed'));
            return;
        }
        $notice = 'updated';
        if ($input['send_reply'] && '' !== trim($input['note']) && !SEOProCookieConsent_Data_Request_Mail::send_outcome_email($updated, $input['note'])) {
            $notice = 'mail_failed';
        }
        self::redirect(array('request' => $id, SEOProCookieConsent_Data_Requests_Page::NOTICE_ARG => $notice));
    }

    /**
     * Read and sanitize workflow update POST fields.
     *
     * @param array<string,mixed> $row Current row.
     * @return array{changes:array<string,mixed>,note:string,send_reply:bool}
     */
    private static function read_update_input(array $row) {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        $status      = self::post_key('status', (string) $row['status']);
        $id_status   = self::post_key('identity_status', (string) $row['identity_status']);
        $reason      = self::post_key('outcome_reason', '');
        $extend_days = isset($_POST['extend_days']) ? absint($_POST['extend_days']) : 0;
        $note        = isset($_POST['admin_note']) ? sanitize_textarea_field(wp_unslash($_POST['admin_note'])) : '';
        $send_reply  = !empty($_POST['send_reply']);
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        return array(
            'changes'    => array(
                'status'          => $status,
                'identity_status' => $id_status,
                'outcome_reason'  => $reason,
                'extend_days'     => $extend_days,
                'note'            => $note,
                'event'           => $extend_days > 0 ? 'extended' : ('status_' . $status),
            ),
            'note'       => $note,
            'send_reply' => $send_reply,
        );
    }

    /**
     * Read and sanitize a POST key string with fallback.
     *
     * @param string $field   POST key name.
     * @param string $default Fallback value.
     * @return string
     */
    private static function post_key($field, $default) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_post().
        return isset($_POST[$field]) ? sanitize_key(wp_unslash($_POST[$field])) : $default;
    }

    /**
     * Redirect back to Tools → Personal Data Requests.
     *
     * @param array<string,mixed> $args Query arguments.
     */
    private static function redirect(array $args) {
        wp_safe_redirect(add_query_arg(array_merge(array('page' => SEOProCookieConsent_Data_Requests_Page::PAGE), $args), admin_url('tools.php')));
        exit;
    }
}
