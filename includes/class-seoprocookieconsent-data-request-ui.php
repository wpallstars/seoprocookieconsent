<?php
/**
 * Front-end form markup, email verification pages, notifications and WP-CLI
 * commands for Personal Data Requests (DSAR).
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

final class SEOProCookieConsent_Data_Request_UI {

    /**
     * Available data-subject rights request types.
     *
     * @return array<string,string>
     */
    public static function request_type_options() {
        return array(
            'access'      => __('Provide a copy of personal data (Subject Access Request)', 'seoprocookieconsent'),
            'rectify'     => __('Correct inaccurate personal data', 'seoprocookieconsent'),
            'erasure'     => __('Delete personal data (right to erasure)', 'seoprocookieconsent'),
            'restriction' => __('Restrict or object to how personal data is used', 'seoprocookieconsent'),
            'portability' => __('Transfer a copy of personal data to another organisation', 'seoprocookieconsent'),
            'withdraw'    => __('Withdraw consent', 'seoprocookieconsent'),
        );
    }

    /**
     * Optional relationship categories to help locate records.
     *
     * @return array<string,string>
     */
    public static function relationship_options() {
        return array(
            'website_user' => __('Website visitor or account holder', 'seoprocookieconsent'),
            'customer'     => __('Customer or client', 'seoprocookieconsent'),
            'subscriber'   => __('Newsletter or mailing list subscriber', 'seoprocookieconsent'),
            'supplier'     => __('Supplier or partner contact', 'seoprocookieconsent'),
            'contractor'   => __('Contractor', 'seoprocookieconsent'),
            'employee'     => __('Employee or applicant', 'seoprocookieconsent'),
            'other'        => __('Other', 'seoprocookieconsent'),
        );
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
     * URL of the request form (configured page URL, or same-page anchor).
     *
     * @return string
     */
    public static function form_url() {
        $url = trim((string) SEOProCookieConsent_Settings::get('data_request_page_url'));
        return '' !== $url ? $url : SEOProCookieConsent_Data_Request::ANCHOR;
    }

    /**
     * Turnstile site key when Simple Cloudflare Turnstile is active and opted in.
     *
     * @return string
     */
    public static function turnstile_site_key() {
        if (!(bool) SEOProCookieConsent_Settings::get('data_request_turnstile') || !function_exists('cfturnstile_check')) {
            return '';
        }
        $key    = trim((string) get_option('cfturnstile_key', ''));
        $secret = trim((string) get_option('cfturnstile_secret', ''));
        return '' !== $key && '' !== $secret ? $key : '';
    }

    /**
     * Render the page-cache-safe front-end request form.
     *
     * @param array|string $atts Block or shortcode attributes.
     * @return string
     */
    public static function render($atts = array()) {
        if (!SEOProCookieConsent_Data_Request::enabled()) {
            return '';
        }
        self::enqueue_assets();
        $atts    = shortcode_atts(array('heading' => '', 'intro' => true), is_array($atts) ? $atts : array(), SEOProCookieConsent_Data_Request::SHORTCODE);
        $heading = '' !== trim((string) $atts['heading']) ? trim((string) $atts['heading']) : __('Personal data request', 'seoprocookieconsent');
        $intro   = SEOProCookieConsent_Setup::flag($atts['intro']);

        ob_start();
        echo '<section class="spcc spcc-dsar" id="data-request" aria-labelledby="spcc-dsar-heading">';
        echo '<h2 id="spcc-dsar-heading" class="spcc-dsar__title">' . esc_html($heading) . '</h2>';
        self::render_intro($intro);
        echo '<form class="spcc-dsar__form" method="post" action="' . esc_attr(SEOProCookieConsent_Data_Request::ANCHOR) . '" novalidate>';
        self::render_subject_section();
        self::render_choice_sections();
        self::render_contact_section();
        self::render_footer_section();
        echo '</form></section>';
        return (string) ob_get_clean();
    }

    /**
     * Handle ?spcc_dsar_verify=<token> GET confirmation page and POST confirmation.
     */
    public static function handle_verification() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- one-time 256-bit verification token in email link.
        if (empty($_GET[SEOProCookieConsent_Data_Request::VERIFY_ARG])) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated strictly as 64 lowercase hex chars below.
        $token = is_string($_GET[SEOProCookieConsent_Data_Request::VERIFY_ARG]) ? trim(wp_unslash($_GET[SEOProCookieConsent_Data_Request::VERIFY_ARG])) : '';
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
            self::confirm_verification_post($token);
            return;
        }
        self::render_verification_page($token);
    }

    /**
     * Send one-time email verification link to the requester.
     *
     * @param array<string,mixed> $row Created row including plaintext token.
     */
    public static function send_verification_email(array $row) {
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $link = add_query_arg(SEOProCookieConsent_Data_Request::VERIFY_ARG, (string) $row['token'], home_url('/'));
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
     * WP-CLI: wp seoprocookieconsent requests list|show|status|purge.
     *
     * @param array<int,string>    $args       Subcommand and positional arguments.
     * @param array<string,string> $assoc_args Flags.
     */
    public static function cli($args, $assoc_args) {
        $sub = isset($args[0]) ? (string) $args[0] : 'list';
        if ('list' === $sub) {
            self::cli_list($assoc_args);
        } elseif ('show' === $sub) {
            self::cli_show(isset($args[1]) ? absint($args[1]) : 0);
        } elseif ('status' === $sub) {
            self::cli_status($args, $assoc_args);
        } elseif ('purge' === $sub) {
            $res = SEOProCookieConsent_Data_Request_Store::cleanup();
            WP_CLI::success(sprintf('Cleanup complete: %d expired unverified, %d scrubbed, %d old logs deleted.', $res['expired'], $res['scrubbed'], $res['deleted_logs']));
        } else {
            WP_CLI::error('Usage: wp seoprocookieconsent requests <list|show|status|purge>');
        }
    }

    /** Enqueue front-end CSS, JS, inline config and optional Turnstile script. */
    private static function enqueue_assets() {
        $stylesheet = 'assets/css/spcc.css';
        wp_enqueue_style('seoprocookieconsent', SEOProCookieConsent::asset_url($stylesheet), array(), SEOProCookieConsent_Setup::asset_version($stylesheet));
        wp_style_add_data('seoprocookieconsent', 'path', SEOPROCOOKIECONSENT_DIR . SEOProCookieConsent_Setup::asset_path($stylesheet));

        $script = 'assets/js/data-request.js';
        wp_enqueue_script(SEOProCookieConsent_Data_Request::SCRIPT_HANDLE, SEOProCookieConsent::asset_url($script), array(), SEOProCookieConsent_Setup::asset_version($script), true);
        wp_add_inline_script(
            SEOProCookieConsent_Data_Request::SCRIPT_HANDLE,
            'window.spccDataRequest=' . wp_json_encode(array(
                'endpoint' => esc_url_raw(rest_url(SEOProCookieConsent_Data_Request::REST_NAMESPACE . SEOProCookieConsent_Data_Request::REST_ROUTE)),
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
        if ('' !== self::turnstile_site_key() && function_exists('cfturnstile_script_enqueue')) {
            cfturnstile_script_enqueue();
        }
    }

    /**
     * Render intro paragraph and cache-safe noscript notice.
     *
     * @param bool $intro Whether to display introductory guidance.
     */
    private static function render_intro($intro) {
        if ($intro) {
            echo '<p class="spcc-dsar__intro">' . esc_html__('Use this form to ask for a copy of your personal data, have it corrected, restrict or object to how it is used, or request deletion. We will first email you a one-time link to confirm your email address, and may ask for proportionate proof of identity (or signed written permission for someone else) before releasing or deleting personal data. We reply without undue delay and within four weeks.', 'seoprocookieconsent') . '</p>';
        }
        $explicit_email = sanitize_email((string) SEOProCookieConsent_Settings::get('data_request_email'));
        $noscript       = '' !== $explicit_email
            /* translators: %s: contact email address. */
            ? sprintf(__('JavaScript is needed to send this form online. You can email your request directly to %s.', 'seoprocookieconsent'), $explicit_email)
            : __('JavaScript is needed to send this form online. Please contact us using the details in our privacy policy.', 'seoprocookieconsent');
        echo '<noscript><p class="spcc-dsar__noscript">' . esc_html($noscript) . '</p></noscript>';
    }

    /** Render honeypot, self/third-party radios and conditional data-subject fields. */
    private static function render_subject_section() {
        ?>
        <div class="spcc-dsar__hp" aria-hidden="true">
            <label for="spcc-dsar-website"><?php esc_html_e('Leave this field empty', 'seoprocookieconsent'); ?></label>
            <input type="text" id="spcc-dsar-website" name="website" value="" tabindex="-1" autocomplete="off" />
        </div>
        <fieldset class="spcc-dsar__fieldset">
            <legend class="spcc-dsar__legend"><?php esc_html_e('Who is this request for?', 'seoprocookieconsent'); ?></legend>
            <div class="spcc-dsar__choices spcc-dsar__choices--inline">
                <label class="spcc-dsar__choice"><input type="radio" name="on_behalf_of" value="self" checked /><span><?php esc_html_e('Myself', 'seoprocookieconsent'); ?></span></label>
                <label class="spcc-dsar__choice"><input type="radio" name="on_behalf_of" value="other" /><span><?php esc_html_e('Someone else (authorised representative)', 'seoprocookieconsent'); ?></span></label>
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
        <?php
    }

    /** Render request types and relationship checkboxes. */
    private static function render_choice_sections() {
        ?>
        <fieldset class="spcc-dsar__fieldset">
            <legend class="spcc-dsar__legend"><?php esc_html_e('What would you like us to do?', 'seoprocookieconsent'); ?> <span class="spcc-dsar__req" aria-hidden="true">*</span></legend>
            <div class="spcc-dsar__choices">
                <?php foreach (self::request_type_options() as $value => $label) : ?>
                    <label class="spcc-dsar__choice"><input type="checkbox" name="request_types[]" value="<?php echo esc_attr($value); ?>" /><span><?php echo esc_html($label); ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <fieldset class="spcc-dsar__fieldset">
            <legend class="spcc-dsar__legend"><?php esc_html_e('Your relationship with us (optional)', 'seoprocookieconsent'); ?></legend>
            <p class="spcc-dsar__help"><?php esc_html_e('Helps us locate records across our systems.', 'seoprocookieconsent'); ?></p>
            <div class="spcc-dsar__choices spcc-dsar__choices--cols">
                <?php foreach (self::relationship_options() as $value => $label) : ?>
                    <label class="spcc-dsar__choice"><input type="checkbox" name="relationships[]" value="<?php echo esc_attr($value); ?>" /><span><?php echo esc_html($label); ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <?php
    }

    /** Render requester contact fields, optional browser consent ID and notes. */
    private static function render_contact_section() {
        ?>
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
        <?php
    }

    /** Render Turnstile widget, declaration, retention summary, submit button and live status. */
    private static function render_footer_section() {
        $turnstile_key = self::turnstile_site_key();
        if ('' !== $turnstile_key) {
            echo '<div class="spcc-dsar__turnstile"><div class="cf-turnstile" data-sitekey="' . esc_attr($turnstile_key) . '"></div></div>';
        }
        ?>
        <div class="spcc-dsar__field">
            <label class="spcc-dsar__choice">
                <input type="checkbox" name="confirm" value="1" required />
                <span><?php esc_html_e('I confirm these details are accurate and that I am authorised to make this request. I understand a record of this request will be kept to process it and meet legal obligations.', 'seoprocookieconsent'); ?></span>
            </label>
        </div>
        <p class="spcc-dsar__retention"><?php echo esc_html(SEOProCookieConsent_Data_Request::retention_summary()); ?></p>
        <div class="spcc-dsar__actions">
            <button type="submit" class="spcc-btn"><?php esc_html_e('Send verification email', 'seoprocookieconsent'); ?></button>
        </div>
        <output class="spcc-dsar__status" aria-live="polite" hidden></output>
        <?php
    }

    /**
     * Handle POST submission from the verification confirmation page.
     *
     * @param string $token Verified 64-hex query token.
     */
    private static function confirm_verification_post($token) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- signed one-time 256-bit token serves as capability proof.
        $posted = isset($_POST['spcc_dsar_token']) && is_string($_POST['spcc_dsar_token']) ? sanitize_text_field(wp_unslash($_POST['spcc_dsar_token'])) : '';
        if (!hash_equals($token, $posted)) {
            wp_die(esc_html__('Invalid verification confirmation.', 'seoprocookieconsent'), esc_html__('Personal data request verification', 'seoprocookieconsent'), array('response' => 400));
        }
        $verified = SEOProCookieConsent_Data_Request_Store::verify_token($token);
        if (is_wp_error($verified)) {
            wp_die(esc_html($verified->get_error_message()), esc_html__('Personal data request verification', 'seoprocookieconsent'), array('response' => 400));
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

    /**
     * Render the scanner-safe GET confirmation page requiring a POST click.
     *
     * @param string $token 64-hex verification token.
     */
    private static function render_verification_page($token) {
        $row = SEOProCookieConsent_Data_Request_Store::find_by_token($token);
        if (!$row) {
            wp_die(esc_html__('This verification link is invalid, has already been used, or has expired.', 'seoprocookieconsent'), esc_html__('Personal data request verification', 'seoprocookieconsent'), array('response' => 404));
        }
        $labels     = self::request_type_options();
        $chosen     = array_values(array_intersect_key($labels, array_flip((array) $row['request_types'])));
        $action_url = add_query_arg(SEOProCookieConsent_Data_Request::VERIFY_ARG, $token, home_url('/'));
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
     * Notify the configured privacy/admin email once email ownership is verified.
     *
     * @param array<string,mixed> $row Verified row.
     */
    private static function send_admin_notification(array $row) {
        $site  = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $link  = admin_url('tools.php?page=seoprocookieconsent-requests&request=' . (int) $row['id']);
        $due   = wp_date(get_option('date_format'), (int) $row['due_at']);
        $lines = array(
            /* translators: %s: request reference. */
            sprintf(__('Reference: %s', 'seoprocookieconsent'), (string) $row['reference']),
            /* translators: %s: due date. */
            sprintf(__('Response due by: %s (4 weeks)', 'seoprocookieconsent'), (string) $due),
            sprintf(
                /* translators: %s: "Myself" or "Someone else". */
                __('On behalf of: %s', 'seoprocookieconsent'),
                'other' === $row['on_behalf_of'] ? __('Someone else (requires signed written authorisation)', 'seoprocookieconsent') : __('Myself', 'seoprocookieconsent')
            ),
            /* translators: %s: comma-separated request types. */
            sprintf(__('Requested actions: %s', 'seoprocookieconsent'), implode(', ', (array) $row['request_types'])),
            /* translators: 1: requester name, 2: requester email. */
            sprintf(__('Requester: %1$s <%2$s>', 'seoprocookieconsent'), (string) $row['requester_name'], (string) $row['requester_email']),
            '',
            __('Review, verify identity and handle this request in WordPress (no data has been exported or erased automatically):', 'seoprocookieconsent'),
            $link,
        );
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Verified personal data request: %2$s', 'seoprocookieconsent'), $site, (string) $row['reference']);
        wp_mail(self::notification_email(), $subject, implode("\n", $lines));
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
     * WP-CLI list subcommand.
     *
     * @param array<string,string> $assoc_args CLI flags.
     */
    private static function cli_list(array $assoc_args) {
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
    }

    /**
     * WP-CLI show subcommand.
     *
     * @param int $id Request ID.
     */
    private static function cli_show($id) {
        $row = SEOProCookieConsent_Data_Request_Store::get($id);
        if (!$row) {
            WP_CLI::error('Request not found.');
            return;
        }
        WP_CLI::log((string) wp_json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * WP-CLI status subcommand.
     *
     * @param array<int,string>    $args       Positional args.
     * @param array<string,string> $assoc_args Named flags.
     */
    private static function cli_status(array $args, array $assoc_args) {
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
    }
}
