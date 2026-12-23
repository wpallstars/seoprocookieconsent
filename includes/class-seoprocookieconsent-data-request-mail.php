<?php
/**
 * Email notifications, verification link confirmation pages and WP-CLI commands
 * for Personal Data Requests (DSAR).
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

final class SEOProCookieConsent_Data_Request_Mail {

    /** Handle ?spcc_dsar_verify=<token> GET confirmation page and POST confirmation. */
    public static function handle_verification() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- one-time 256-bit verification token in email link.
        if (empty($_GET[SEOProCookieConsent_Data_Request::VERIFY_ARG])) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated strictly as 64 lowercase hex chars below.
        $token = is_string($_GET[SEOProCookieConsent_Data_Request::VERIFY_ARG]) ? trim(wp_unslash($_GET[SEOProCookieConsent_Data_Request::VERIFY_ARG])) : '';
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');

        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            wp_die(esc_html__('This verification link is invalid or has expired.', 'seoprocookieconsent'), esc_html__('Personal data request verification', 'seoprocookieconsent'), array('response' => 400));
        }
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
        if ('POST' === $method) {
            self::confirm_verification_post($token);
            return;
        }
        self::render_verification_page($token);
    }

    /**
     * Send one-time email verification link to the requester.
     *
     * @param array<string,mixed> $row Created row including plaintext token.
     */
    public static function send_verification_email(array $row) {
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $link = add_query_arg(SEOProCookieConsent_Data_Request::VERIFY_ARG, (string) $row['token'], home_url('/'));
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Confirm your personal data request (%2$s)', 'seoprocookieconsent'), $site, (string) $row['reference']);
        $body    = sprintf(
            /* translators: 1: requester name, 2: site name, 3: request reference, 4: verification URL. */
            __("Hello %1\$s,\n\nWe received a personal data request (%3\$s) on %2\$s using this email address.\n\nTo confirm you made this request, open the link below and choose \"Confirm my request\":\n%4\$s\n\nPlease note: confirming this link only verifies access to your email address. To protect personal data from unauthorised requests, we will verify your identity — and require signed written authorisation if you are acting for someone else — before disclosing, changing or deleting any personal data.\n\nThis link expires in 7 days. If you did not make this request, you can ignore this email and the unconfirmed submission will be deleted automatically.\n", 'seoprocookieconsent'),
            (string) $row['requester_name'],
            $site,
            (string) $row['reference'],
            $link
        );
        wp_mail((string) $row['requester_email'], $subject, $body);
    }

    /**
     * Send an email asking for proportionate proof of identity (and signed
     * third-party written authority when applicable).
     *
     * @param array<string,mixed> $row    Request row.
     * @param string              $custom Optional admin note.
     * @return bool
     */
    public static function send_identity_request_email(array $row, $custom) {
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
    public static function send_outcome_email(array $row, $note) {
        $site      = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $st_labels = SEOProCookieConsent_Data_Requests_List_View::status_labels();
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
     * WP-CLI: wp seoprocookieconsent requests list|show|status|purge|cleanup|health.
     *
     * @param array<int,string>    $args       Subcommand and positional arguments.
     * @param array<string,string> $assoc_args Flags.
     */
    public static function cli($args, $assoc_args) {
        $sub = isset($args[0]) ? (string) $args[0] : 'list';
        if ('list' === $sub) {
            self::cli_list($assoc_args);
        } elseif ('show' === $sub) {
            self::cli_show(isset($args[1]) ? absint($args[1]) : 0);
        } elseif ('status' === $sub) {
            self::cli_status($args, $assoc_args);
        } elseif ('purge' === $sub || 'cleanup' === $sub) {
            $res = SEOProCookieConsent_Data_Request_Lifecycle::cleanup();
            WP_CLI::success(sprintf('Cleanup complete: %d expired unverified, %d scrubbed, %d old logs deleted.', $res['expired'], $res['scrubbed'], $res['deleted_logs']));
        } elseif ('health' === $sub) {
            self::cli_health();
        } else {
            WP_CLI::error('Usage: wp seoprocookieconsent requests <list|show|status|purge|cleanup|health>');
        }
    }

    /**
     * Handle POST submission from the verification confirmation page.
     *
     * @param string $token Verified 64-hex query token.
     */
    private static function confirm_verification_post($token) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- signed one-time 256-bit token serves as capability proof.
        $posted = isset($_POST['spcc_dsar_token']) && is_string($_POST['spcc_dsar_token']) ? sanitize_text_field(wp_unslash($_POST['spcc_dsar_token'])) : '';
        if (!hash_equals($token, $posted)) {
            wp_die(esc_html__('Invalid verification confirmation.', 'seoprocookieconsent'), esc_html__('Personal data request verification', 'seoprocookieconsent'), array('response' => 400));
        }
        $verified = SEOProCookieConsent_Data_Request_Store::verify_token($token);
        if (is_wp_error($verified)) {
            wp_die(esc_html($verified->get_error_message()), esc_html__('Personal data request verification', 'seoprocookieconsent'), array('response' => 400));
        }
        self::send_admin_notification($verified);
        self::send_confirmed_receipt($verified);

        /**
         * Fires once a requester confirms email ownership and the request
         * enters the open admin review queue.
         *
         * @since 1.1.0
         *
         * @param array<string,mixed> $verified Verified request row.
         */
        do_action('seoprocookieconsent_data_request_verified', $verified);

        $due  = wp_date(get_option('date_format'), (int) $verified['due_at']);
        $html = '<h1>' . esc_html__('Request confirmed', 'seoprocookieconsent') . '</h1>'
            . '<p>' . esc_html(sprintf(
                /* translators: 1: request reference, 2: target response date. */
                __('Thank you. Your personal data request (%1$s) has confirmed email ownership and been sent to our team. We will verify your identity (and written authorisation if acting for someone else) before releasing, changing or deleting any personal data, and reply without undue delay within four weeks (by %2$s).', 'seoprocookieconsent'),
                (string) $verified['reference'],
                (string) $due
            )) . '</p>'
            . '<p><a href="' . esc_url(home_url('/')) . '">' . esc_html__('Return to website', 'seoprocookieconsent') . '</a></p>';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every dynamic value above is escaped.
        wp_die($html, esc_html__('Request confirmed', 'seoprocookieconsent'), array('response' => 200));
    }

    /**
     * Render the scanner-safe GET confirmation page requiring a POST click.
     *
     * @param string $token 64-hex verification token.
     */
    private static function render_verification_page($token) {
        $row = SEOProCookieConsent_Data_Request_Store::find_by_token($token);
        if (!$row) {
            wp_die(esc_html__('This verification link is invalid, has already been used, or has expired.', 'seoprocookieconsent'), esc_html__('Personal data request verification', 'seoprocookieconsent'), array('response' => 404));
        }
        $labels     = SEOProCookieConsent_Data_Request_UI::request_type_options();
        $chosen     = array_values(array_intersect_key($labels, array_flip((array) $row['request_types'])));
        $action_url = add_query_arg(SEOProCookieConsent_Data_Request::VERIFY_ARG, $token, home_url('/'));
        $html       = '<h1>' . esc_html__('Confirm your personal data request', 'seoprocookieconsent') . '</h1>'
            . '<p>' . esc_html(sprintf(
                /* translators: 1: site name, 2: request reference. */
                __('Confirm that you submitted personal data request %2$s to %1$s.', 'seoprocookieconsent'),
                wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
                (string) $row['reference']
            )) . '</p>'
            . '<p><strong>' . esc_html__('Requested:', 'seoprocookieconsent') . '</strong> ' . esc_html(implode('; ', $chosen)) . '</p>'
            . '<form method="post" action="' . esc_url($action_url) . '">'
            . '<input type="hidden" name="spcc_dsar_token" value="' . esc_attr($token) . '" />'
            . '<p><button type="submit" class="button button-primary">' . esc_html__('Confirm my request', 'seoprocookieconsent') . '</button></p>'
            . '</form>';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every dynamic value above is escaped.
        wp_die($html, esc_html__('Confirm your personal data request', 'seoprocookieconsent'), array('response' => 200));
    }

    /**
     * Notify the configured privacy/admin email once email ownership is verified.
     *
     * @param array<string,mixed> $row Verified row.
     */
    private static function send_admin_notification(array $row) {
        $site  = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $link  = admin_url('tools.php?page=seoprocookieconsent-requests&request=' . (int) $row['id']);
        $due   = wp_date(get_option('date_format'), (int) $row['due_at']);
        $lines = array(
            /* translators: %s: request reference. */
            sprintf(__('Reference: %s', 'seoprocookieconsent'), (string) $row['reference']),
            /* translators: %s: due date. */
            sprintf(__('Response due by: %s (4 weeks)', 'seoprocookieconsent'), (string) $due),
            sprintf(
                /* translators: %s: "Myself" or "Someone else". */
                __('On behalf of: %s', 'seoprocookieconsent'),
                'other' === $row['on_behalf_of'] ? __('Someone else (requires signed written authorisation)', 'seoprocookieconsent') : __('Myself', 'seoprocookieconsent')
            ),
            /* translators: %s: comma-separated request types. */
            sprintf(__('Requested actions: %s', 'seoprocookieconsent'), implode(', ', (array) $row['request_types'])),
            /* translators: 1: requester name, 2: requester email. */
            sprintf(__('Requester: %1$s <%2$s>', 'seoprocookieconsent'), (string) $row['requester_name'], (string) $row['requester_email']),
            '',
            __('Review, verify identity and handle this request in WordPress (no data has been exported or erased automatically):', 'seoprocookieconsent'),
            $link,
        );
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Verified personal data request: %2$s', 'seoprocookieconsent'), $site, (string) $row['reference']);
        wp_mail(SEOProCookieConsent_Data_Request_UI::notification_email(), $subject, implode("\n", $lines));
    }

    /**
     * Send confirmation receipt to the requester after verification.
     *
     * @param array<string,mixed> $row Verified row.
     */
    private static function send_confirmed_receipt(array $row) {
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $due  = wp_date(get_option('date_format'), (int) $row['due_at']);
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Personal data request confirmed (%2$s)', 'seoprocookieconsent'), $site, (string) $row['reference']);
        $body    = sprintf(
            /* translators: 1: requester name, 2: request reference, 3: site name, 4: due date. */
            __("Hello %1\$s,\n\nYour personal data request (%2\$s) to %3\$s is confirmed.\n\nWe will reply without undue delay and within four weeks (by %4\$s). If we need additional proof of identity or written authorisation to protect personal data, we will contact you — the four-week clock pauses until we receive it.\n", 'seoprocookieconsent'),
            (string) $row['requester_name'],
            (string) $row['reference'],
            $site,
            (string) $due
        );
        wp_mail((string) $row['requester_email'], $subject, $body);
    }

    /**
     * WP-CLI list subcommand.
     *
     * @param array<string,string> $assoc_args CLI flags.
     */
    private static function cli_list(array $assoc_args) {
        $status = isset($assoc_args['status']) ? sanitize_key((string) $assoc_args['status']) : 'all';
        $page   = SEOProCookieConsent_Data_Request_Lifecycle::list_page($status, 1, 50);
        $items  = array();
        foreach ($page['rows'] as $row) {
            $items[] = array(
                'id'        => $row['id'],
                'reference' => $row['reference'],
                'status'    => $row['status'],
                'identity'  => $row['identity_status'],
                'email'     => $row['requester_email'],
                'types'     => implode(',', (array) $row['request_types']),
                'due'       => $row['due_at'] > 0 ? gmdate('Y-m-d', (int) $row['due_at']) : '-',
            );
        }
        if (!$items) {
            WP_CLI::log('No personal data requests found.');
            return;
        }
        \WP_CLI\Utils\format_items('table', $items, array('id', 'reference', 'status', 'identity', 'email', 'types', 'due'));
    }

    /**
     * WP-CLI show subcommand.
     *
     * @param int $id Request ID.
     */
    private static function cli_show($id) {
        $row = SEOProCookieConsent_Data_Request_Store::get($id);
        if (!$row) {
            WP_CLI::error('Request not found.');
            return;
        }
        WP_CLI::log((string) wp_json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * WP-CLI status subcommand.
     *
     * @param array<int,string>    $args       Positional args.
     * @param array<string,string> $assoc_args Named flags.
     */
    private static function cli_status(array $args, array $assoc_args) {
        $id     = isset($args[1]) ? absint($args[1]) : 0;
        $status = isset($args[2]) ? sanitize_key((string) $args[2]) : '';
        $note   = isset($assoc_args['note']) ? (string) $assoc_args['note'] : '';
        $reason = isset($assoc_args['reason']) ? sanitize_key((string) $assoc_args['reason']) : '';
        $result = SEOProCookieConsent_Data_Request_Store::update($id, array('status' => $status, 'note' => $note, 'outcome_reason' => $reason), 'wp-cli');
        if (is_wp_error($result)) {
            WP_CLI::error($result->get_error_message());
            return;
        }
        WP_CLI::success(sprintf('Updated %s to %s.', (string) $result['reference'], (string) $result['status']));
    }

    /** WP-CLI health subcommand: cron scheduling, last cleanup receipt and Turnstile state. */
    private static function cli_health() {
        $health    = SEOProCookieConsent_Data_Request_Lifecycle::cron_health();
        $turnstile = SEOProCookieConsent_Data_Request_Turnstile::config();
        $payload   = array(
            'schema_ready'     => SEOProCookieConsent_Data_Request_Store::ready(),
            'cron_next_utc'    => $health['next_run'] > 0 ? gmdate('c', $health['next_run']) : null,
            'cron_overdue'     => $health['overdue'],
            'last_cleanup'     => $health['last'],
            'turnstile_active' => '' !== $turnstile['site_key'],
            'turnstile_source' => $turnstile['source'],
        );
        WP_CLI::log((string) wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
