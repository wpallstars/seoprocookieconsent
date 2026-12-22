<?php
/**
 * Storage, retention, anti-spoofing lookup and WordPress Privacy Tools bridge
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

final class SEOProCookieConsent_Data_Request_Store {

    const SCHEMA = 'seoprocookieconsent_data_requests_schema';
    const SCHEMA_VERSION = '1';
    const CRON = 'seoprocookieconsent_data_requests_cleanup';

    /** Unverified submissions expire after 7 days. */
    const VERIFY_TTL = 7 * DAY_IN_SECONDS;

    /** Default statutory response window: 4 weeks (28 days). */
    const SLA_DAYS = 28;

    /** Valid request workflow statuses. */
    const STATUSES = array('unverified', 'open', 'awaiting_id', 'in_progress', 'completed', 'declined');

    /** Valid identity check states. */
    const IDENTITY_STATES = array('unverified', 'email_verified', 'proof_requested', 'proof_verified');

    /**
     * Table name for the current site.
     *
     * @return string
     */
    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'seoprocookieconsent_data_requests';
    }

    /**
     * Whether the table schema is installed for the current site.
     *
     * @return bool
     */
    public static function ready() {
        return self::SCHEMA_VERSION === get_option(self::SCHEMA);
    }

    /**
     * Lazily create the table and retention cron once the feature is enabled
     * (never on visitor requests when disabled).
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
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- verify lazy schema creation on our own table.
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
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
        $hash  = hash('sha256', $token);
        $ref   = self::generate_reference($now);
        $audit = array(
            array(
                'time'  => $now,
                'actor' => 'requester',
                'event' => 'submitted',
                'note'  => 'Verification email queued.',
            ),
        );

        $row = array(
            'reference'         => $ref,
            'status'            => 'unverified',
            'created_at'        => $now,
            'updated_at'        => $now,
            'verified_at'       => 0,
            'verify_token_hash' => $hash,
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

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- private site-local table insert.
        $inserted = $wpdb->insert(
            self::table(),
            $row,
            array(
                '%s', '%s', '%d', '%d', '%d', '%s', '%d', '%d', '%d', '%d', '%d', '%d',
                '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
                '%d', '%d', '%s',
            )
        );
        if (false === $inserted) {
            return new WP_Error('spcc_dsar_save_failed', __('Could not save your request. Please try again later.', 'seoprocookieconsent'), array('status' => 503));
        }

        $row['id']    = (int) $wpdb->insert_id;
        $row['token'] = $token;
        return $row;
    }

    /**
     * Find an unverified, unexpired request by its plaintext verification token.
     *
     * @param string $token 64-char hex verification token.
     * @return array<string,mixed>|null
     */
    public static function find_by_token($token) {
        global $wpdb;
        if (!self::ready() || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        $hash = hash('sha256', $token);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed token hash lookup on private table.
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
     * Confirm email ownership using the one-time verification token.
     * Moves status from unverified -> open and starts the 28-day statutory clock.
     *
     * @param string $token 64-char hex token.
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
        $audit = self::append_audit($row['audit_log'], 'requester', 'email_verified', 'Email ownership confirmed via verification link.');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic state transition on private table.
        $updated = $wpdb->query(
            $wpdb->prepare(
                'UPDATE %i SET status = %s, updated_at = %d, verified_at = %d, verify_token_hash = %s, due_at = %d, identity_status = %s, audit_log = %s WHERE id = %d AND status = %s',
                self::table(),
                'open',
                $now,
                $now,
                '',
                $due,
                'email_verified',
                (string) wp_json_encode($audit),
                (int) $row['id'],
                'unverified'
            )
        );
        if (1 !== (int) $updated) {
            return new WP_Error('spcc_dsar_already_verified', __('This request has already been confirmed.', 'seoprocookieconsent'));
        }
        $fresh = self::get((int) $row['id']);
        return $fresh ? $fresh : new WP_Error('spcc_dsar_missing', __('Could not load the confirmed request.', 'seoprocookieconsent'));
    }

    /**
     * Fetch one request by primary key.
     *
     * @param int $id Request ID.
     * @return array<string,mixed>|null
     */
    public static function get($id) {
        global $wpdb;
        $id = absint($id);
        if (!$id || !self::ready()) {
            return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key lookup on private table.
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d LIMIT 1', self::table(), $id), ARRAY_A);
        return is_array($row) ? self::hydrate($row) : null;
    }

    /**
     * Count requests grouped by status.
     *
     * @return array<string,int>
     */
    public static function counts() {
        global $wpdb;
        $counts = array_fill_keys(self::STATUSES, 0);
        $counts['all'] = 0;
        if (!self::ready()) {
            return $counts;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed status count on private admin table.
        $rows = $wpdb->get_results($wpdb->prepare('SELECT status, COUNT(*) AS total FROM %i GROUP BY status', self::table()), ARRAY_A);
        foreach (is_array($rows) ? $rows : array() as $row) {
            $status = (string) ($row['status'] ?? '');
            $total  = (int) ($row['total'] ?? 0);
            if (isset($counts[$status])) {
                $counts[$status] = $total;
                $counts['all']  += $total;
            }
        }
        return $counts;
    }

    /**
     * Count active (actionable) requests: open, awaiting_id, in_progress.
     *
     * @return int
     */
    public static function active_count() {
        $counts = self::counts();
        return $counts['open'] + $counts['awaiting_id'] + $counts['in_progress'];
    }

    /**
     * Fetch a page of requests, newest first.
     *
     * @param string $status   Optional status filter ('all' or a status key).
     * @param int    $page     1-based page number.
     * @param int    $per_page Rows per page (1-100).
     * @return array{rows:array<int,array<string,mixed>>,total:int}
     */
    public static function list_page($status = 'all', $page = 1, $per_page = 25) {
        global $wpdb;
        if (!self::ready()) {
            return array('rows' => array(), 'total' => 0);
        }
        $per_page = max(1, min(100, (int) $per_page));
        $offset   = (max(1, (int) $page) - 1) * $per_page;
        $counts   = self::counts();

        if (in_array($status, self::STATUSES, true)) {
            $total = $counts[$status];
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed status_created paged query.
            $raw = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT * FROM %i WHERE status = %s ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d',
                    self::table(),
                    $status,
                    $per_page,
                    $offset
                ),
                ARRAY_A
            );
        } else {
            $total = $counts['all'];
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed created_at paged query.
            $raw = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT * FROM %i ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d',
                    self::table(),
                    $per_page,
                    $offset
                ),
                ARRAY_A
            );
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
     * @param array<string,mixed> $changes Allowed keys: status, identity_status, outcome_reason, extend_days, note, event, wp_export_id, wp_erase_id.
     * @param string              $actor   Actor label (such as user login or "cli").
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

        $now        = time();
        $new_status = isset($changes['status']) && in_array($changes['status'], self::STATUSES, true) ? (string) $changes['status'] : (string) $row['status'];
        $id_status  = isset($changes['identity_status']) && in_array($changes['identity_status'], self::IDENTITY_STATES, true) ? (string) $changes['identity_status'] : (string) $row['identity_status'];
        $reason     = array_key_exists('outcome_reason', $changes) ? sanitize_key((string) $changes['outcome_reason']) : (string) $row['outcome_reason'];
        $due_at     = (int) $row['due_at'];
        $paused_at  = (int) $row['paused_at'];
        $paused_sec = (int) $row['paused_seconds'];
        $completed  = (int) $row['completed_at'];

        // Pause SLA clock while waiting for additional proof of identity.
        if ('awaiting_id' === $new_status && 0 === $paused_at) {
            $paused_at = $now;
            if ('unverified' === $id_status || 'email_verified' === $id_status) {
                $id_status = 'proof_requested';
            }
        } elseif ('awaiting_id' !== $new_status && $paused_at > 0) {
            $delta       = max(0, $now - $paused_at);
            $paused_sec += $delta;
            if ($due_at > 0) {
                $due_at += $delta;
            }
            $paused_at = 0;
        }

        // Moving an unverified request manually into open starts its clock if unset.
        if ('unverified' !== $new_status && 0 === $due_at) {
            $due_at = $now + self::SLA_DAYS * DAY_IN_SECONDS;
        }

        if (!empty($changes['extend_days'])) {
            $extend = max(1, min(60, (int) $changes['extend_days']));
            $base   = $due_at > 0 ? $due_at : $now;
            $due_at = $base + $extend * DAY_IN_SECONDS;
        }

        if (in_array($new_status, array('completed', 'declined'), true)) {
            if (0 === $completed) {
                $completed = $now;
            }
        } else {
            $completed = 0;
        }

        $wp_export_id = isset($changes['wp_export_id']) ? absint($changes['wp_export_id']) : (int) $row['wp_export_id'];
        $wp_erase_id  = isset($changes['wp_erase_id']) ? absint($changes['wp_erase_id']) : (int) $row['wp_erase_id'];
        $event        = !empty($changes['event']) ? sanitize_key((string) $changes['event']) : ('status_' . $new_status);
        $note         = isset($changes['note']) ? sanitize_textarea_field((string) $changes['note']) : '';
        $audit        = self::append_audit($row['audit_log'], $actor, $event, $note);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key update on private table.
        $ok = $wpdb->update(
            self::table(),
            array(
                'status'          => $new_status,
                'updated_at'      => $now,
                'due_at'          => $due_at,
                'paused_at'       => $paused_at,
                'paused_seconds'  => $paused_sec,
                'completed_at'    => $completed,
                'identity_status' => $id_status,
                'outcome_reason'  => $reason,
                'wp_export_id'    => $wp_export_id,
                'wp_erase_id'     => $wp_erase_id,
                'audit_log'       => (string) wp_json_encode($audit),
            ),
            array('id' => (int) $row['id']),
            array('%s', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%s'),
            array('%d')
        );
        if (false === $ok) {
            return new WP_Error('spcc_dsar_update_failed', __('Could not update request.', 'seoprocookieconsent'));
        }
        $fresh = self::get((int) $row['id']);
        return $fresh ? $fresh : new WP_Error('spcc_dsar_not_found', __('Request not found.', 'seoprocookieconsent'));
    }

    /**
     * Create a WordPress Core Export or Erase Personal Data request (already
     * confirmed by the administrator after identity verification).
     * Never executes erasure automatically; core still requires explicit admin action.
     *
     * @param int    $id     Request ID.
     * @param string $action 'export_personal_data' or 'remove_personal_data'.
     * @param string $actor  Admin login.
     * @return int|WP_Error WordPress user_request post ID.
     */
    public static function create_wp_core_request($id, $action, $actor = 'admin') {
        if (!in_array($action, array('export_personal_data', 'remove_personal_data'), true)) {
            return new WP_Error('spcc_dsar_bad_action', __('Unsupported WordPress privacy action.', 'seoprocookieconsent'));
        }
        if (!function_exists('wp_create_user_request')) {
            return new WP_Error('spcc_dsar_no_core', __('WordPress privacy request API is unavailable.', 'seoprocookieconsent'));
        }
        $row = self::get($id);
        if (!$row) {
            return new WP_Error('spcc_dsar_not_found', __('Request not found.', 'seoprocookieconsent'));
        }
        $email = self::target_email($row);
        if (!is_email($email)) {
            return new WP_Error('spcc_dsar_no_email', __('No valid email address is stored for this request.', 'seoprocookieconsent'));
        }

        $request_id = wp_create_user_request($email, $action, array('spcc_reference' => $row['reference']), 'confirmed');
        if (is_wp_error($request_id)) {
            return $request_id;
        }
        $request_id = (int) $request_id;
        $field      = 'export_personal_data' === $action ? 'wp_export_id' : 'wp_erase_id';
        $event      = 'export_personal_data' === $action ? 'wp_export_created' : 'wp_erase_created';
        $next_state = in_array($row['status'], array('open', 'awaiting_id'), true) ? 'in_progress' : $row['status'];

        self::update(
            (int) $row['id'],
            array(
                'status' => $next_state,
                $field   => $request_id,
                'event'  => $event,
                /* translators: 1: action name, 2: WordPress privacy request ID, 3: email address. */
                'note'   => sprintf(__('Created WordPress %1$s request #%2$d for %3$s.', 'seoprocookieconsent'), $action, $request_id, $email),
            ),
            $actor
        );

        return $request_id;
    }

    /**
     * Read-only summary of where the target email (or consent ID) appears on
     * this site, to help administrators verify legitimacy and spot fabricated
     * or misdirected requests before taking action.
     *
     * @param array<string,mixed> $row Hydrated request row.
     * @return array<string,mixed>
     */
    public static function site_matches(array $row) {
        global $wpdb;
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

            $comments = (int) get_comments(array(
                'author_email' => $email,
                'status'       => 'all',
                'count'        => true,
            ));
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

            if (function_exists('wc_get_orders')) {
                $orders = wc_get_orders(array(
                    'billing_email' => $email,
                    'limit'         => 1,
                    'paginate'      => true,
                    'return'        => 'ids',
                ));
                $order_count            = is_object($orders) && isset($orders->total) ? (int) $orders->total : (is_array($orders) ? count($orders) : 0);
                $summary['woocommerce'] = $order_count;
                if ($order_count > 0) {
                    ++$summary['total_signals'];
                }
            }

            if (class_exists('FluentCrm\App\Models\Subscriber')) {
                try {
                    $contact              = \FluentCrm\App\Models\Subscriber::where('email', $email)->first();
                    $summary['fluentcrm'] = $contact ? (string) ($contact->status ?? 'found') : 'none';
                    if ($contact) {
                        ++$summary['total_signals'];
                    }
                } catch (\Throwable $e) {
                    $summary['fluentcrm'] = null;
                }
            }

            if (defined('FLUENTFORM') || class_exists('FluentForm\App\Models\Submission')) {
                $ff_details = $wpdb->prefix . 'fluentform_entry_details';
                $ff_table   = $wpdb->prefix . 'fluentform_submissions';
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded admin check on Fluent Forms tables when active.
                if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($ff_details))) === $ff_details) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- exact match on normalized Fluent Forms field value.
                    $ff_count = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(DISTINCT submission_id) FROM %i WHERE field_value = %s', $ff_details, $email));
                    $summary['fluentforms'] = $ff_count;
                    if ($ff_count > 0) {
                        ++$summary['total_signals'];
                    }
                } else {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded admin check on Fluent Forms submissions table when entry_details is absent.
                    $has_ff_table = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($ff_table))) === $ff_table;
                    if ($has_ff_table) {
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded fallback match on quoted email in Fluent Forms response JSON.
                        $ff_count               = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE response LIKE %s', $ff_table, '%"' . $wpdb->esc_like($email) . '"%'));
                        $summary['fluentforms'] = $ff_count;
                        if ($ff_count > 0) {
                            ++$summary['total_signals'];
                        }
                    }
                }
            }
        }

        if (preg_match('/^[a-f0-9]{32}$/D', $consent_id) && SEOProCookieConsent_Records::SCHEMA_VERSION === get_option(SEOProCookieConsent_Records::SCHEMA)) {
            $rec_table = $wpdb->prefix . 'seoprocookieconsent_records';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed visitor_id count on our own records table.
            $rec_count                  = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE visitor_id = %s', $rec_table, $consent_id));
            $summary['consent_records'] = $rec_count;
            if ($rec_count > 0) {
                ++$summary['total_signals'];
            }
        }

        return $summary;
    }

    /**
     * Cron callback wrapper with void return for WordPress action hooks.
     *
     * @return void
     */
    public static function run_cleanup() {
        self::cleanup();
    }

    /**
     * Bounded retention cleanup:
     * 1. Delete expired unverified requests (> 7 days).
     * 2. Scrub personal data (or delete when log_days is 0) after data_request_days.
     * 3. Delete anonymised compliance logs after max(data_request_days, data_request_log_days).
     *
     * @return array{expired:int,scrubbed:int,deleted_logs:int}
     */
    public static function cleanup() {
        global $wpdb;
        $result = array('expired' => 0, 'scrubbed' => 0, 'deleted_logs' => 0);
        if (!self::ready()) {
            return $result;
        }

        $now        = time();
        $table      = self::table();
        $days       = max(30, min(3650, (int) SEOProCookieConsent_Settings::get('data_request_days')));
        $log_days   = max(0, min(3650, (int) SEOProCookieConsent_Settings::get('data_request_log_days')));
        $pii_cutoff = $now - $days * DAY_IN_SECONDS;

        // 1. Expired unverified submissions.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed cleanup on private table.
        $expired = (int) $wpdb->query(
            $wpdb->prepare(
                'DELETE FROM %i WHERE status = %s AND verify_expires_at > 0 AND verify_expires_at < %d ORDER BY created_at LIMIT 500',
                $table,
                'unverified',
                $now
            )
        );
        $result['expired'] = max(0, $expired);

        // 2. Completed/declined requests past detail retention.
        if (0 === $log_days) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed cleanup on private table.
            $deleted = (int) $wpdb->query(
                $wpdb->prepare(
                    'DELETE FROM %i WHERE completed_at > 0 AND completed_at < %d ORDER BY completed_at LIMIT 500',
                    $table,
                    $pii_cutoff
                )
            );
            $result['deleted_logs'] = max(0, $deleted);
            if ($expired >= 500 || $deleted >= 500) {
                wp_schedule_single_event($now + 300, self::CRON);
            }
            return $result;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed batch read for PII scrubbing.
        $to_scrub = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT id, audit_log FROM %i WHERE completed_at > 0 AND completed_at < %d AND scrubbed_at = 0 ORDER BY completed_at LIMIT 500',
                $table,
                $pii_cutoff
            ),
            ARRAY_A
        );
        $scrubbed = 0;
        foreach (is_array($to_scrub) ? $to_scrub : array() as $item) {
            $minimal_log = self::anonymise_audit((string) ($item['audit_log'] ?? ''), $now);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key scrub of personal details on our own table.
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
                    'audit_log'         => (string) wp_json_encode($minimal_log),
                ),
                array('id' => (int) $item['id']),
                array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
                array('%d')
            );
            if (false !== $ok) {
                ++$scrubbed;
            }
        }
        $result['scrubbed'] = $scrubbed;

        // 3. Scrubbed compliance logs past total log retention.
        $log_cutoff = $now - max($days, $log_days) * DAY_IN_SECONDS;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed cleanup of expired anonymised logs.
        $deleted_logs = (int) $wpdb->query(
            $wpdb->prepare(
                'DELETE FROM %i WHERE scrubbed_at > 0 AND completed_at > 0 AND completed_at < %d ORDER BY completed_at LIMIT 500',
                $table,
                $log_cutoff
            )
        );
        $result['deleted_logs'] = max(0, $deleted_logs);

        if ($expired >= 500 || $scrubbed >= 500 || $deleted_logs >= 500) {
            wp_schedule_single_event($now + 300, self::CRON);
        }
        return $result;
    }

    /**
     * Stream all requests as CSV (bounded keyset paging, formula-safe cells).
     */
    public static function export_csv() {
        global $wpdb;
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You cannot export personal data requests.', 'seoprocookieconsent'), '', array('response' => 403));
        }
        check_admin_referer('seoprocookieconsent_data_requests_export');
        if (!self::ready()) {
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
        fputcsv(
            $stream,
            array(
                'Reference',
                'Status',
                'Identity Status',
                'On Behalf Of',
                'Request Types',
                'Relationships',
                'Requester Name',
                'Requester Email',
                'Subject Email',
                'Consent ID',
                'Created (UTC)',
                'Verified (UTC)',
                'Due (UTC)',
                'Completed (UTC)',
                'Scrubbed (UTC)',
                'Outcome Reason',
                'WP Export ID',
                'WP Erase ID',
            ),
            ',',
            '"',
            ''
        );

        $table = self::table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key endpoint bounds the export snapshot.
        $last  = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM %i ORDER BY id DESC LIMIT 1', $table));
        $after = 0;
        do {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- keyset-paged private export.
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE id > %d AND id <= %d ORDER BY id LIMIT 500', $table, $after, $last), ARRAY_A);
            foreach (is_array($rows) ? $rows : array() as $raw) {
                $after = (int) $raw['id'];
                $row   = self::hydrate($raw);
                fputcsv(
                    $stream,
                    array(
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
                    ),
                    ',',
                    '"',
                    ''
                );
            }
            $full = is_array($rows) && 500 === count($rows);
        } while ($full && $after < $last);

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes output stream.
        fclose($stream);
        exit;
    }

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
     * Decode JSON columns on a raw DB row.
     *
     * @param array<string,mixed> $row Raw database row.
     * @return array<string,mixed>
     */
    private static function hydrate(array $row) {
        $row['id']             = (int) ($row['id'] ?? 0);
        $row['created_at']     = (int) ($row['created_at'] ?? 0);
        $row['updated_at']     = (int) ($row['updated_at'] ?? 0);
        $row['verified_at']    = (int) ($row['verified_at'] ?? 0);
        $row['verify_expires_at'] = (int) ($row['verify_expires_at'] ?? 0);
        $row['due_at']         = (int) ($row['due_at'] ?? 0);
        $row['paused_at']      = (int) ($row['paused_at'] ?? 0);
        $row['paused_seconds'] = (int) ($row['paused_seconds'] ?? 0);
        $row['completed_at']   = (int) ($row['completed_at'] ?? 0);
        $row['scrubbed_at']    = (int) ($row['scrubbed_at'] ?? 0);
        $row['wp_export_id']   = (int) ($row['wp_export_id'] ?? 0);
        $row['wp_erase_id']    = (int) ($row['wp_erase_id'] ?? 0);
        $types                 = json_decode((string) ($row['request_types'] ?? '[]'), true);
        $rels                  = json_decode((string) ($row['relationships'] ?? '[]'), true);
        $audit                 = json_decode((string) ($row['audit_log'] ?? '[]'), true);
        $row['request_types']  = is_array($types) ? array_values($types) : array();
        $row['relationships']  = is_array($rels) ? array_values($rels) : array();
        $row['audit_log']      = is_array($audit) ? array_values($audit) : array();
        return $row;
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
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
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
     * Generate a short, human-readable unique reference (DSAR-YYYY-XXXXXXXX).
     *
     * @param int $now Unix timestamp.
     * @return string
     */
    private static function generate_reference($now) {
        return 'DSAR-' . gmdate('Y', $now) . '-' . strtoupper(self::random_hex(4));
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
