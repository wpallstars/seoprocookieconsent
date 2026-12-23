<?php
/**
 * Read-only site record matching and WordPress Core privacy request bridge for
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

final class SEOProCookieConsent_Data_Request_Matcher {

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
        $target = self::validate_core_target($id, $action);
        if (is_wp_error($target)) {
            return $target;
        }
        $request_id = wp_create_user_request($target['email'], $action, array(), 'confirmed');
        if (is_wp_error($request_id)) {
            return $request_id;
        }
        $is_export = 'export_personal_data' === $action;
        SEOProCookieConsent_Data_Request_Store::update(
            $id,
            array(
                'status'                             => 'open' === $target['status'] ? 'in_progress' : $target['status'],
                $is_export ? 'wp_export_id' : 'wp_erase_id' => (int) $request_id,
                'event'                              => $is_export ? 'wp_export_created' : 'wp_erase_created',
                'note'                               => $is_export
                    ? sprintf('Created WordPress Export Personal Data request #%d.', (int) $request_id)
                    : sprintf('Created WordPress Erase Personal Data request #%d (admin confirmed verification).', (int) $request_id),
            ),
            $actor
        );
        return (int) $request_id;
    }

    /**
     * Read-only summary of where the target email (or consent ID) appears on
     * this site to help administrators verify legitimacy before acting.
     *
     * @param array<string,mixed> $row Hydrated request row.
     * @return array<string,mixed>
     */
    public static function site_matches(array $row) {
        $email   = self::target_email($row);
        $summary = array(
            'target_email'    => $email,
            'user'            => null,
            'comments'        => 0,
            'consent_records' => 0,
            'wp_requests'     => array(),
            'woocommerce'     => null,
            'fluentcrm'       => null,
            'fluentsupport'   => null,
            'fluentforms'     => null,
            'total_signals'   => 0,
        );

        if (is_email($email)) {
            $summary = self::match_core_signals($summary, $email);
            $summary = self::match_plugin_signals($summary, $email);
        }
        $rec_count                  = self::match_consent_records((string) ($row['consent_id'] ?? ''));
        $summary['consent_records'] = $rec_count;
        if ($rec_count > 0) {
            ++$summary['total_signals'];
        }
        return $summary;
    }

    /**
     * Validate request row and email before creating a WordPress Core privacy request.
     *
     * @param int    $id     Request ID.
     * @param string $action WordPress privacy action.
     * @return array{email:string,status:string}|WP_Error
     */
    private static function validate_core_target($id, $action) {
        if (!in_array($action, array('export_personal_data', 'remove_personal_data'), true)) {
            return new WP_Error('spcc_dsar_bad_action', __('Unsupported WordPress privacy action.', 'seoprocookieconsent'));
        }
        $row = SEOProCookieConsent_Data_Request_Store::get($id);
        if (!$row || !empty($row['scrubbed_at'])) {
            return new WP_Error('spcc_dsar_not_found', __('Request not found or already scrubbed.', 'seoprocookieconsent'));
        }
        if ('proof_verified' !== (string) ($row['identity_status'] ?? '')) {
            return new WP_Error('spcc_dsar_unverified_identity', __('Verify requester identity and authority before creating a WordPress export or erasure request.', 'seoprocookieconsent'));
        }
        $email = self::target_email($row);
        if (!is_email($email)) {
            return new WP_Error('spcc_dsar_no_email', __('No valid target email address is recorded for this request.', 'seoprocookieconsent'));
        }
        return array('email' => $email, 'status' => (string) $row['status']);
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
        $wp_reqs = $wpdb->get_results($wpdb->prepare("SELECT ID, post_name, post_status, post_date_gmt FROM {$wpdb->posts} WHERE post_type = %s AND post_title = %s ORDER BY ID DESC LIMIT 10", 'user_request', $email), ARRAY_A);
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
        $summary['woocommerce'] = self::match_woocommerce($email);
        if (is_int($summary['woocommerce']) && $summary['woocommerce'] > 0) {
            ++$summary['total_signals'];
        }
        $summary['fluentcrm'] = self::match_fluentcrm($email);
        if (is_array($summary['fluentcrm'])) {
            ++$summary['total_signals'];
        }
        $summary['fluentsupport'] = self::match_fluentsupport($email);
        if (is_array($summary['fluentsupport'])) {
            ++$summary['total_signals'];
        }
        $summary['fluentforms'] = self::match_fluentforms($email);
        if (is_int($summary['fluentforms']) && $summary['fluentforms'] > 0) {
            ++$summary['total_signals'];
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
        $orders = wc_get_orders(array('billing_email' => $email, 'limit' => 1, 'paginate' => true, 'return' => 'ids'));
        if (is_object($orders) && isset($orders->total)) {
            return (int) $orders->total;
        }
        return is_array($orders) ? count($orders) : 0;
    }

    /**
     * Check FluentCRM subscriber ID, status and DSAR hold tag when active.
     *
     * @param string $email Target email.
     * @return array{id:int,status:string,hold:bool}|string|null
     */
    private static function match_fluentcrm($email) {
        if (!class_exists('FluentCrm\App\Models\Subscriber')) {
            return null;
        }
        try {
            $contact = \FluentCrm\App\Models\Subscriber::where('email', $email)->first();
            if (!$contact) {
                return 'none';
            }
            $hold = false;
            if (is_callable(array($contact, 'hasAnyTagId')) && class_exists('FluentCrm\App\Models\Tag')) {
                $tag  = \FluentCrm\App\Models\Tag::where('slug', SEOProCookieConsent_Data_Request_Integrations::CRM_TAG_SLUG)->first();
                $hold = $tag && !empty($tag->id) ? (bool) call_user_func(array($contact, 'hasAnyTagId'), array((int) $tag->id)) : false;
            }
            return array(
                'id'     => (int) $contact->id,
                'status' => (string) ($contact->status ?? 'found'),
                'hold'   => $hold,
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Check Fluent Support customer and ticket count when active (read-only).
     *
     * @param string $email Target email.
     * @return array{id:int,tickets:int}|string|null
     */
    private static function match_fluentsupport($email) {
        global $wpdb;
        $persons = $wpdb->prefix . 'fs_persons';
        $tickets = $wpdb->prefix . 'fs_tickets';
        if (!self::table_exists($persons) || !self::table_exists($tickets)) {
            return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read-only customer lookup on Fluent Support table.
        $person_id = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE email = %s AND person_type = %s LIMIT 1', $persons, $email, 'customer'));
        if ($person_id <= 0) {
            return 'none';
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read-only ticket count for matched customer.
        $count = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE customer_id = %d', $tickets, $person_id));
        return array(
            'id'      => $person_id,
            'tickets' => $count,
        );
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
        if (self::table_exists($details)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- exact match on normalized Fluent Forms field value.
            return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(DISTINCT submission_id) FROM %i WHERE field_value = %s', $details, $email));
        }
        $submissions = $wpdb->prefix . 'fluentform_submissions';
        if (self::table_exists($submissions)) {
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
        if (!preg_match('/^[a-f0-9]{32}$/D', $consent_id) || SEOProCookieConsent_Records::SCHEMA_VERSION !== get_option(SEOProCookieConsent_Records::SCHEMA)) {
            return 0;
        }
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- indexed visitor_id count on our own records table.
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE visitor_id = %s', $wpdb->prefix . 'seoprocookieconsent_records', $consent_id));
    }
}
