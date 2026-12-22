<?php
/**
 * Read-only site record matching, WordPress Core privacy request bridge, and
 * formula-safe CSV export for Personal Data Requests (DSAR).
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

final class SEOProCookieConsent_Data_Request_Matcher {

    /**
     * Primary email address of the data subject for lookups and WP Core requests.
     *
     * @param array<string,mixed> $row Hydrated row.
     * @return string
     */
    public static function target_email(array $row) {
        if ('other' === ($row['on_behalf_of'] ?? '') && !empty($row['subject_email'])) {
            return (string) $row['subject_email'];
        }
        return (string) ($row['requester_email'] ?? '');
    }

    /**
     * Create a WordPress Core Export or Erase personal data request after
     * explicit administrator verification. Never deletes data automatically.
     *
     * @param int    $id     Request ID.
     * @param string $action WordPress action: export_personal_data or remove_personal_data.
     * @param string $actor  Admin user login.
     * @return int|WP_Error WordPress user_request ID.
     */
    public static function create_wp_core_request($id, $action, $actor = 'admin') {
        $allowed = array('export_personal_data', 'remove_personal_data');
        if (!in_array($action, $allowed, true)) {
            return new WP_Error('spcc_dsar_bad_action', __('Unsupported WordPress privacy action.', 'seoprocookieconsent'));
        }
        $row = SEOProCookieConsent_Data_Request_Store::get($id);
        if (!$row || !empty($row['scrubbed_at'])) {
            return new WP_Error('spcc_dsar_not_found', __('Request not found or already scrubbed.', 'seoprocookieconsent'));
        }
        $email = self::target_email($row);
        if (!is_email($email)) {
            return new WP_Error('spcc_dsar_no_email', __('No valid target email address is recorded for this request.', 'seoprocookieconsent'));
        }
        $request_id = wp_create_user_request($email, $action, array(), 'confirmed');
        if (is_wp_error($request_id)) {
            return $request_id;
        }
        $field = 'export_personal_data' === $action ? 'wp_export_id' : 'wp_erase_id';
        $label = 'export_personal_data' === $action
            ? sprintf('Created WordPress Export Personal Data request #%d.', (int) $request_id)
            : sprintf('Created WordPress Erase Personal Data request #%d (admin confirmed verification).', (int) $request_id);

        SEOProCookieConsent_Data_Request_Store::update(
            $id,
            array(
                'status' => 'open' === $row['status'] ? 'in_progress' : $row['status'],
                $field   => (int) $request_id,
                'event'  => 'export_personal_data' === $action ? 'wp_export_created' : 'wp_erase_created',
                'note'   => $label,
            ),
            $actor
        );
        return (int) $request_id;
    }

    /**
     * Read-only summary of where the target email (or consent ID) appears on
     * this site to help administrators verify legitimacy and spot fabricated
     * or misdirected requests before taking action.
     *
     * @param array<string,mixed> $row Hydrated request row.
     * @return array<string,mixed>
     */
    public static function site_matches(array $row) {
        $email      = self::target_email($row);
        $consent_id = (string) ($row['consent_id'] ?? '');
        $summary    = array(
            'target_email'    => $email,
            'user'            => null,
            'comments'        => 0,
            'consent_records' => 0,
            'wp_requests'     => array(),
            'woocommerce'     => null,
            'fluentcrm'       => null,
            'fluentforms'     => null,
            'total_signals'   => 0,
        );

        if (is_email($email)) {
            $summary = self::match_core_signals($summary, $email);
            $summary = self::match_plugin_signals($summary, $email);
        }

        $rec_count                  = self::match_consent_records($consent_id);
        $summary['consent_records'] = $rec_count;
        if ($rec_count > 0) {
            ++$summary['total_signals'];
        }
        return $summary;
    }

    /**
     * Stream all requests as CSV (bounded keyset paging, formula-safe cells).
     */
    public static function export_csv() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You cannot export personal data requests.', 'seoprocookieconsent'), '', array('response' => 403));
        }
        check_admin_referer('seoprocookieconsent_data_requests_export');
        if (!SEOProCookieConsent_Data_Request_Store::ready()) {
            wp_die(esc_html__('No personal data requests yet.', 'seoprocookieconsent'));
        }

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="personal-data-requests.csv"');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming an authorized admin download.
        $stream = fopen('php://output', 'w');
        if (false === $stream) {
            exit;
        }
        fputcsv($stream, self::csv_headers(), ',', '"', '');
        self::stream_csv_rows($stream);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes output stream.
        fclose($stream);
        exit;
    }

    /**
     * Match WordPress user, comments and core privacy requests for an email.
     *
     * @param array<string,mixed> $summary Match summary.
     * @param string              $email   Target email.
     * @return array<string,mixed>
     */
    private static function match_core_signals(array $summary, $email) {
        global $wpdb;
        $user = get_user_by('email', $email);
        if ($user instanceof WP_User) {
            $summary['user'] = array(
                'id'         => (int) $user->ID,
                'login'      => (string) $user->user_login,
                'roles'      => array_values((array) $user->roles),
                'registered' => (string) $user->user_registered,
            );
            ++$summary['total_signals'];
        }

        $comments            = (int) get_comments(array('author_email' => $email, 'status' => 'all', 'count' => true));
        $summary['comments'] = $comments;
        if ($comments > 0) {
            ++$summary['total_signals'];
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded admin lookup of core privacy requests by exact title.
        $wp_reqs = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ID, post_name, post_status, post_date_gmt FROM {$wpdb->posts} WHERE post_type = %s AND post_title = %s ORDER BY ID DESC LIMIT 10",
                'user_request',
                $email
            ),
            ARRAY_A
        );
        if (is_array($wp_reqs) && $wp_reqs) {
            $summary['wp_requests'] = $wp_reqs;
        }
        return $summary;
    }

    /**
     * Match optional connected plugins (WooCommerce, FluentCRM, Fluent Forms).
     *
     * @param array<string,mixed> $summary Match summary.
     * @param string              $email   Target email.
     * @return array<string,mixed>
     */
    private static function match_plugin_signals(array $summary, $email) {
        $wc = self::match_woocommerce($email);
        if (null !== $wc) {
            $summary['woocommerce'] = $wc;
            if ($wc > 0) {
                ++$summary['total_signals'];
            }
        }

        $crm = self::match_fluentcrm($email);
        if (null !== $crm) {
            $summary['fluentcrm'] = $crm;
            if ('none' !== $crm) {
                ++$summary['total_signals'];
            }
        }

        $ff = self::match_fluentforms($email);
        if (null !== $ff) {
            $summary['fluentforms'] = $ff;
            if ($ff > 0) {
                ++$summary['total_signals'];
            }
        }
        return $summary;
    }

    /**
     * Count WooCommerce orders for an email when WooCommerce is active.
     *
     * @param string $email Target email.
     * @return int|null
     */
    private static function match_woocommerce($email) {
        if (!function_exists('wc_get_orders')) {
            return null;
        }
        $orders = wc_get_orders(array(
            'billing_email' => $email,
            'limit'         => 1,
            'paginate'      => true,
            'return'        => 'ids',
        ));
        if (is_object($orders) && isset($orders->total)) {
            return (int) $orders->total;
        }
        return is_array($orders) ? count($orders) : 0;
    }

    /**
     * Check FluentCRM subscriber status when FluentCRM is active.
     *
     * @param string $email Target email.
     * @return string|null
     */
    private static function match_fluentcrm($email) {
        if (!class_exists('FluentCrm\App\Models\Subscriber')) {
            return null;
        }
        try {
            $contact = \FluentCrm\App\Models\Subscriber::where('email', $email)->first();
            return $contact ? (string) ($contact->status ?? 'found') : 'none';
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Count Fluent Forms submissions matching an email when Fluent Forms is active.
     *
     * @param string $email Target email.
     * @return int|null
     */
    private static function match_fluentforms($email) {
        if (!defined('FLUENTFORM') && !class_exists('FluentForm\App\Models\Submission')) {
            return null;
        }
        global $wpdb;
        $details = $wpdb->prefix . 'fluentform_entry_details';
        if (SEOProCookieConsent_Data_Request_Store::table_exists($details)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- exact match on normalized Fluent Forms field value.
            return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(DISTINCT submission_id) FROM %i WHERE field_value = %s', $details, $email));
        }
        $submissions = $wpdb->prefix . 'fluentform_submissions';
        if (SEOProCookieConsent_Data_Request_Store::table_exists($submissions)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded fallback match on quoted email in Fluent Forms response JSON.
            return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE response LIKE %s', $submissions, '%"' . $wpdb->esc_like($email) . '"%'));
        }
        return null;
    }

    /**
     * Count stored consent records for a 32-hex browser consent ID.
     *
     * @param string $consent_id Visitor consent ID.
     * @return int
     */
    private static function match_consent_records($consent_id) {
        if (!preg_match('/^[a-f0-9]{32}$/D', $consent_id)) {
            return 0;
        }
        if (SEOProCookieConsent_Records::SCHEMA_VERSION !== get_option(SEOProCookieConsent_Records::SCHEMA)) {
            return 0;
        }
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed visitor_id count on our own records table.
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE visitor_id = %s', $wpdb->prefix . 'seoprocookieconsent_records', $consent_id));
    }

    /**
     * CSV header row.
     *
     * @return array<int,string>
     */
    private static function csv_headers() {
        return array(
            'Reference', 'Status', 'Identity Status', 'On Behalf Of',
            'Request Types', 'Relationships', 'Requester Name', 'Requester Email',
            'Subject Email', 'Consent ID', 'Created (UTC)', 'Verified (UTC)',
            'Due (UTC)', 'Completed (UTC)', 'Scrubbed (UTC)', 'Outcome Reason',
            'WP Export ID', 'WP Erase ID',
        );
    }

    /**
     * Keyset-paged row writer for CSV export.
     *
     * @param resource $stream Output stream.
     */
    private static function stream_csv_rows($stream) {
        global $wpdb;
        $table = SEOProCookieConsent_Data_Request_Store::table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key endpoint bounds the export snapshot.
        $last  = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM %i ORDER BY id DESC LIMIT 1', $table));
        $after = 0;
        do {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- keyset-paged private export.
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE id > %d AND id <= %d ORDER BY id LIMIT 500', $table, $after, $last), ARRAY_A);
            foreach (is_array($rows) ? $rows : array() as $raw) {
                $after = (int) $raw['id'];
                fputcsv($stream, self::format_csv_row(SEOProCookieConsent_Data_Request_Store::hydrate($raw)), ',', '"', '');
            }
            $full = is_array($rows) && 500 === count($rows);
        } while ($full && $after < $last);
    }

    /**
     * Format one hydrated request row for formula-safe CSV output.
     *
     * @param array<string,mixed> $row Hydrated row.
     * @return array<int,string>
     */
    private static function format_csv_row(array $row) {
        return array(
            self::csv_safe((string) $row['reference']),
            self::csv_safe((string) $row['status']),
            self::csv_safe((string) $row['identity_status']),
            self::csv_safe((string) $row['on_behalf_of']),
            self::csv_safe(implode(', ', (array) $row['request_types'])),
            self::csv_safe(implode(', ', (array) $row['relationships'])),
            self::csv_safe((string) $row['requester_name']),
            self::csv_safe((string) $row['requester_email']),
            self::csv_safe((string) $row['subject_email']),
            self::csv_safe((string) $row['consent_id']),
            self::iso((int) $row['created_at']),
            self::iso((int) $row['verified_at']),
            self::iso((int) $row['due_at']),
            self::iso((int) $row['completed_at']),
            self::iso((int) $row['scrubbed_at']),
            self::csv_safe((string) $row['outcome_reason']),
            (string) (int) $row['wp_export_id'],
            (string) (int) $row['wp_erase_id'],
        );
    }

    /**
     * Neutralise spreadsheet formula prefixes on CSV export.
     *
     * @param string $value Cell value.
     * @return string
     */
    private static function csv_safe($value) {
        return preg_match('/^[\s]*[=+@-]/', $value) ? "'" . $value : $value;
    }

    /**
     * Format a Unix timestamp as ISO-8601 UTC or empty string when 0.
     *
     * @param int $timestamp Timestamp.
     * @return string
     */
    private static function iso($timestamp) {
        return $timestamp > 0 ? gmdate('c', $timestamp) : '';
    }
}
