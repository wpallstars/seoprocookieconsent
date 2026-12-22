<?php
/**
 * Personal data requests (DSAR): page-cache-safe front-end form, signed email
 * ownership verification, anti-spoofing admin workflow and WordPress Core
 * Export/Erase integration.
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
    const REST_NAMESPACE = 'seoprocookieconsent/v1';
    const REST_ROUTE = '/data-requests';
    const VERIFY_ARG = 'spcc_dsar_verify';
    const SCRIPT_HANDLE = 'seoprocookieconsent-data-request';

    /** Max submissions per hour per hashed IP or hashed email. */
    const RATE_LIMIT = 3;

    /** Minimum browser fill time in milliseconds before accepting a submission. */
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
                'label'       => __('Personal data requests', 'seoprocookieconsent'),
                'description' => __('Adds the Personal data request block and [spcc_data_request] shortcode, a page-cache-safe intake form and a Tools → Personal Data Requests queue with email verification, identity-check pauses, four-week deadlines and WordPress Export/Erase links. Requests never erase data automatically. Off by default; not legal advice.', 'seoprocookieconsent'),
                'panel'       => true,
                'reload'      => true,
            ),
            'data_request_email'      => array(
                'type'        => 'text',
                'default'     => '',
                'parent'      => self::KEY,
                'network'     => false,
                'label'       => __('Notification email', 'seoprocookieconsent'),
                'description' => __('Address notified after a requester confirms their email. Leave empty to use the site administration email.', 'seoprocookieconsent'),
                'placeholder' => (string) get_option('admin_email'),
            ),
            'data_request_page_url'   => array(
                'type'        => 'url',
                'default'     => '',
                'parent'      => self::KEY,
                'network'     => false,
                'label'       => __('Request form page', 'seoprocookieconsent'),
                'description' => __('Optional: page holding the Personal data request block. Leave empty if the form sits on your privacy policy page (links to #data-request).', 'seoprocookieconsent'),
                'placeholder' => '#data-request',
            ),
            'data_request_days'       => array(
                'type'        => 'int',
                'default'     => 365,
                'min'         => 30,
                'max'         => 3650,
                'unit'        => __('days', 'seoprocookieconsent'),
                'parent'      => self::KEY,
                'label'       => __('Keep request details for', 'seoprocookieconsent'),
                'description' => __('Days to keep a completed or declined request\'s personal details and notes before scrubbing them. Unverified submissions are deleted after 7 days.', 'seoprocookieconsent'),
            ),
            'data_request_log_days'   => array(
                'type'        => 'int',
                'default'     => 1095,
                'min'         => 0,
                'max'         => 3650,
                'unit'        => __('days', 'seoprocookieconsent'),
                'parent'      => self::KEY,
                'label'       => __('Keep anonymised compliance log for', 'seoprocookieconsent'),
                'description' => __('Total days from completion to keep only the reference, dates, request type and outcome (with all personal details scrubbed) to demonstrate compliance. Set to 0 to delete the whole row after detail retention.', 'seoprocookieconsent'),
            ),
            'data_request_wp_core'    => array(
                'type'        => 'bool',
                'default'     => true,
                'parent'      => self::KEY,
                'label'       => __('Offer WordPress Export and Erase actions', 'seoprocookieconsent'),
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
        add_action(SEOProCookieConsent_Data_Request_Store::CRON, array('SEOProCookieConsent_Data_Request_Store', 'run_cleanup'));
        add_action('seoprocookieconsent_setting_panel', array(__CLASS__, 'panel'));
        add_action('admin_post_seoprocookieconsent_data_requests_export', array('SEOProCookieConsent_Data_Request_Store', 'export_csv'));

        if (is_admin() && (self::enabled() || SEOProCookieConsent_Data_Request_Store::ready())) {
            require_once SEOPROCOOKIECONSENT_DIR . 'includes/admin/class-seoprocookieconsent-data-requests-page.php';
            SEOProCookieConsent_Data_Requests_Page::boot();
        }

        if (defined('WP_CLI') && WP_CLI) {
            WP_CLI::add_command('seoprocookieconsent requests', array(__CLASS__, 'cli'));
        }

        if (!self::enabled()) {
            return;
        }

        add_shortcode(self::SHORTCODE, array(__CLASS__, 'render'));
        add_action('init', array(__CLASS__, 'register_block'), 20);
        add_action('rest_api_init', array(__CLASS__, 'routes'));
        add_action('template_redirect', array(__CLASS__, 'handle_verification'), 5);
    }

    /**
     * Register the dynamic Gutenberg block.
     */
    public static function register_block() {
        SEOProCookieConsent_Setup::register_block(
            self::BLOCK,
            array(
                'title'       => __('Personal data request', 'seoprocookieconsent'),
                'description' => __('Verification-first data subject access and rights request form.', 'seoprocookieconsent'),
                'icon'        => 'id-alt',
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
                        'label'   => __('Short introduction', 'seoprocookieconsent'),
                    ),
                ),
            ),
            array(__CLASS__, 'render')
        );
    }

    /**
     * Request type options (key => label).
     *
     * @return array<string,string>
     */
    public static function request_type_options() {
        return array(
            'access'        => __('Provide a copy of my personal data (access)', 'seoprocookieconsent'),
            'erasure'       => __('Delete my personal data (erasure)', 'seoprocookieconsent'),
            'rectification' => __('Correct inaccurate or incomplete personal data', 'seoprocookieconsent'),
            'portability'   => __('Transfer my data in a machine-readable format (portability)', 'seoprocookieconsent'),
            'restriction'   => __('Restrict processing or object to how my data is used (including marketing)', 'seoprocookieconsent'),
            'withdraw'      => __('Withdraw previously given consent', 'seoprocookieconsent'),
        );
    }

    /**
     * Relationship options (key => label).
     *
     * @return array<string,string>
     */
    public static function relationship_options() {
        return array(
            'website_user' => __('Website visitor or user', 'seoprocookieconsent'),
            'customer'     => __('Customer or client', 'seoprocookieconsent'),
            'supplier'     => __('Supplier', 'seoprocookieconsent'),
            'contractor'   => __('Contractor', 'seoprocookieconsent'),
            'employee'     => __('Employee or applicant', 'seoprocookieconsent'),
            'other'        => __('Other', 'seoprocookieconsent'),
        );
    }

    /**
     * Structured decline / refusal reason labels for the admin workflow.
     *
     * @return array<string,string>
     */
    public static function refusal_reasons() {
        return array(
            ''                    => __('— Select reason (when declining) —', 'seoprocookieconsent'),
            'unverified_identity' => __('Unable to verify requester identity', 'seoprocookieconsent'),
            'missing_authority'   => __('Missing signed third-party authorisation', 'seoprocookieconsent'),
            'unfounded_excessive' => __('Manifestly unfounded, repetitive or excessive request', 'seoprocookieconsent'),
            'legal_obligation'    => __('Legal, tax or regulatory obligation to retain data', 'seoprocookieconsent'),
            'not_personal_data'   => __('Not personal data / third-party or public business record', 'seoprocookieconsent'),
            'no_data_held'        => __('No personal data held for this person', 'seoprocookieconsent'),
        );
    }

    /**
     * URL pointing to the request form (configured page, else #data-request).
     *
     * @return string
     */
    public static function form_url() {
        $url = trim((string) SEOProCookieConsent_Settings::get('data_request_page_url'));
        if ('' === $url) {
            return '#data-request';
        }
        $page_id = (int) url_to_postid($url);
        if ($page_id && $page_id === (int) get_queried_object_id()) {
            return '#data-request';
        }
        return $url;
    }

    /**
     * Plain-English summary of current DSAR retention settings, kept in step
     * with SEOProCookieConsent_Data_Request_Store::cleanup().
     *
     * @return string
     */
    public static function retention_summary() {
        $days     = max(30, min(3650, (int) SEOProCookieConsent_Settings::get('data_request_days')));
        $log_days = max(0, min(3650, (int) SEOProCookieConsent_Settings::get('data_request_log_days')));
        if ($log_days > 0) {
            $total = max($days, $log_days);
            return sprintf(
                /* translators: 1: days personal details are kept, 2: total days anonymised log is kept. */
                __('When you submit a personal data request, we keep its details for %1$s days after completion to handle any follow-up, then remove personal details and keep only an anonymised compliance record (reference, dates, request type and outcome) for up to %2$s days in total. Unconfirmed submissions are deleted automatically after 7 days.', 'seoprocookieconsent'),
                number_format_i18n($days),
                number_format_i18n($total)
            );
        }
        return sprintf(
            /* translators: %s: days request records are kept. */
            __('When you submit a personal data request, we keep a record of it for %s days after completion to show we dealt with it, then delete it automatically. Unconfirmed submissions are deleted automatically after 7 days.', 'seoprocookieconsent'),
            number_format_i18n($days)
        );
    }

    /**
     * Render the page-cache-safe front-end request form.
     *
     * @param array|string $atts Block or shortcode attributes.
     * @return string
     */
    public static function render($atts = array()) {
        if (!self::enabled()) {
            return '';
        }

        $stylesheet = 'assets/css/spcc.css';
        wp_enqueue_style('seoprocookieconsent', SEOProCookieConsent::asset_url($stylesheet), array(), SEOProCookieConsent_Setup::asset_version($stylesheet));
        wp_style_add_data('seoprocookieconsent', 'path', SEOPROCOOKIECONSENT_DIR . SEOProCookieConsent_Setup::asset_path($stylesheet));

        $script = 'assets/js/data-request.js';
        wp_enqueue_script(self::SCRIPT_HANDLE, SEOProCookieConsent::asset_url($script), array(), SEOProCookieConsent_Setup::asset_version($script), true);
        wp_add_inline_script(
            self::SCRIPT_HANDLE,
            'window.spccDataRequest=' . wp_json_encode(array(
                'endpoint' => esc_url_raw(rest_url(self::REST_NAMESPACE . self::REST_ROUTE)),
                'cookie'   => SEOProCookieConsent_Consent::COOKIE,
                'records'  => SEOProCookieConsent_Consent::enabled() && (bool) SEOProCookieConsent_Settings::get('consent_records'),
                'i18n'     => array(
                    'sending'     => __('Sending request…', 'seoprocookieconsent'),
                    'needType'    => __('Please select at least one request type.', 'seoprocookieconsent'),
                    'needConfirm' => __('Please tick the confirmation box before submitting.', 'seoprocookieconsent'),
                    'failed'      => __('Could not submit your request. Please check your details and try again.', 'seoprocookieconsent'),
                ),
            )) . ';',
            'before'
        );

        $atts    = shortcode_atts(array('heading' => '', 'intro' => true), is_array($atts) ? $atts : array(), self::SHORTCODE);
        $heading = '' !== trim((string) $atts['heading']) ? trim((string) $atts['heading']) : __('Personal data request', 'seoprocookieconsent');
        $intro   = SEOProCookieConsent_Setup::flag($atts['intro']);

        $turnstile_key = self::turnstile_site_key();
        if ('' !== $turnstile_key && function_exists('cfturnstile_script_enqueue')) {
            cfturnstile_script_enqueue();
        }

        $fallback_email = sanitize_email((string) SEOProCookieConsent_Settings::get('data_request_email'));

        ob_start();
        ?>
        <section class="spcc spcc-dsar" id="data-request" aria-labelledby="spcc-dsar-heading">
            <h2 id="spcc-dsar-heading" class="spcc-dsar__title"><?php echo esc_html($heading); ?></h2>
            <?php if ($intro) : ?>
                <p class="spcc-dsar__intro"><?php esc_html_e('Use this form to ask for a copy of your personal data, have it corrected, restrict or object to how it is used, or request deletion. We will first email you a one-time link to confirm your email address, and may ask for proportionate proof of identity (or signed written permission for someone else) before releasing or deleting personal data. We reply without undue delay and within four weeks.', 'seoprocookieconsent'); ?></p>
            <?php endif; ?>
            <noscript>
                <p class="spcc-dsar__noscript">
                    <?php
                    if ('' !== $fallback_email) {
                        echo esc_html(sprintf(
                            /* translators: %s: contact email address. */
                            __('JavaScript is needed to send this form online. You can email your request directly to %s.', 'seoprocookieconsent'),
                            $fallback_email
                        ));
                    } else {
                        esc_html_e('JavaScript is needed to send this form online. Please contact us using the details in our privacy policy.', 'seoprocookieconsent');
                    }
                    ?>
                </p>
            </noscript>
            <form class="spcc-dsar__form" method="post" action="#data-request" novalidate>
                <div class="spcc-dsar__hp" aria-hidden="true">
                    <label for="spcc-dsar-website"><?php esc_html_e('Leave this field empty', 'seoprocookieconsent'); ?></label>
                    <input type="text" id="spcc-dsar-website" name="website" value="" tabindex="-1" autocomplete="off" />
                </div>

                <fieldset class="spcc-dsar__fieldset">
                    <legend class="spcc-dsar__legend"><?php esc_html_e('Who is this request for?', 'seoprocookieconsent'); ?></legend>
                    <div class="spcc-dsar__choices spcc-dsar__choices--inline">
                        <label class="spcc-dsar__choice">
                            <input type="radio" name="on_behalf_of" value="self" checked />
                            <span><?php esc_html_e('Myself', 'seoprocookieconsent'); ?></span>
                        </label>
                        <label class="spcc-dsar__choice">
                            <input type="radio" name="on_behalf_of" value="other" />
                            <span><?php esc_html_e('Someone else (authorised representative)', 'seoprocookieconsent'); ?></span>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="spcc-dsar__fieldset spcc-dsar__other" hidden>
                    <legend class="spcc-dsar__legend"><?php esc_html_e('Person the data is about', 'seoprocookieconsent'); ?></legend>
                    <p class="spcc-dsar__help"><?php esc_html_e('Before releasing or changing another person\'s data (including for a spouse or relative), we will ask you for signed written authorisation and proportionate proof of identity.', 'seoprocookieconsent'); ?></p>
                    <div class="spcc-dsar__grid">
                        <div class="spcc-dsar__field">
                            <label for="spcc-dsar-subject-name"><?php esc_html_e('Data subject full name', 'seoprocookieconsent'); ?></label>
                            <input type="text" id="spcc-dsar-subject-name" name="subject_name" maxlength="200" autocomplete="off" />
                        </div>
                        <div class="spcc-dsar__field">
                            <label for="spcc-dsar-subject-email"><?php esc_html_e('Data subject email address', 'seoprocookieconsent'); ?></label>
                            <input type="email" id="spcc-dsar-subject-email" name="subject_email" maxlength="200" autocomplete="off" />
                        </div>
                    </div>
                </fieldset>

                <fieldset class="spcc-dsar__fieldset">
                    <legend class="spcc-dsar__legend"><?php esc_html_e('What would you like us to do?', 'seoprocookieconsent'); ?> <span class="spcc-dsar__req" aria-hidden="true">*</span></legend>
                    <div class="spcc-dsar__choices">
                        <?php foreach (self::request_type_options() as $value => $label) : ?>
                            <label class="spcc-dsar__choice">
                                <input type="checkbox" name="request_types[]" value="<?php echo esc_attr($value); ?>" />
                                <span><?php echo esc_html($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <fieldset class="spcc-dsar__fieldset">
                    <legend class="spcc-dsar__legend"><?php esc_html_e('Your relationship with us (optional)', 'seoprocookieconsent'); ?></legend>
                    <p class="spcc-dsar__help"><?php esc_html_e('Helps us locate records across our systems.', 'seoprocookieconsent'); ?></p>
                    <div class="spcc-dsar__choices spcc-dsar__choices--cols">
                        <?php foreach (self::relationship_options() as $value => $label) : ?>
                            <label class="spcc-dsar__choice">
                                <input type="checkbox" name="relationships[]" value="<?php echo esc_attr($value); ?>" />
                                <span><?php echo esc_html($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="spcc-dsar__grid">
                    <div class="spcc-dsar__field">
                        <label for="spcc-dsar-name"><?php esc_html_e('Your full name', 'seoprocookieconsent'); ?> <span class="spcc-dsar__req" aria-hidden="true">*</span></label>
                        <input type="text" id="spcc-dsar-name" name="requester_name" required maxlength="200" autocomplete="name" />
                    </div>
                    <div class="spcc-dsar__field">
                        <label for="spcc-dsar-email"><?php esc_html_e('Your email address', 'seoprocookieconsent'); ?> <span class="spcc-dsar__req" aria-hidden="true">*</span></label>
                        <input type="email" id="spcc-dsar-email" name="requester_email" required maxlength="200" autocomplete="email" />
                        <span class="spcc-dsar__help"><?php esc_html_e('We send a one-time link to verify this address before acting.', 'seoprocookieconsent'); ?></span>
                    </div>
                </div>

                <div class="spcc-dsar__grid">
                    <div class="spcc-dsar__field">
                        <label for="spcc-dsar-phone"><?php esc_html_e('Phone number (optional)', 'seoprocookieconsent'); ?></label>
                        <input type="tel" id="spcc-dsar-phone" name="requester_phone" maxlength="60" autocomplete="tel" />
                    </div>
                    <div class="spcc-dsar__field spcc-dsar__consent-id" hidden>
                        <label for="spcc-dsar-consent-id"><?php esc_html_e('Browser consent ID (optional)', 'seoprocookieconsent'); ?></label>
                        <input type="text" id="spcc-dsar-consent-id" name="consent_id" maxlength="32" pattern="[a-f0-9]{32}" dir="ltr" autocomplete="off" />
                        <span class="spcc-dsar__help"><?php esc_html_e('Filled in from this browser\'s cookie choice so we can locate anonymous consent records if needed.', 'seoprocookieconsent'); ?></span>
                    </div>
                </div>

                <div class="spcc-dsar__field">
                    <label for="spcc-dsar-notes"><?php esc_html_e('Details (optional)', 'seoprocookieconsent'); ?></label>
                    <textarea id="spcc-dsar-notes" name="notes" rows="5" maxlength="5000"></textarea>
                    <span class="spcc-dsar__help"><?php esc_html_e('Anything specific you are looking for, or details that help us find your records (such as an order number or another email address). Do not include passwords, card numbers or copies of identity documents here.', 'seoprocookieconsent'); ?></span>
                </div>

                <?php if ('' !== $turnstile_key) : ?>
                    <div class="spcc-dsar__turnstile">
                        <div class="cf-turnstile" data-sitekey="<?php echo esc_attr($turnstile_key); ?>"></div>
                    </div>
                <?php endif; ?>

                <div class="spcc-dsar__field">
                    <label class="spcc-dsar__choice">
                        <input type="checkbox" name="confirm" value="1" required />
                        <span><?php esc_html_e('I confirm these details are accurate and that I am authorised to make this request. I understand a record of this request will be kept to process it and meet legal obligations.', 'seoprocookieconsent'); ?></span>
                    </label>
                </div>

                <p class="spcc-dsar__retention"><?php echo esc_html(self::retention_summary()); ?></p>

                <div class="spcc-dsar__actions">
                    <button type="submit" class="spcc-btn"><?php esc_html_e('Send verification email', 'seoprocookieconsent'); ?></button>
                </div>

                <div class="spcc-dsar__status" role="status" aria-live="polite" hidden></div>
            </form>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Register the page-cache-safe write-only REST intake route.
     */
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
        $origin = (string) ($request->get_header('origin') ?? '');
        $home   = wp_parse_url(home_url('/'));
        $source = wp_parse_url($origin);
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

        // Silent honeypot rejection.
        if (!empty($data['website'])) {
            return $generic_ok;
        }

        // Reject instant bot posts (< 2.5s after form render).
        $elapsed = isset($data['elapsed_ms']) && is_numeric($data['elapsed_ms']) ? (int) $data['elapsed_ms'] : 0;
        if ($elapsed > 0 && $elapsed < self::MIN_FILL_MS) {
            return new WP_Error('spcc_dsar_too_fast', __('Please review the form details and submit again.', 'seoprocookieconsent'), array('status' => 429));
        }

        if (empty($data['confirm'])) {
            return new WP_Error('spcc_dsar_confirm', __('Please tick the confirmation box before submitting.', 'seoprocookieconsent'), array('status' => 400));
        }

        $on_behalf = 'other' === ($data['on_behalf_of'] ?? '') ? 'other' : 'self';
        $name      = sanitize_text_field((string) ($data['requester_name'] ?? ''));
        $email     = sanitize_email((string) ($data['requester_email'] ?? ''));
        $phone     = sanitize_text_field((string) ($data['requester_phone'] ?? ''));
        $sub_name  = 'other' === $on_behalf ? sanitize_text_field((string) ($data['subject_name'] ?? '')) : '';
        $sub_email = 'other' === $on_behalf ? sanitize_email((string) ($data['subject_email'] ?? '')) : '';
        $notes     = sanitize_textarea_field((string) ($data['notes'] ?? ''));
        $consent   = strtolower(trim((string) ($data['consent_id'] ?? '')));
        if ('' !== $consent && !preg_match('/^[a-f0-9]{32}$/D', $consent)) {
            $consent = '';
        }

        $allowed_types = array_keys(self::request_type_options());
        $types         = array_values(array_intersect($allowed_types, array_map('strval', (array) ($data['request_types'] ?? array()))));
        $allowed_rels  = array_keys(self::relationship_options());
        $rels          = array_values(array_intersect($allowed_rels, array_map('strval', (array) ($data['relationships'] ?? array()))));

        if ('' === $name || !is_email($email)) {
            return new WP_Error('spcc_dsar_identity', __('Please enter your full name and a valid email address.', 'seoprocookieconsent'), array('status' => 400));
        }
        if ('other' === $on_behalf && ('' === $sub_name || !is_email($sub_email))) {
            return new WP_Error('spcc_dsar_subject', __('Please enter the data subject\'s full name and valid email address.', 'seoprocookieconsent'), array('status' => 400));
        }
        if (empty($types)) {
            return new WP_Error('spcc_dsar_types', __('Please choose at least one request type.', 'seoprocookieconsent'), array('status' => 400));
        }

        // Optional Cloudflare Turnstile verification via Simple Cloudflare Turnstile.
        if ('' !== self::turnstile_site_key()) {
            $ts_token = sanitize_text_field((string) ($data['turnstile'] ?? ''));
            if ('' === $ts_token || !self::verify_turnstile($ts_token)) {
                return new WP_Error('spcc_dsar_turnstile', __('Please complete the security check and try again.', 'seoprocookieconsent'), array('status' => 400));
            }
        }

        // Rate limit per hashed IP and hashed email (never stores raw IPs).
        if (!self::within_rate_limit($email)) {
            return new WP_Error('spcc_dsar_rate_limit', __('Too many requests were submitted recently. Please wait an hour before trying again, or email us directly.', 'seoprocookieconsent'), array('status' => 429));
        }

        $created = SEOProCookieConsent_Data_Request_Store::create(array(
            'on_behalf_of'    => $on_behalf,
            'requester_name'  => substr($name, 0, 200),
            'requester_email' => substr($email, 0, 200),
            'requester_phone' => substr($phone, 0, 60),
            'subject_name'    => substr($sub_name, 0, 200),
            'subject_email'   => substr($sub_email, 0, 200),
            'consent_id'      => $consent,
            'request_types'   => $types,
            'relationships'   => $rels,
            'notes'           => substr($notes, 0, 5000),
        ));
        if (is_wp_error($created)) {
            return $created;
        }

        self::send_verification_email($created);

        /**
         * Fires after an unverified personal data request is stored and its
         * email verification link is sent.
         *
         * @since 1.1.0
         *
         * @param array<string,mixed> $created Stored request row (without raw token).
         */
        $public_row = $created;
        unset($public_row['token']);
        do_action('seoprocookieconsent_data_request_submitted', $public_row);

        return $generic_ok;
    }

    /**
     * Handle one-time email verification links (?spcc_dsar_verify=<token>).
     * GET renders a confirmation button so automated email link scanners cannot
     * consume the token; POST confirms the request and notifies administrators.
     */
    public static function handle_verification() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public signed one-time token URL.
        if (!isset($_GET[self::VERIFY_ARG])) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated strictly as 64 lowercase hex chars below.
        $token = is_string($_GET[self::VERIFY_ARG]) ? trim(wp_unslash($_GET[self::VERIFY_ARG])) : '';
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');

        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            wp_die(
                esc_html__('This verification link is invalid or has expired.', 'seoprocookieconsent'),
                esc_html__('Personal data request verification', 'seoprocookieconsent'),
                array('response' => 400)
            );
        }

        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
        if ('POST' === $method) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- signed one-time 256-bit token serves as capability proof.
            $posted = isset($_POST['spcc_dsar_token']) && is_string($_POST['spcc_dsar_token']) ? sanitize_text_field(wp_unslash($_POST['spcc_dsar_token'])) : '';
            if (!hash_equals($token, $posted)) {
                wp_die(
                    esc_html__('Invalid verification confirmation.', 'seoprocookieconsent'),
                    esc_html__('Personal data request verification', 'seoprocookieconsent'),
                    array('response' => 400)
                );
            }
            $verified = SEOProCookieConsent_Data_Request_Store::verify_token($token);
            if (is_wp_error($verified)) {
                wp_die(
                    esc_html($verified->get_error_message()),
                    esc_html__('Personal data request verification', 'seoprocookieconsent'),
                    array('response' => 400)
                );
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
                    __('Thank you. Your personal data request (%1$s) has been confirmed and sent to our team. We will reply without undue delay and within four weeks (by %2$s), or let you know if we need to verify your identity or extend the timeframe.', 'seoprocookieconsent'),
                    (string) $verified['reference'],
                    (string) $due
                )) . '</p>'
                . '<p><a href="' . esc_url(home_url('/')) . '">' . esc_html__('Return to website', 'seoprocookieconsent') . '</a></p>';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every dynamic value above is escaped.
            wp_die($html, esc_html__('Request confirmed', 'seoprocookieconsent'), array('response' => 200));
        }

        $row = SEOProCookieConsent_Data_Request_Store::find_by_token($token);
        if (!$row) {
            wp_die(
                esc_html__('This verification link is invalid, has already been used, or has expired.', 'seoprocookieconsent'),
                esc_html__('Personal data request verification', 'seoprocookieconsent'),
                array('response' => 404)
            );
        }

        $labels = self::request_type_options();
        $chosen = array();
        foreach ((array) $row['request_types'] as $type) {
            if (isset($labels[$type])) {
                $chosen[] = $labels[$type];
            }
        }
        $action_url = add_query_arg(self::VERIFY_ARG, $token, home_url('/'));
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
        $active = SEOProCookieConsent_Data_Request_Store::active_count();
        $url    = admin_url('tools.php?page=seoprocookieconsent-requests');
        echo '<div class="spcc-panel-note">';
        echo '<p>' . esc_html(sprintf(
            /* translators: %d: active personal data request count. */
            _n('Active requests needing attention: %d.', 'Active requests needing attention: %d.', $active, 'seoprocookieconsent'),
            $active
        )) . '</p>';
        echo '<p><a class="button button-primary" href="' . esc_url($url) . '">' . esc_html__('Open Personal Data Requests', 'seoprocookieconsent') . '</a>';
        if (SEOProCookieConsent_Data_Request_Store::ready()) {
            $export = wp_nonce_url(admin_url('admin-post.php?action=seoprocookieconsent_data_requests_export'), 'seoprocookieconsent_data_requests_export');
            echo ' <a class="button" href="' . esc_url($export) . '">' . esc_html__('Export requests (CSV)', 'seoprocookieconsent') . '</a>';
        }
        echo '</p></div>';
    }

    /**
     * Send one-time email verification link to the requester.
     *
     * @param array<string,mixed> $row Created row including plaintext token.
     */
    private static function send_verification_email(array $row) {
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $link = add_query_arg(self::VERIFY_ARG, (string) $row['token'], home_url('/'));
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Confirm your personal data request (%2$s)', 'seoprocookieconsent'), $site, (string) $row['reference']);
        $body    = sprintf(
            /* translators: 1: requester name, 2: site name, 3: request reference, 4: verification URL. */
            __("Hello %1\$s,\n\nWe received a personal data request (%3\$s) on %2\$s using this email address.\n\nTo confirm you made this request, open the link below and choose \"Confirm my request\":\n%4\$s\n\nThis link expires in 7 days. If you did not make this request, you can ignore this email and the unconfirmed submission will be deleted automatically.\n", 'seoprocookieconsent'),
            (string) $row['requester_name'],
            $site,
            (string) $row['reference'],
            $link
        );
        wp_mail((string) $row['requester_email'], $subject, $body);
    }

    /**
     * Notify the configured privacy/admin email once email ownership is verified.
     *
     * @param array<string,mixed> $row Verified row.
     */
    private static function send_admin_notification(array $row) {
        $to   = self::notification_email();
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $link = admin_url('tools.php?page=seoprocookieconsent-requests&request=' . (int) $row['id']);
        $due  = wp_date(get_option('date_format'), (int) $row['due_at']);
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Verified personal data request: %2$s', 'seoprocookieconsent'), $site, (string) $row['reference']);
        $lines   = array(
            sprintf(
                /* translators: %s: request reference. */
                __('Reference: %s', 'seoprocookieconsent'),
                (string) $row['reference']
            ),
            sprintf(
                /* translators: %s: due date. */
                __('Response due by: %s (4 weeks)', 'seoprocookieconsent'),
                (string) $due
            ),
            sprintf(
                /* translators: %s: "Self" or "Authorised representative". */
                __('On behalf of: %s', 'seoprocookieconsent'),
                'other' === $row['on_behalf_of'] ? __('Someone else (requires signed written authorisation)', 'seoprocookieconsent') : __('Myself', 'seoprocookieconsent')
            ),
            sprintf(
                /* translators: %s: comma-separated request types. */
                __('Requested actions: %s', 'seoprocookieconsent'),
                implode(', ', (array) $row['request_types'])
            ),
            sprintf(
                /* translators: 1: requester name, 2: requester email. */
                __('Requester: %1$s <%2$s>', 'seoprocookieconsent'),
                (string) $row['requester_name'],
                (string) $row['requester_email']
            ),
            '',
            __('Review, verify identity and handle this request in WordPress (no data has been exported or erased automatically):', 'seoprocookieconsent'),
            $link,
        );
        wp_mail($to, $subject, implode("\n", $lines));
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
     * Notification email address (falls back to admin_email).
     *
     * @return string
     */
    public static function notification_email() {
        $custom = sanitize_email((string) SEOProCookieConsent_Settings::get('data_request_email'));
        return is_email($custom) ? $custom : (string) get_option('admin_email');
    }

    /**
     * Turnstile site key when Simple Cloudflare Turnstile is active and opted in.
     *
     * @return string
     */
    private static function turnstile_site_key() {
        if (!(bool) SEOProCookieConsent_Settings::get('data_request_turnstile') || !function_exists('cfturnstile_check')) {
            return '';
        }
        $key    = trim((string) get_option('cfturnstile_key', ''));
        $secret = trim((string) get_option('cfturnstile_secret', ''));
        return '' !== $key && '' !== $secret ? $key : '';
    }

    /**
     * Delegate Turnstile verification to Simple Cloudflare Turnstile.
     *
     * @param string $token Turnstile response token.
     * @return bool
     */
    private static function verify_turnstile($token) {
        if (!function_exists('cfturnstile_check')) {
            return true;
        }
        $result = cfturnstile_check($token);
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
        $keys = array(
            'seoprocookieconsent_dsar_rl_e_' . substr(hash_hmac('sha256', strtolower($email), wp_salt('auth')), 0, 20),
        );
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

    /**
     * WP-CLI: wp seoprocookieconsent requests list|show|status|purge.
     *
     * @param array<int,string>    $args       Subcommand and positional arguments.
     * @param array<string,string> $assoc_args Flags.
     */
    public static function cli($args, $assoc_args) {
        $sub = isset($args[0]) ? (string) $args[0] : 'list';
        if ('list' === $sub) {
            $status = isset($assoc_args['status']) ? sanitize_key((string) $assoc_args['status']) : 'all';
            $page   = SEOProCookieConsent_Data_Request_Store::list_page($status, 1, 50);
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
            return;
        }
        if ('show' === $sub) {
            $id  = isset($args[1]) ? absint($args[1]) : 0;
            $row = SEOProCookieConsent_Data_Request_Store::get($id);
            if (!$row) {
                WP_CLI::error('Request not found.');
                return;
            }
            WP_CLI::log((string) wp_json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            return;
        }
        if ('status' === $sub) {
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
            return;
        }
        if ('purge' === $sub) {
            $res = SEOProCookieConsent_Data_Request_Store::cleanup();
            WP_CLI::success(sprintf('Cleanup complete: %d expired unverified, %d scrubbed, %d old logs deleted.', $res['expired'], $res['scrubbed'], $res['deleted_logs']));
            return;
        }
        WP_CLI::error('Usage: wp seoprocookieconsent requests <list|show|status|purge>');
    }
}
