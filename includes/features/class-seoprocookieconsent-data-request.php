<?php
/**
 * Personal Data Requests (DSAR): feature registration, settings and REST intake.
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

final class SEOProCookieConsent_Data_Request {

    const KEY = 'data_request';

    const SHORTCODE = 'spcc_data_request';

    const BLOCK = 'data-request';

    const ANCHOR = '#data-request';

    const REST_NAMESPACE = 'seoprocookieconsent/v1';

    const REST_ROUTE = '/data-requests';

    const VERIFY_ARG = 'spcc_dsar_verify';

    const SCRIPT_HANDLE = 'seoprocookieconsent-data-request';

    const RATE_LIMIT = 3;

    const MIN_FILL_MS = 2500;

    /**
     * Settings rendered and saved by the shared settings screen.
     *
     * @return array<string,array>
     */
    public static function settings() {
        return array(
            self::KEY                 => array(
                'type'        => 'bool',
                'default'     => false,
                'tab'         => 'policies',
                'label'       => __('Personal data requests (DSAR)', 'seoprocookieconsent'),
                'description' => __('Adds the Personal data request block and [spcc_data_request] shortcode, a page-cache-safe intake form with mandatory email ownership verification, anti-spoofing safeguards, 4-week SLA tracking, and an admin screen under Tools → Personal Data Requests. Off by default; never deletes data automatically.', 'seoprocookieconsent'),
                'reload'      => true,
            ),
            'data_request_email'      => array(
                'type'        => 'text',
                'default'     => '',
                'parent'      => self::KEY,
                'network'     => false,
                'label'       => __('Notification email', 'seoprocookieconsent'),
                'description' => __('Email address notified when a personal data request is verified (and used as Reply-To on follow-up emails). Leave empty to use the site administrator email.', 'seoprocookieconsent'),
            ),
            'data_request_page_url'   => array(
                'type'        => 'url',
                'default'     => '',
                'parent'      => self::KEY,
                'network'     => false,
                'label'       => __('Request form page', 'seoprocookieconsent'),
                'description' => __('Optional: link to the page hosting the Personal data request block if it is separate from your Privacy Policy page. When empty, the Privacy Policy links to #data-request on the same page.', 'seoprocookieconsent'),
            ),
            'data_request_days'       => array(
                'type'        => 'int',
                'default'     => 365,
                'min'         => 30,
                'max'         => 3650,
                'parent'      => self::KEY,
                'label'       => __('Keep personal request details (days)', 'seoprocookieconsent'),
                'description' => __('Days after completion or refusal before requester names, emails, notes and consent IDs are scrubbed automatically. Default: 365 (1 year). Unverified submissions are deleted automatically after 7 days.', 'seoprocookieconsent'),
            ),
            'data_request_log_days'   => array(
                'type'        => 'int',
                'default'     => 1095,
                'min'         => 0,
                'max'         => 3650,
                'parent'      => self::KEY,
                'label'       => __('Keep anonymised compliance log (days total)', 'seoprocookieconsent'),
                'description' => __('Total days to keep the scrubbed, non-personal compliance record (reference, dates, request type and outcome — no names, emails or notes) to evidence statutory handling. Set to 0 to delete the row completely after the detail retention period above. Default: 1095 (3 years).', 'seoprocookieconsent'),
            ),
            'data_request_wp_core'    => array(
                'type'        => 'bool',
                'default'     => true,
                'parent'      => self::KEY,
                'label'       => __('Offer WordPress Export & Erase handoff', 'seoprocookieconsent'),
                'description' => __('Shows administrator-confirmed buttons in Tools → Personal Data Requests to create WordPress Export or Erase requests after verifying identity. Nothing is exported or erased automatically.', 'seoprocookieconsent'),
            ),
            'data_request_turnstile'  => array(
                'type'        => 'bool',
                'default'     => true,
                'parent'      => self::KEY,
                'label'       => __('Use Cloudflare Turnstile when active', 'seoprocookieconsent'),
                'description' => __('When Simple Cloudflare Turnstile is active and configured, renders its widget on the form and checks the token before accepting a request.', 'seoprocookieconsent'),
            ),
        );
    }

    /**
     * Register hooks: retention/admin management stays available once storage
     * exists; visitor intake hooks run only when enabled.
     */
    public static function boot() {
        add_action('admin_init', array('SEOProCookieConsent_Data_Request_Store', 'sync'));
        add_action('seoprocookieconsent_settings_changed', array('SEOProCookieConsent_Data_Request_Store', 'sync'));
        add_action(SEOProCookieConsent_Data_Request_Store::CRON, function () {
            SEOProCookieConsent_Data_Request_Store::cleanup();
        });
        add_action('seoprocookieconsent_setting_panel', array(__CLASS__, 'panel'));
        add_action('admin_post_seoprocookieconsent_data_requests_export', array('SEOProCookieConsent_Data_Request_Matcher', 'export_csv'));

        if (is_admin() && (self::enabled() || SEOProCookieConsent_Data_Request_Store::ready())) {
            require_once SEOPROCOOKIECONSENT_DIR . 'includes/admin/class-seoprocookieconsent-data-requests-view.php';
            require_once SEOPROCOOKIECONSENT_DIR . 'includes/admin/class-seoprocookieconsent-data-requests-page.php';
            SEOProCookieConsent_Data_Requests_Page::boot();
        }
        if (defined('WP_CLI') && WP_CLI) {
            WP_CLI::add_command('seoprocookieconsent requests', array('SEOProCookieConsent_Data_Request_UI', 'cli'));
        }
        if (!self::enabled()) {
            return;
        }
        add_action('init', array(__CLASS__, 'register'));
        add_action('rest_api_init', array(__CLASS__, 'routes'));
        add_action('template_redirect', array('SEOProCookieConsent_Data_Request_UI', 'handle_verification'), 1);
    }

    /**
     * Whether Personal Data Requests is switched on.
     *
     * @return bool
     */
    public static function enabled() {
        return (bool) SEOProCookieConsent_Settings::get(self::KEY);
    }

    /** Register the shortcode and block. */
    public static function register() {
        add_shortcode(self::SHORTCODE, array('SEOProCookieConsent_Data_Request_UI', 'render'));
        SEOProCookieConsent_Setup::register_block(
            self::BLOCK,
            array(
                'title'       => __('Personal data request', 'seoprocookieconsent'),
                'description' => __('Page-cache-safe form for data subject access, correction, restriction and erasure requests with email verification.', 'seoprocookieconsent'),
                'icon'        => 'shield-alt',
                'attributes'  => array(
                    'heading' => array(
                        'type'        => 'string',
                        'default'     => '',
                        'label'       => __('Heading', 'seoprocookieconsent'),
                        'placeholder' => __('Personal data request', 'seoprocookieconsent'),
                    ),
                    'intro'   => array(
                        'type'    => 'boolean',
                        'default' => true,
                        'label'   => __('Show introduction text', 'seoprocookieconsent'),
                    ),
                ),
            ),
            array('SEOProCookieConsent_Data_Request_UI', 'render')
        );
    }

    /**
     * Plain-English summary of current DSAR retention settings.
     *
     * @return string
     */
    public static function retention_summary() {
        $days     = max(30, min(3650, (int) SEOProCookieConsent_Settings::get('data_request_days')));
        $log_days = max(0, min(3650, (int) SEOProCookieConsent_Settings::get('data_request_log_days')));
        if ($log_days > 0) {
            return sprintf(
                /* translators: 1: days personal details are kept, 2: total days anonymised log is kept. */
                __('When you submit a personal data request, we keep its details for %1$s days after completion to handle any follow-up, then remove personal details and keep only an anonymised compliance record (reference, dates, request type and outcome) for up to %2$s days in total. Unconfirmed submissions are deleted automatically after 7 days.', 'seoprocookieconsent'),
                number_format_i18n($days),
                number_format_i18n(max($days, $log_days))
            );
        }
        return sprintf(
            /* translators: %s: days request records are kept. */
            __('When you submit a personal data request, we keep a record of it for %s days after completion to show we dealt with it, then delete it automatically. Unconfirmed submissions are deleted automatically after 7 days.', 'seoprocookieconsent'),
            number_format_i18n($days)
        );
    }

    /** Register the page-cache-safe write-only REST intake route. */
    public static function routes() {
        register_rest_route(
            self::REST_NAMESPACE,
            self::REST_ROUTE,
            array(
                'methods'             => 'POST',
                'callback'            => array(__CLASS__, 'submit'),
                'permission_callback' => array(__CLASS__, 'permission'),
            )
        );
    }

    /**
     * Require JSON content type and same-origin header to reject cross-site posts.
     *
     * @param WP_REST_Request $request REST request.
     * @return bool
     */
    public static function permission($request) {
        if (!self::enabled()) {
            return false;
        }
        $ct = strtolower(trim(explode(';', (string) ($request->get_header('content-type') ?? ''))[0]));
        if ('application/json' !== $ct) {
            return false;
        }
        $home   = wp_parse_url(home_url('/'));
        $source = wp_parse_url((string) ($request->get_header('origin') ?? ''));
        return is_array($source) && is_array($home)
            && isset($source['scheme'], $source['host'], $home['scheme'], $home['host'])
            && $source['scheme'] === $home['scheme']
            && 0 === strcasecmp((string) $source['host'], (string) $home['host'])
            && ($source['port'] ?? null) === ($home['port'] ?? null);
    }

    /**
     * Validate and store an unverified request, then send a one-time email
     * ownership verification link to the requester.
     *
     * @param WP_REST_Request $request REST request.
     * @return WP_REST_Response|WP_Error
     */
    public static function submit($request) {
        if (strlen((string) $request->get_body()) > 16384) {
            return new WP_Error('spcc_dsar_too_large', __('Request payload is too large.', 'seoprocookieconsent'), array('status' => 413));
        }
        $data = $request->get_json_params();
        if (!is_array($data)) {
            return new WP_Error('spcc_dsar_invalid', __('Invalid request format.', 'seoprocookieconsent'), array('status' => 400));
        }
        $generic_ok = new WP_REST_Response(
            array(
                'status'  => 'pending_verification',
                'message' => __('Thank you. If your email address is valid, we have sent you a verification link. Open the link in your email to confirm your request.', 'seoprocookieconsent'),
            ),
            202
        );
        if (!empty($data['website'])) {
            return $generic_ok;
        }
        $clean = self::validate_submission($data);
        if (is_wp_error($clean)) {
            return $clean;
        }
        $created = SEOProCookieConsent_Data_Request_Store::create($clean);
        if (is_wp_error($created)) {
            return $created;
        }
        SEOProCookieConsent_Data_Request_UI::send_verification_email($created);

        /**
         * Fires after an unverified personal data request is stored and its
         * email verification link is sent.
         *
         * @since 1.1.0
         *
         * @param array<string,mixed> $public_row Stored request row (without raw token).
         */
        $public_row = $created;
        unset($public_row['token']);
        do_action('seoprocookieconsent_data_request_submitted', $public_row);
        return $generic_ok;
    }

    /**
     * Settings card panel: queue count, link to Tools → Personal Data Requests,
     * and CSV export button.
     *
     * @param string $key Setting key.
     */
    public static function panel($key) {
        if (self::KEY !== $key || !current_user_can('manage_options') || is_network_admin()) {
            return;
        }
        if (!self::enabled() && !SEOProCookieConsent_Data_Request_Store::ready()) {
            return;
        }
        $counts = SEOProCookieConsent_Data_Request_Store::counts();
        $active = (int) $counts['open'] + (int) $counts['awaiting_id'] + (int) $counts['in_progress'];
        $url    = admin_url('tools.php?page=seoprocookieconsent-requests');
        echo '<div class="spcc-panel-note"><p>' . esc_html(sprintf(
            /* translators: %d: active personal data request count. */
            _n('Active requests needing attention: %d.', 'Active requests needing attention: %d.', $active, 'seoprocookieconsent'),
            $active
        )) . '</p><p><a class="button button-primary" href="' . esc_url($url) . '">' . esc_html__('Open Personal Data Requests', 'seoprocookieconsent') . '</a>';
        if (SEOProCookieConsent_Data_Request_Store::ready()) {
            $export = wp_nonce_url(admin_url('admin-post.php?action=seoprocookieconsent_data_requests_export'), 'seoprocookieconsent_data_requests_export');
            echo ' <a class="button" href="' . esc_url($export) . '">' . esc_html__('Export requests (CSV)', 'seoprocookieconsent') . '</a>';
        }
        echo '</p></div>';
    }

    /**
     * Validate bot-timing, declaration, fields, Turnstile and rate limits.
     *
     * @param array<string,mixed> $data Decoded JSON payload.
     * @return array<string,mixed>|WP_Error
     */
    private static function validate_submission(array $data) {
        $elapsed = isset($data['elapsed_ms']) && is_numeric($data['elapsed_ms']) ? (int) $data['elapsed_ms'] : 0;
        if ($elapsed > 0 && $elapsed < self::MIN_FILL_MS) {
            return new WP_Error('spcc_dsar_too_fast', __('Please review the form details and submit again.', 'seoprocookieconsent'), array('status' => 429));
        }
        if (empty($data['confirm'])) {
            return new WP_Error('spcc_dsar_confirm', __('Please tick the confirmation box before submitting.', 'seoprocookieconsent'), array('status' => 400));
        }
        $fields = self::sanitize_fields($data);
        $error  = self::check_required_fields($fields);
        if (is_wp_error($error)) {
            return $error;
        }
        if (!self::check_turnstile((string) ($data['turnstile'] ?? ''))) {
            return new WP_Error('spcc_dsar_turnstile', __('Please complete the security check and try again.', 'seoprocookieconsent'), array('status' => 400));
        }
        if (!self::within_rate_limit((string) $fields['requester_email'])) {
            return new WP_Error('spcc_dsar_rate_limit', __('Too many requests were submitted recently. Please wait an hour before trying again, or email us directly.', 'seoprocookieconsent'), array('status' => 429));
        }
        return $fields;
    }

    /**
     * Sanitize submitted form fields into a bounded storage array.
     *
     * @param array<string,mixed> $data Raw JSON payload.
     * @return array<string,mixed>
     */
    private static function sanitize_fields(array $data) {
        $on_behalf = 'other' === ($data['on_behalf_of'] ?? '') ? 'other' : 'self';
        $consent   = strtolower(trim((string) ($data['consent_id'] ?? '')));
        $types     = array_values(array_intersect(array_map('sanitize_key', (array) ($data['request_types'] ?? array())), array_keys(SEOProCookieConsent_Data_Request_UI::request_type_options())));
        $rels      = array_values(array_intersect(array_map('sanitize_key', (array) ($data['relationships'] ?? array())), array_keys(SEOProCookieConsent_Data_Request_UI::relationship_options())));

        return array(
            'on_behalf_of'    => $on_behalf,
            'requester_name'  => substr(sanitize_text_field((string) ($data['requester_name'] ?? '')), 0, 200),
            'requester_email' => substr(sanitize_email((string) ($data['requester_email'] ?? '')), 0, 200),
            'requester_phone' => substr(sanitize_text_field((string) ($data['requester_phone'] ?? '')), 0, 60),
            'subject_name'    => 'other' === $on_behalf ? substr(sanitize_text_field((string) ($data['subject_name'] ?? '')), 0, 200) : '',
            'subject_email'   => 'other' === $on_behalf ? substr(sanitize_email((string) ($data['subject_email'] ?? '')), 0, 200) : '',
            'consent_id'      => preg_match('/^[a-f0-9]{32}$/D', $consent) ? $consent : '',
            'request_types'   => $types,
            'relationships'   => $rels,
            'notes'           => substr(sanitize_textarea_field((string) ($data['notes'] ?? '')), 0, 5000),
        );
    }

    /**
     * Check mandatory requester, subject and request-type fields.
     *
     * @param array<string,mixed> $fields Sanitized submission fields.
     * @return true|WP_Error
     */
    private static function check_required_fields(array $fields) {
        if ('' === $fields['requester_name'] || !is_email((string) $fields['requester_email'])) {
            return new WP_Error('spcc_dsar_contact', __('Please enter your name and a valid email address.', 'seoprocookieconsent'), array('status' => 400));
        }
        if ('other' === $fields['on_behalf_of'] && ('' === $fields['subject_name'] || !is_email((string) $fields['subject_email']))) {
            return new WP_Error('spcc_dsar_subject', __('Please enter the full name and email address of the person this request is about.', 'seoprocookieconsent'), array('status' => 400));
        }
        if (empty($fields['request_types'])) {
            return new WP_Error('spcc_dsar_types', __('Please choose at least one request type.', 'seoprocookieconsent'), array('status' => 400));
        }
        return true;
    }

    /**
     * Check Cloudflare Turnstile token when active and opted in.
     *
     * @param string $token Raw token.
     * @return bool
     */
    private static function check_turnstile($token) {
        if ('' === SEOProCookieConsent_Data_Request_UI::turnstile_site_key() || !function_exists('cfturnstile_check')) {
            return true;
        }
        $clean = sanitize_text_field($token);
        if ('' === $clean) {
            return false;
        }
        $result = cfturnstile_check($clean);
        return is_array($result) && !empty($result['success']);
    }

    /**
     * Transient-backed per-hour rate limiting keyed by HMAC of IP and email.
     *
     * @param string $email Requester email.
     * @return bool
     */
    private static function within_rate_limit($email) {
        $ip   = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $keys = array('seoprocookieconsent_dsar_rl_e_' . substr(hash_hmac('sha256', strtolower($email), wp_salt('auth')), 0, 20));
        if ('' !== $ip) {
            $keys[] = 'seoprocookieconsent_dsar_rl_i_' . substr(hash_hmac('sha256', $ip, wp_salt('auth')), 0, 20);
        }
        foreach ($keys as $key) {
            if ((int) get_transient($key) >= self::RATE_LIMIT) {
                return false;
            }
        }
        foreach ($keys as $key) {
            set_transient($key, (int) get_transient($key) + 1, HOUR_IN_SECONDS);
        }
        return true;
    }
}
