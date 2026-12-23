<?php
/**
 * SLA clock transitions, paged queries, status counts and tiered retention
 * cleanup for Personal Data Requests (DSAR).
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

final class SEOProCookieConsent_Data_Request_Lifecycle {

    const LAST_CLEANUP_OPTION = 'seoprocookieconsent_data_requests_last_cleanup';

    /**
     * Return cron scheduling and last-run retention cleanup telemetry.
     *
     * @return array{next_run:int,overdue:bool,last:array<string,int>|null}
     */
    public static function cron_health() {
        $next    = (int) wp_next_scheduled(SEOProCookieConsent_Data_Request_Store::CRON);
        $overdue = $next > 0 && $next < (time() - 2 * DAY_IN_SECONDS);
        $raw     = get_option(self::LAST_CLEANUP_OPTION, null);
        $last    = is_array($raw) && isset($raw['time']) ? array(
            'time'         => (int) $raw['time'],
            'expired'      => (int) ($raw['expired'] ?? 0),
            'scrubbed'     => (int) ($raw['scrubbed'] ?? 0),
            'deleted_logs' => (int) ($raw['deleted_logs'] ?? 0),
        ) : null;
        return array(
            'next_run' => $next,
            'overdue'  => $overdue,
            'last'     => $last,
        );
    }

    /**
     * Link a created Fluent Support ticket ID onto a request row without altering status.
     *
     * @param int $id        Request ID.
     * @param int $ticket_id Support ticket ID.
     */
    public static function record_support_ticket($id, $ticket_id) {
        global $wpdb;
        $row = SEOProCookieConsent_Data_Request_Store::get($id);
        if (!$row || $ticket_id <= 0) {
            return;
        }
        $audit   = (array) $row['audit_log'];
        $audit[] = array(
            'time'  => time(),
            'actor' => 'system',
            'event' => 'support_ticket_created',
            'note'  => sprintf('Linked Fluent Support verification ticket #%d.', $ticket_id),
        );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key link update on private table.
        $wpdb->update(
            SEOProCookieConsent_Data_Request_Store::table(),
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
     * Return per-status request counts.
     *
     * @return array<string,int>
     */
    public static function counts() {
        global $wpdb;
        $counts = array('all' => 0);
        foreach (SEOProCookieConsent_Data_Request_Store::STATUSES as $st) {
            $counts[$st] = 0;
        }
        if (!SEOProCookieConsent_Data_Request_Store::ready()) {
            return $counts;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed status count on private table.
        $rows = $wpdb->get_results($wpdb->prepare('SELECT status, COUNT(*) AS cnt FROM %i GROUP BY status', SEOProCookieConsent_Data_Request_Store::table()), ARRAY_A);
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
        if (!SEOProCookieConsent_Data_Request_Store::ready()) {
            return array('rows' => array(), 'total' => 0);
        }
        $per_page = max(1, min(100, (int) $per_page));
        $offset   = max(0, ((int) $page - 1) * $per_page);
        $table    = SEOProCookieConsent_Data_Request_Store::table();

        if ('all' !== $status && in_array($status, SEOProCookieConsent_Data_Request_Store::STATUSES, true)) {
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
            $rows[] = SEOProCookieConsent_Data_Request_Store::hydrate($row);
        }
        return array('rows' => $rows, 'total' => $total);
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
    public static function advance_clock(array $row, $new_status, $id_status, $extend_days, $now) {
        $clock = array(
            'due_at'          => (int) $row['due_at'],
            'paused_at'       => (int) $row['paused_at'],
            'paused_seconds'  => (int) $row['paused_seconds'],
            'identity_status' => $id_status,
        );
        if ('awaiting_id' === $new_status) {
            $clock = self::pause_clock($clock, $now);
        } else {
            $clock = self::resume_clock($clock, $now);
        }
        if ('unverified' !== $new_status && 0 === $clock['due_at']) {
            $clock['due_at'] = $now + SEOProCookieConsent_Data_Request_Store::SLA_DAYS * DAY_IN_SECONDS;
        }
        if ($extend_days > 0) {
            $base            = $clock['due_at'] > 0 ? $clock['due_at'] : $now;
            $clock['due_at'] = $base + min(60, $extend_days) * DAY_IN_SECONDS;
        }
        return $clock;
    }

    /**
     * Bounded retention cleanup for expired unverified rows, aged PII, and old logs.
     *
     * @return array{expired:int,scrubbed:int,deleted_logs:int}
     */
    public static function cleanup() {
        $result = array('expired' => 0, 'scrubbed' => 0, 'deleted_logs' => 0);
        if (!SEOProCookieConsent_Data_Request_Store::ready()) {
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
            wp_schedule_single_event($now + 300, SEOProCookieConsent_Data_Request_Store::CRON);
        }
        update_option(
            self::LAST_CLEANUP_OPTION,
            array(
                'time'         => $now,
                'expired'      => (int) $result['expired'],
                'scrubbed'     => (int) $result['scrubbed'],
                'deleted_logs' => (int) $result['deleted_logs'],
            ),
            false
        );
        return $result;
    }

    /**
     * Pause the 4-week clock when awaiting proof of identity.
     *
     * @param array{due_at:int,paused_at:int,paused_seconds:int,identity_status:string} $clock Clock state.
     * @param int                                                                       $now   Current timestamp.
     * @return array{due_at:int,paused_at:int,paused_seconds:int,identity_status:string}
     */
    private static function pause_clock(array $clock, $now) {
        if (0 === $clock['paused_at']) {
            $clock['paused_at'] = $now;
            if (in_array($clock['identity_status'], array('unverified', 'email_verified'), true)) {
                $clock['identity_status'] = 'proof_requested';
            }
        }
        return $clock;
    }

    /**
     * Resume the 4-week clock after leaving awaiting_id state.
     *
     * @param array{due_at:int,paused_at:int,paused_seconds:int,identity_status:string} $clock Clock state.
     * @param int                                                                       $now   Current timestamp.
     * @return array{due_at:int,paused_at:int,paused_seconds:int,identity_status:string}
     */
    private static function resume_clock(array $clock, $now) {
        if ($clock['paused_at'] > 0) {
            $delta                   = max(0, $now - $clock['paused_at']);
            $clock['paused_seconds'] += $delta;
            if ($clock['due_at'] > 0) {
                $clock['due_at'] += $delta;
            }
            $clock['paused_at'] = 0;
        }
        return $clock;
    }

    /**
     * Delete expired unverified requests (> 7 days).
     *
     * @param int $now Current Unix timestamp.
     * @return int
     */
    private static function delete_expired_unverified($now) {
        global $wpdb;
        $fallback_cutoff = $now - SEOProCookieConsent_Data_Request_Store::VERIFY_TTL;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed cleanup on private table.
        return max(0, (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE status = %s AND ((verify_expires_at > 0 AND verify_expires_at < %d) OR (verify_expires_at = 0 AND created_at < %d)) ORDER BY created_at LIMIT 500', SEOProCookieConsent_Data_Request_Store::table(), 'unverified', $now, $fallback_cutoff)));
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
        return max(0, (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE status IN (%s, %s) AND ((completed_at > 0 AND completed_at < %d) OR (completed_at = 0 AND updated_at < %d)) ORDER BY completed_at LIMIT 500', SEOProCookieConsent_Data_Request_Store::table(), 'completed', 'declined', $cutoff, $cutoff)));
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
        $table = SEOProCookieConsent_Data_Request_Store::table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded indexed batch read for PII scrubbing.
        $rows     = $wpdb->get_results($wpdb->prepare('SELECT id, audit_log FROM %i WHERE status IN (%s, %s) AND scrubbed_at = 0 AND ((completed_at > 0 AND completed_at < %d) OR (completed_at = 0 AND updated_at < %d)) ORDER BY completed_at LIMIT 500', $table, 'completed', 'declined', $cutoff, $cutoff), ARRAY_A);
        $scrubbed = 0;
        foreach (is_array($rows) ? $rows : array() as $item) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- primary-key scrub of personal details on private table.
            $ok = $wpdb->update(
                $table,
                array(
                    'updated_at'         => $now,
                    'scrubbed_at'        => $now,
                    'verify_token_hash'  => '',
                    'requester_name'     => '',
                    'requester_email'    => '',
                    'requester_phone'    => '',
                    'subject_name'       => '',
                    'subject_email'      => '',
                    'consent_id'         => '',
                    'relationship_other' => '',
                    'notes'              => '',
                    'audit_log'          => (string) wp_json_encode(self::anonymise_audit((string) ($item['audit_log'] ?? ''), $now)),
                ),
                array('id' => (int) $item['id']),
                array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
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
        return max(0, (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE scrubbed_at > 0 AND ((completed_at > 0 AND completed_at < %d) OR (completed_at = 0 AND updated_at < %d)) ORDER BY completed_at LIMIT 500', SEOProCookieConsent_Data_Request_Store::table(), $cutoff, $cutoff)));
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
}
