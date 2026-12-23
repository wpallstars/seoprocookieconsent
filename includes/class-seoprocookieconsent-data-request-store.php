<?php
/**
 * Core table storage, token verification and row persistence for Personal Data
 * Requests (DSAR).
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

    const SCHEMA_VERSION = '2';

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
                relationship_other varchar(200) NOT NULL DEFAULT '',
                notes longtext NOT NULL,
                identity_status varchar(30) NOT NULL DEFAULT 'unverified',
                outcome_reason varchar(60) NOT NULL DEFAULT '',
                wp_export_id bigint(20) unsigned NOT NULL DEFAULT 0,
                wp_erase_id bigint(20) unsigned NOT NULL DEFAULT 0,
                support_ticket_id bigint(20) unsigned NOT NULL DEFAULT 0,
                audit_log longtext NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY reference (reference),
                KEY status_created (status,created_at),
                KEY created_at (created_at),
                KEY verify_token_hash (verify_token_hash),
                KEY requester_email (requester_email(100)),
                KEY completed_scrub (completed_at,scrubbed_at)
            ) {$collate};");
            if (SEOProCookieConsent_Data_Request_Matcher::table_exists($table)) {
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
            'request_types'      => (string) wp_json_encode(array_values((array) ($data['request_types'] ?? array()))),
            'relationships'      => (string) wp_json_encode(array_values((array) ($data['relationships'] ?? array()))),
            'relationship_other' => (string) ($data['relationship_other'] ?? ''),
            'notes'              => (string) ($data['notes'] ?? ''),
            'identity_status'    => 'unverified',
            'outcome_reason'     => '',
            'wp_export_id'       => 0,
            'wp_erase_id'        => 0,
            'support_ticket_id'  => 0,
            'audit_log'          => (string) wp_json_encode($audit),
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
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed hash lookup on private table.
        $row = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE verify_token_hash = %s AND status = %s AND verify_expires_at >= %d LIMIT 1',
                self::table(),
                hash('sha256', $token),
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
                'due_at'            => $now + self::SLA_DAYS * DAY_IN_SECONDS,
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
        $updated = self::get((int) $row['id']) ?: $row;

        /**
         * Fires after a personal data request row is updated.
         *
         * @since 1.2.0
         *
         * @param array<string,mixed> $updated Updated request row.
         * @param array<string,mixed> $row     Request row prior to update.
         */
        do_action('seoprocookieconsent_data_request_updated', $updated, $row);
        return $updated;
    }

    /**
     * Link a created Fluent Support ticket ID onto a request row without altering workflow status.
     *
     * @param int $id        Request ID.
     * @param int $ticket_id Support ticket ID.
     */
    public static function record_support_ticket($id, $ticket_id) {
        global $wpdb;
        $row = self::get($id);
        if (!$row || $ticket_id <= 0) {
            return;
        }
        $audit = self::append_audit($row['audit_log'], 'system', 'support_ticket_created', sprintf('Linked Fluent Support verification ticket #%d.', $ticket_id));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key link update on private table.
        $wpdb->update(
            self::table(),
            array(
                'support_ticket_id' => $ticket_id,
                'audit_log'         => (string) wp_json_encode($audit),
            ),
            array('id' => (int) $row['id']),
            array('%d', '%s'),
            array('%d')
        );
    }

    /**
     * Decode JSON columns on a raw DB row.
     *
     * @param array<string,mixed> $row Raw database row.
     * @return array<string,mixed>
     */
    public static function hydrate(array $row) {
        $ints = array('id', 'created_at', 'updated_at', 'verified_at', 'verify_expires_at', 'due_at', 'paused_at', 'paused_seconds', 'completed_at', 'scrubbed_at', 'wp_export_id', 'wp_erase_id', 'support_ticket_id');
        foreach ($ints as $col) {
            $row[$col] = (int) ($row[$col] ?? 0);
        }
        $row['relationship_other'] = (string) ($row['relationship_other'] ?? '');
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
        $new_status = self::pick_allowed($changes, 'status', self::STATUSES, (string) $row['status']);
        $id_status  = self::pick_allowed($changes, 'identity_status', self::IDENTITY_STATES, (string) $row['identity_status']);
        $clock      = SEOProCookieConsent_Data_Request_Lifecycle::advance_clock($row, $new_status, $id_status, (int) ($changes['extend_days'] ?? 0), $now);
        $completed  = self::resolved_completed_at($new_status, (int) $row['completed_at'], $now);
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
     * Pick an allowlisted string field from changes, falling back to current value.
     *
     * @param array<string,mixed> $changes  Incoming changes.
     * @param string              $key      Field key.
     * @param string[]            $allowed  Allowed values.
     * @param string              $fallback Default value.
     * @return string
     */
    private static function pick_allowed(array $changes, $key, array $allowed, $fallback) {
        if (isset($changes[$key]) && in_array($changes[$key], $allowed, true)) {
            return (string) $changes[$key];
        }
        return $fallback;
    }

    /**
     * Compute completed_at timestamp for terminal vs active statuses.
     *
     * @param string $status  New status.
     * @param int    $current Existing completed_at value.
     * @param int    $now     Current Unix timestamp.
     * @return int
     */
    private static function resolved_completed_at($status, $current, $now) {
        if (!in_array($status, array('completed', 'declined'), true)) {
            return 0;
        }
        return $current > 0 ? $current : $now;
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
