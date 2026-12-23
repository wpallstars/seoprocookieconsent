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

final class SEOProCookieConsent_Data_Request extends SEOProCookieConsent_Feature {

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
            'data_request_turnstile'      => array(
                'type'        => 'bool',
                'default'     => true,
                'parent'      => self::KEY,
                'label'       => __('Use Cloudflare Turnstile when configured', 'seoprocookieconsent'),
                'description' => __('Automatically uses configured Turnstile keys from Simple Cloudflare Turnstile, Fluent Forms or FluentAuth to protect the form against spam, verifying tokens server-side before accepting a request.', 'seoprocookieconsent'),
            ),
            'data_request_crm_hold'       => array(
                'type'        => 'bool',
                'default'     => true,
                'parent'      => self::KEY,
                'label'       => __('Flag existing FluentCRM contacts for verification', 'seoprocookieconsent'),
                'description' => __('When FluentCRM is active and an existing contact matches a verified request, adds a compliance hold tag and internal note warning staff to verify identity before disclosing or deleting data. Never creates a marketing subscriber.', 'seoprocookieconsent'),
            ),
            'data_request_support_ticket' => array(
                'type'        => 'bool',
                'default'     => true,
                'parent'      => self::KEY,
                'label'       => __('Open a Fluent Support verification ticket', 'seoprocookieconsent'),
                'description' => __('When Fluent Support is active, creates a support ticket with a customer-safe summary and a private internal agent checklist on verified requests so staff follow identity verification steps before responding.', 'seoprocookieconsent'),
            ),
        );
    }

    /** Register hooks: retention/admin management stays available once storage exists. */
    public static function boot() {
        add_action('admin_init', array('SEOProCookieConsent_Data_Request_Store', 'sync'));
        add_action('seoprocookieconsent_settings_changed', array('SEOProCookieConsent_Data_Request_Store', 'sync'));
        add_action(SEOProCookieConsent_Data_Request_Store::CRON, function () {
            SEOProCookieConsent_Data_Request_Lifecycle::cleanup();
        });
        add_action('seoprocookieconsent_setting_panel', array(__CLASS__, 'panel'));
        add_action('admin_post_seoprocookieconsent_data_requests_export', array('SEOProCookieConsent_Data_Request_Export', 'export_csv'));
        SEOProCookieConsent_Data_Request_CRM::boot();
        SEOProCookieConsent_Data_Request_Support::boot();
        self::ensure_cron();
        self::boot_admin();

        if (defined('WP_CLI') && WP_CLI) {
            WP_CLI::add_command('seoprocookieconsent requests', array('SEOProCookieConsent_Data_Request_Mail', 'cli'));
        }
        if (!self::enabled()) {
            return;
        }
        add_action('init', array(__CLASS__, 'register'));
        add_action('rest_api_init', array(__CLASS__, 'routes'));
        add_action('template_redirect', array('SEOProCookieConsent_Data_Request_Mail', 'handle_verification'), 1);
    }

    /** Self-heal missing daily retention cleanup cron when feature or table exists. */
    private static function ensure_cron() {
        if ((self::enabled() || get_option(SEOProCookieConsent_Data_Request_Store::SCHEMA)) && !wp_next_scheduled(SEOProCookieConsent_Data_Request_Store::CRON)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', SEOProCookieConsent_Data_Request_Store::CRON);
        }
    }

    /** Load and boot Tools → Personal Data Requests admin classes when needed. */
    private static function boot_admin() {
        if (!is_admin() || (!self::enabled() && !SEOProCookieConsent_Data_Request_Store::ready())) {
            return;
        }
        require_once SEOPROCOOKIECONSENT_DIR . 'includes/admin/class-seoprocookieconsent-data-requests-list-view.php';
        require_once SEOPROCOOKIECONSENT_DIR . 'includes/admin/class-seoprocookieconsent-data-requests-cards.php';
        require_once SEOPROCOOKIECONSENT_DIR . 'includes/admin/class-seoprocookieconsent-data-requests-view.php';
        require_once SEOPROCOOKIECONSENT_DIR . 'includes/admin/class-seoprocookieconsent-data-requests-actions.php';
        require_once SEOPROCOOKIECONSENT_DIR . 'includes/admin/class-seoprocookieconsent-data-requests-page.php';
        SEOProCookieConsent_Data_Requests_Page::boot();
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
        $clean = SEOProCookieConsent_Data_Request_Intake::validate($data);
        if (is_wp_error($clean)) {
            return $clean;
        }
        $created = SEOProCookieConsent_Data_Request_Store::create($clean);
        if (is_wp_error($created)) {
            return $created;
        }
        SEOProCookieConsent_Data_Request_Mail::send_verification_email($created);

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
        $counts    = SEOProCookieConsent_Data_Request_Lifecycle::counts();
        $active    = (int) $counts['open'] + (int) $counts['awaiting_id'] + (int) $counts['in_progress'];
        $url       = admin_url('tools.php?page=seoprocookieconsent-requests');
        $turnstile = SEOProCookieConsent_Data_Request_Turnstile::config();
        $ts_note   = '' !== $turnstile['site_key']
            ? sprintf(/* translators: %s: Turnstile source plugin name. */ __('Spam protection: Cloudflare Turnstile active (%s).', 'seoprocookieconsent'), SEOProCookieConsent_Data_Request_Turnstile::source_label($turnstile['source']))
            : __('Spam protection: Cloudflare Turnstile is not configured on this site yet. Add keys in Simple Cloudflare Turnstile, Fluent Forms or FluentAuth to protect this form.', 'seoprocookieconsent');
        echo '<div class="spcc-panel-note"><p>' . esc_html(sprintf(
            /* translators: %d: active personal data request count. */
            _n('Active requests needing attention: %d.', 'Active requests needing attention: %d.', $active, 'seoprocookieconsent'),
            $active
        )) . '</p><p>' . esc_html($ts_note) . '</p><p><a class="button button-primary" href="' . esc_url($url) . '">' . esc_html__('Open Personal Data Requests', 'seoprocookieconsent') . '</a>';
        if (SEOProCookieConsent_Data_Request_Store::ready()) {
            $export = wp_nonce_url(admin_url('admin-post.php?action=seoprocookieconsent_data_requests_export'), 'seoprocookieconsent_data_requests_export');
            echo ' <a class="button" href="' . esc_url($export) . '">' . esc_html__('Export requests (CSV)', 'seoprocookieconsent') . '</a>';
        }
        echo '</p></div>';
    }
}
