<?php
/**
 * Formula-safe, keyset-paged CSV export for Personal Data Requests (DSAR).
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

final class SEOProCookieConsent_Data_Request_Export {

    /** Stream all requests as CSV (bounded keyset paging, formula-safe cells). */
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
        fputcsv($stream, self::headers(), ',', '"', '');
        self::stream_rows($stream);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes output stream.
        fclose($stream);
        exit;
    }

    /**
     * CSV header row.
     *
     * @return array<int,string>
     */
    private static function headers() {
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
    private static function stream_rows($stream) {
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
                fputcsv($stream, self::format_row(SEOProCookieConsent_Data_Request_Store::hydrate($raw)), ',', '"', '');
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
    private static function format_row(array $row) {
        $rels      = (array) $row['relationships'];
        $rel_other = trim((string) ($row['relationship_other'] ?? ''));
        if ('' !== $rel_other) {
            $rels = array_map(
                function ($r) use ($rel_other) {
                    return 'other' === $r ? 'other: ' . $rel_other : (string) $r;
                },
                $rels
            );
        }
        return array(
            self::csv_safe((string) $row['reference']),
            self::csv_safe((string) $row['status']),
            self::csv_safe((string) $row['identity_status']),
            self::csv_safe((string) $row['on_behalf_of']),
            self::csv_safe(implode(', ', (array) $row['request_types'])),
            self::csv_safe(implode(', ', $rels)),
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
