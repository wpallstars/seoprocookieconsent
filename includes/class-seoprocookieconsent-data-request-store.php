<?php
/**
 * Storage, verification, SLA clock tracking and tiered retention cleanup for
 * Personal Data Requests (DSAR).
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

final class SEOProCookieConsent_Data_Request_Store {

    const SCHEMA = 'seoprocookieconsent_data_requests_schema';

    const SCHEMA_VERSION = '1';

    const CRON = 'seoprocookieconsent_data_requests_cleanup';

    const VERIFY_TTL = 604800; // 7 days for unverified submissions.

    const SLA_DAYS = 28; // 4 weeks statutory baseline.

    const STATUSES = array('unverified', 'open', 'awaiting_id', 'in_progress', 'completed', 'declined');

    const IDENTITY_STATES = array('unverified', 'email_verified', 'proof_requested', 'proof_verified');

    /**
     * Full table name for the current site.
     *
     * @return string
     */
    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'seoprocookieconsent_data_requests';
    }

    /**
     * Whether a specific database table exists on this site.
     *
     * @param string $table Full table name.
     * @return bool
     */
    public static function table_exists($table) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- exact table-existence check.
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
    }

    /**
     * Whether the requests table has been installed on this site.
     *
     * @return bool
     */
    public static function ready() {
        return self::SCHEMA_VERSION === get_option(self::SCHEMA);
    }

    /**
     * Lazily create the requests table and schedule daily retention cleanup.
     */
    public static function sync() {
        global $wpdb;
        $enabled = SEOProCookieConsent_Data_Request::enabled();
        if (($enabled || get_option(self::SCHEMA)) && !self::ready()) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            $table   = self::table();
            $collate = $wpdb->get_charset_collate();
            dbDelta("CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                reference varchar(32) NOT NULL,
                status varchar(20) NOT NULL DEFAULT 'unverified',
                created_at bigint(20) unsigned NOT NULL,
                updated_at bigint(20) unsigned NOT NULL,
                verified_at bigint(20) unsigned NOT NULL DEFAULT 0,
                verify_token_hash char(64) NOT NULL DEFAULT '',
                verify_expires_at bigint(20) unsigned NOT NULL DEFAULT 0,
                due_at bigint(20) unsigned NOT NULL DEFAULT 0,
                paused_at bigint(20) unsigned NOT NULL DEFAULT 0,
                paused_seconds bigint(20) unsigned NOT NULL DEFAULT 0,
                completed_at bigint(20) unsigned NOT NULL DEFAULT 0,
                scrubbed_at bigint(20) unsigned NOT NULL DEFAULT 0,
                on_behalf_of varchar(20) NOT NULL DEFAULT 'self',
                requester_name varchar(200) NOT NULL DEFAULT '',
                requester_email varchar(200) NOT NULL DEFAULT '',
                requester_phone varchar(60) NOT NULL DEFAULT '',
                subject_name varchar(200) NOT NULL DEFAULT '',
                subject_email varchar(200) NOT NULL DEFAULT '',
                consent_id char(32) NOT NULL DEFAULT '',
                request_types text NOT NULL,
                relationships text NOT NULL,
                notes longtext NOT NULL,
                identity_status varchar(30) NOT NULL DEFAULT 'unverified',
                outcome_reason varchar(60) NOT NULL DEFAULT '',
                wp_export_id bigint(20) unsigned NOT NULL DEFAULT 0,
                wp_erase_id bigint(20) unsigned NOT NULL DEFAULT 0,
                audit_log longtext NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY reference (reference),
                KEY status_created (status,created_at),
                KEY created_at (created_at),
                KEY verify_token_hash (verify_token_hash),
                KEY requester_email (requester_email(100)),
                KEY completed_scrub (completed_at,scrubbed_at)
            ) {$collate};");
            if (self::table_exists($table)) {
                update_option(self::SCHEMA, self::SCHEMA_VERSION, false);
            }
        }
        if (get_option(self::SCHEMA) && !wp_next_scheduled(self::CRON)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON);
        }
    }

    /**
     * Insert a new unverified request and return its row data with the one-time
     * plaintext verification token (never persisted in plaintext).
     *
     * @param array<string,mixed> $data Validated submission payload.
     * @return array<string,mixed>|WP_Error
     */
    public static function create(array $data) {
        global $wpdb;
        if (!self::ready()) {
            self::sync();
        }
        if (!self::ready()) {
            return new WP_Error('spcc_dsar_unavailable', __('Personal data request storage is not ready yet.', 'seoprocookieconsent'), array('status' => 503));
        }

        $now   = time();
        $token = self::random_hex(32);
        $audit = array(array('time' => $now, 'actor' => 'requester', 'event' => 'submitted', 'note' => 'Verification email queued.'));
        $row   = array(
            'reference'         => 'DSAR-' . gmdate('Y', $now) . '-' . strtoupper(self::random_hex(4)),
            'status'            => 'unverified',
            'created_at'        => $now,
            'updated_at'        => $now,
            'verified_at'       => 0,
            'verify_token_hash' => hash('sha256', $token),
            'verify_expires_at' => $now + self::VERIFY_TTL,
            'due_at'            => 0,
            'paused_at'         => 0,
            'paused_seconds'    => 0,
            'completed_at'      => 0,
            'scrubbed_at'       => 0,
            'on_behalf_of'      => 'other' === ($data['on_behalf_of'] ?? '') ? 'other' : 'self',
            'requester_name'    => (string) ($data['requester_name'] ?? ''),
            'requester_email'   => (string) ($data['requester_email'] ?? ''),
            'requester_phone'   => (string) ($data['requester_phone'] ?? ''),
            'subject_name'      => (string) ($data['subject_name'] ?? ''),
            'subject_email'     => (string) ($data['subject_email'] ?? ''),
            'consent_id'        => (string) ($data['consent_id'] ?? ''),
            'request_types'     => (string) wp_json_encode(array_values((array) ($data['request_types'] ?? array()))),
            'relationships'     => (string) wp_json_encode(array_values((array) ($data['relationships'] ?? array()))),
            'notes'             => (string) ($data['notes'] ?? ''),
            'identity_status'   => 'unverified',
            'outcome_reason'    => '',
            'wp_export_id'      => 0,
            'wp_erase_id'       => 0,
            'audit_log'         => (string) wp_json_encode($audit),
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- private plugin table insert.
        $inserted = $wpdb->insert(self::table(), $row);
        if (false === $inserted) {
            return new WP_Error('spcc_dsar_save_failed', __('Could not store your request. Please try again later.', 'seoprocookieconsent'), array('status' => 500));
        }
        $row['id']    = (int) $wpdb->insert_id;
        $row['token'] = $token;
        return self::hydrate($row);
    }

    /**
     * Find an unverified, non-expired request matching a raw verification token.
     *
     * @param string $token 64-character lowercase hexadecimal token.
     * @return array<string,mixed>|null
     */
    public static function find_by_token($token) {
        global $wpdb;
        if (!self::ready() || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        $hash = hash('sha256', $token);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed hash lookup on private table.
        $row = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE verify_token_hash = %s AND status = %s AND verify_expires_at >= %d LIMIT 1',
                self::table(),
                $hash,
                'unverified',
                time()
            ),
            ARRAY_A
        );
        return is_array($row) ? self::hydrate($row) : null;
    }

    /**
     * Consume a one-time email verification token and open the request.
     *
     * @param string $token 64-character lowercase hexadecimal token.
     * @return array<string,mixed>|WP_Error
     */
    public static function verify_token($token) {
        global $wpdb;
        $row = self::find_by_token($token);
        if (!$row) {
            return new WP_Error('spcc_dsar_invalid_token', __('This verification link is invalid, has already been used, or has expired.', 'seoprocookieconsent'));
        }

        $now   = time();
        $due   = $now + self::SLA_DAYS * DAY_IN_SECONDS;
        $audit = self::append_audit($row['audit_log'], 'requester', 'email_verified', 'Requester confirmed email address ownership via one-time link.');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic primary-key verification transition.
        $updated = $wpdb->update(
            self::table(),
            array(
                'status'            => 'open',
                'updated_at'        => $now,
                'verified_at'       => $now,
                'verify_token_hash' => '',
                'verify_expires_at' => 0,
                'due_at'            => $due,
                'identity_status'   => 'email_verified',
                'audit_log'         => (string) wp_json_encode($audit),
            ),
            array('id' => (int) $row['id'], 'status' => 'unverified'),
            array('%s', '%d', '%d', '%s', '%d', '%d', '%s', '%s'),
            array('%d', '%s')
        );
        if (!$updated) {
            return new WP_Error('spcc_dsar_already_verified', __('This request has already been confirmed.', 'seoprocookieconsent'));
        }
        return self::get((int) $row['id']) ?: $row;
    }

    /**
     * Fetch one hydrated request by ID.
     *
     * @param int $id Request ID.
     * @return array<string,mixed>|null
     */
    public static function get($id) {
        global $wpdb;
        if (!self::ready() || (int) $id <= 0) {
            return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key lookup on private table.
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d LIMIT 1', self::table(), (int) $id), ARRAY_A);
        return is_array($row) ? self::hydrate($row) : null;
    }

    /**
     * Return per-status request counts.
     *
     * @return array<string,int>
     */
    public static function counts() {
        global $wpdb;
        $counts = array('all' => 0);
        foreach (self::STATUSES as $st) {
            $counts[$st] = 0;
        }
        if (!self::ready()) {
            return $counts;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed status count on private table.
        $rows = $wpdb->get_results($wpdb->prepare('SELECT status, COUNT(*) AS cnt FROM %i GROUP BY status', self::table()), ARRAY_A);
        foreach (is_array($rows) ? $rows : array() as $row) {
            $st = (string) ($row['status'] ?? '');
            $c  = (int) ($row['cnt'] ?? 0);
            if (isset($counts[$st])) {
                $counts[$st]    = $c;
                $counts['all'] += $c;
            }
        }
        return $counts;
    }

    /**
     * Paged request listing for Tools → Personal Data Requests and WP-CLI.
     *
     * @param string $status   Status filter or "all".
     * @param int    $page     1-based page number.
     * @param int    $per_page Rows per page (max 100).
     * @return array{rows:array<int,array<string,mixed>>,total:int}
     */
    public static function list_page($status = 'all', $page = 1, $per_page = 25) {
        global $wpdb;
        if (!self::ready()) {
            return array('rows' => array(), 'total' => 0);
        }
        $per_page = max(1, min(100, (int) $per_page));
        $offset   = max(0, ((int) $page - 1) * $per_page);
        $table    = self::table();

        if ('all' !== $status && in_array($status, self::STATUSES, true)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed count on private table.
            $total = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE status = %s', $table, $status));
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed paged listing on private table.
            $raw = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE status = %s ORDER BY created_at DESC LIMIT %d OFFSET %d', $table, $status, $per_page, $offset), ARRAY_A);
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- count on private table.
            $total = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', $table));
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed paged listing on private table.
            $raw = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i ORDER BY created_at DESC LIMIT %d OFFSET %d', $table, $per_page, $offset), ARRAY_A);
        }

        $rows = array();
        foreach (is_array($raw) ? $raw : array() as $row) {
            $rows[] = self::hydrate($row);
        }
        return array('rows' => $rows, 'total' => $total);
    }

    /**
     * Update a request's workflow state, handling SLA clock pause/resume and
     * logging every change in the audit trail.
     *
     * @param int                 $id      Request ID.
     * @param array<string,mixed> $changes Allowed update keys.
     * @param string              $actor   Actor label.
     * @return array<string,mixed>|WP_Error
     */
    public static function update($id, array $changes, $actor = 'admin') {
        global $wpdb;
        $row = self::get($id);
        if (!$row) {
            return new WP_Error('spcc_dsar_not_found', __('Request not found.', 'seoprocookieconsent'));
        }
        if (!empty($row['scrubbed_at'])) {
            return new WP_Error('spcc_dsar_scrubbed', __('This request has been scrubbed to an anonymised compliance log and can no longer be edited.', 'seoprocookieconsent'));
        }

        $payload = self::build_update_payload($row, $changes, $actor);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key update on private table.
        $ok = $wpdb->update(
            self::table(),
            $payload,
            array('id' => (int) $row['id']),
            array('%s', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%s'),
            array('%d')
        );
        if (false === $ok) {
            return new WP_Error('spcc_dsar_update_failed', __('Could not update request.', 'seoprocookieconsent'));
        }
        return self::get((int) $row['id']) ?: $row;
    }

    /**
     * Bounded retention cleanup for expired unverified rows, aged PII, and old logs.
     *
     * @return array{expired:int,scrubbed:int,deleted_logs:int}
     */
    public static function cleanup() {
        $result = array('expired' => 0, 'scrubbed' => 0, 'deleted_logs' => 0);
        if (!self::ready()) {
            return $result;
        }
        $now        = time();
        $days       = max(30, min(3650, (int) SEOProCookieConsent_Settings::get('data_request_days')));
        $log_days   = max(0, min(3650, (int) SEOProCookieConsent_Settings::get('data_request_log_days')));
        $pii_cutoff = $now - $days * DAY_IN_SECONDS;

        $result['expired'] = self::delete_expired_unverified($now);
        if (0 === $log_days) {
            $result['deleted_logs'] = self::delete_completed_before($pii_cutoff);
        } else {
            $result['scrubbed']     = self::scrub_aged_requests($pii_cutoff, $now);
            $result['deleted_logs'] = self::delete_scrubbed_before($now - max($days, $log_days) * DAY_IN_SECONDS);
        }
        if (max($result['expired'], $result['scrubbed'], $result['deleted_logs']) >= 500) {
            wp_schedule_single_event($now + 300, self::CRON);
        }
        return $result;
    }

    /**
     * Decode JSON columns on a raw DB row.
     *
     * @param array<string,mixed> $row Raw database row.
     * @return array<string,mixed>
     */
    public static function hydrate(array $row) {
        $ints = array('id', 'created_at', 'updated_at', 'verified_at', 'verify_expires_at', 'due_at', 'paused_at', 'paused_seconds', 'completed_at', 'scrubbed_at', 'wp_export_id', 'wp_erase_id');
        foreach ($ints as $col) {
            $row[$col] = (int) ($row[$col] ?? 0);
        }
        foreach (array('request_types', 'relationships', 'audit_log') as $json_col) {
            $decoded        = json_decode((string) ($row[$json_col] ?? '[]'), true);
            $row[$json_col] = is_array($decoded) ? array_values($decoded) : array();
        }
        return $row;
    }

    /**
     * Build the update column map including SLA clock transitions.
     *
     * @param array<string,mixed> $row     Current row.
     * @param array<string,mixed> $changes Requested changes.
     * @param string              $actor   Actor label.
     * @return array<string,mixed>
     */
    private static function build_update_payload(array $row, array $changes, $actor) {
        $now        = time();
        $new_status = isset($changes['status']) && in_array($changes['status'], self::STATUSES, true) ? (string) $changes['status'] : (string) $row['status'];
        $id_status  = isset($changes['identity_status']) && in_array($changes['identity_status'], self::IDENTITY_STATES, true) ? (string) $changes['identity_status'] : (string) $row['identity_status'];
        $clock      = self::advance_clock($row, $new_status, $id_status, (int) ($changes['extend_days'] ?? 0), $now);
        $completed  = in_array($new_status, array('completed', 'declined'), true) ? ((int) $row['completed_at'] ?: $now) : 0;
        $event      = !empty($changes['event']) ? sanitize_key((string) $changes['event']) : ('status_' . $new_status);
        $audit      = self::append_audit($row['audit_log'], $actor, $event, (string) ($changes['note'] ?? ''));

        return array(
            'status'          => $new_status,
            'updated_at'      => $now,
            'due_at'          => $clock['due_at'],
            'paused_at'       => $clock['paused_at'],
            'paused_seconds'  => $clock['paused_seconds'],
            'completed_at'    => $completed,
            'identity_status' => $clock['identity_status'],
            'outcome_reason'  => array_key_exists('outcome_reason', $changes) ? sanitize_key((string) $changes['outcome_reason']) : (string) $row['outcome_reason'],
            'wp_export_id'    => isset($changes['wp_export_id']) ? absint($changes['wp_export_id']) : (int) $row['wp_export_id'],
            'wp_erase_id'     => isset($changes['wp_erase_id']) ? absint($changes['wp_erase_id']) : (int) $row['wp_erase_id'],
            'audit_log'       => (string) wp_json_encode($audit),
        );
    }

    /**
     * Apply SLA clock pause, resume and extension rules for a status transition.
     *
     * @param array<string,mixed> $row         Current row.
     * @param string              $new_status  Target status.
     * @param string              $id_status   Target identity state.
     * @param int                 $extend_days Optional statutory extension days.
     * @param int                 $now         Current Unix timestamp.
     * @return array{due_at:int,paused_at:int,paused_seconds:int,identity_status:string}
     */
    private static function advance_clock(array $row, $new_status, $id_status, $extend_days, $now) {
        $due_at     = (int) $row['due_at'];
        $paused_at  = (int) $row['paused_at'];
        $paused_sec = (int) $row['paused_seconds'];

        if ('awaiting_id' === $new_status && 0 === $paused_at) {
            $paused_at = $now;
            if ('unverified' === $id_status || 'email_verified' === $id_status) {
                $id_status = 'proof_requested';
            }
        } elseif ('awaiting_id' !== $new_status && $paused_at > 0) {
            $delta       = max(0, $now - $paused_at);
            $paused_sec += $delta;
            $due_at      = $due_at > 0 ? $due_at + $delta : 0;
            $paused_at   = 0;
        }
        if ('unverified' !== $new_status && 0 === $due_at) {
            $due_at = $now + self::SLA_DAYS * DAY_IN_SECONDS;
        }
        if ($extend_days > 0) {
            $due_at = ($due_at > 0 ? $due_at : $now) + min(60, $extend_days) * DAY_IN_SECONDS;
        }
        return array(
            'due_at'          => $due_at,
            'paused_at'       => $paused_at,
            'paused_seconds'  => $paused_sec,
            'identity_status' => $id_status,
        );
    }

    /**
     * Delete expired unverified requests (> 7 days).
     *
     * @param int $now Current Unix timestamp.
     * @return int
     */
    private static function delete_expired_unverified($now) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed cleanup on private table.
        return max(0, (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE status = %s AND verify_expires_at > 0 AND verify_expires_at < %d ORDER BY created_at LIMIT 500', self::table(), 'unverified', $now)));
    }

    /**
     * Delete completed/declined rows directly when compliance log retention is 0.
     *
     * @param int $cutoff Unix timestamp cutoff.
     * @return int
     */
    private static function delete_completed_before($cutoff) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed cleanup on private table.
        return max(0, (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE completed_at > 0 AND completed_at < %d ORDER BY completed_at LIMIT 500', self::table(), $cutoff)));
    }

    /**
     * Scrub personal details from completed/declined rows past detail retention.
     *
     * @param int $cutoff Unix timestamp cutoff.
     * @param int $now    Current Unix timestamp.
     * @return int
     */
    private static function scrub_aged_requests($cutoff, $now) {
        global $wpdb;
        $table = self::table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed batch read for PII scrubbing.
        $rows     = $wpdb->get_results($wpdb->prepare('SELECT id, audit_log FROM %i WHERE completed_at > 0 AND completed_at < %d AND scrubbed_at = 0 ORDER BY completed_at LIMIT 500', $table, $cutoff), ARRAY_A);
        $scrubbed = 0;
        foreach (is_array($rows) ? $rows : array() as $item) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key scrub of personal details on private table.
            $ok = $wpdb->update(
                $table,
                array(
                    'updated_at'        => $now,
                    'scrubbed_at'       => $now,
                    'verify_token_hash' => '',
                    'requester_name'    => '',
                    'requester_email'   => '',
                    'requester_phone'   => '',
                    'subject_name'      => '',
                    'subject_email'     => '',
                    'consent_id'        => '',
                    'notes'             => '',
                    'audit_log'         => (string) wp_json_encode(self::anonymise_audit((string) ($item['audit_log'] ?? ''), $now)),
                ),
                array('id' => (int) $item['id']),
                array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
                array('%d')
            );
            if (false !== $ok) {
                ++$scrubbed;
            }
        }
        return $scrubbed;
    }

    /**
     * Delete anonymised compliance logs past total log retention.
     *
     * @param int $cutoff Unix timestamp cutoff.
     * @return int
     */
    private static function delete_scrubbed_before($cutoff) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed cleanup of expired anonymised logs.
        return max(0, (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE scrubbed_at > 0 AND completed_at > 0 AND completed_at < %d ORDER BY completed_at LIMIT 500', self::table(), $cutoff)));
    }

    /**
     * Append an immutable event to the request audit trail.
     *
     * @param array<int,array<string,mixed>> $log   Existing log.
     * @param string                         $actor Actor label.
     * @param string                         $event Event key.
     * @param string                         $note  Optional note.
     * @return array<int,array<string,mixed>>
     */
    private static function append_audit(array $log, $actor, $event, $note = '') {
        $log[] = array(
            'time'  => time(),
            'actor' => sanitize_text_field($actor),
            'event' => sanitize_key($event),
            'note'  => sanitize_textarea_field($note),
        );
        return $log;
    }

    /**
     * Strip personal details from audit entries when scrubbing a completed request.
     *
     * @param string $json Raw audit_log JSON.
     * @param int    $now  Scrub timestamp.
     * @return array<int,array<string,mixed>>
     */
    private static function anonymise_audit($json, $now) {
        $entries = json_decode($json, true);
        $clean   = array();
        foreach (is_array($entries) ? $entries : array() as $entry) {
            if (is_array($entry)) {
                $clean[] = array(
                    'time'  => (int) ($entry['time'] ?? 0),
                    'event' => sanitize_key((string) ($entry['event'] ?? '')),
                );
            }
        }
        $clean[] = array('time' => $now, 'event' => 'pii_scrubbed');
        return $clean;
    }

    /**
     * Cryptographically random lowercase hexadecimal string.
     *
     * @param int $bytes Byte count.
     * @return string
     */
    private static function random_hex($bytes) {
        try {
            return bin2hex(random_bytes(max(1, (int) $bytes)));
        } catch (\Throwable $e) {
            return substr(hash('sha256', wp_generate_password(48, true, true) . microtime(true)), 0, max(1, (int) $bytes) * 2);
        }
    }
}
