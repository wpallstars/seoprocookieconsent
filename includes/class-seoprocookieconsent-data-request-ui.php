<?php
/**
 * Front-end form markup and option lookups for Personal Data Requests (DSAR).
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
     * Public Contact page URL (from Privacy/Terms contact URL, or published /contact/ page).
     *
     * @return string
     */
    public static function contact_page_url() {
        foreach (array('privacy_contact', 'terms_contact') as $key) {
            $text = (string) SEOProCookieConsent_Settings::get($key);
            if (preg_match('#https?://[^\s<>"]+#i', $text, $match)) {
                $url = esc_url_raw(rtrim($match[0], '.,;:)'));
                if ('' !== $url) {
                    return $url;
                }
            }
        }
        foreach (array('contact', 'contact-us') as $slug) {
            $page = get_page_by_path($slug);
            if ($page instanceof WP_Post && 'publish' === $page->post_status) {
                return (string) get_permalink($page);
            }
        }
        return '';
    }

    /**
     * Turnstile site key when Cloudflare Turnstile is configured and opted in.
     *
     * @return string
     */
    public static function turnstile_site_key() {
        $config = SEOProCookieConsent_Data_Request_Turnstile::config();
        return $config['site_key'];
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

    /** Enqueue front-end CSS, JS, inline config and optional Turnstile script. */
    private static function enqueue_assets() {
        $stylesheet = 'assets/css/spcc.css';
        wp_enqueue_style('seoprocookieconsent', SEOProCookieConsent::asset_url($stylesheet), array(), SEOProCookieConsent_Setup::asset_version($stylesheet));
        wp_style_add_data('seoprocookieconsent', 'path', SEOPROCOOKIECONSENT_DIR . SEOProCookieConsent_Setup::asset_path($stylesheet));

        $script = 'assets/js/data-request.js';
        wp_enqueue_script(SEOProCookieConsent_Data_Request::SCRIPT_HANDLE, SEOProCookieConsent::asset_url($script), array(), SEOProCookieConsent_Setup::asset_version($script), true);
        $turnstile = SEOProCookieConsent_Data_Request_Turnstile::config();
        wp_add_inline_script(
            SEOProCookieConsent_Data_Request::SCRIPT_HANDLE,
            'window.spccDataRequest=' . wp_json_encode(array(
                'endpoint'        => esc_url_raw(rest_url(SEOProCookieConsent_Data_Request::REST_NAMESPACE . SEOProCookieConsent_Data_Request::REST_ROUTE)),
                'cookie'          => SEOProCookieConsent_Consent::COOKIE,
                'records'         => SEOProCookieConsent_Consent::enabled() && (bool) SEOProCookieConsent_Settings::get('consent_records'),
                'turnstileSuffix' => '' !== $turnstile['site_key'] ? SEOProCookieConsent_Data_Request_Turnstile::WIDGET_SUFFIX : '',
                'i18n'            => array(
                    'sending'      => __('Sending request…', 'seoprocookieconsent'),
                    'needType'     => __('Please select at least one request type.', 'seoprocookieconsent'),
                    'needOtherRel' => __('Please specify your relationship when selecting "Other".', 'seoprocookieconsent'),
                    'needConfirm'  => __('Please tick the confirmation box before submitting.', 'seoprocookieconsent'),
                    'failed'       => __('Could not submit your request. Please check your details and try again.', 'seoprocookieconsent'),
                ),
            )) . ';',
            'before'
        );
        SEOProCookieConsent_Data_Request_Turnstile::enqueue($turnstile);
    }

    /**
     * Render intro paragraph and cache-safe noscript notice.
     *
     * @param bool $intro Whether to display introductory guidance.
     */
    private static function render_intro($intro) {
        if ($intro) {
            echo '<p class="spcc-dsar__intro">' . esc_html__('Use this form to ask for a copy of your personal data, have it corrected, restrict or object to how it is used, or request deletion. Confirming your email only verifies access to that inbox: we never release, change or delete personal data until we have verified your identity — and signed written authorisation if you are acting for someone else (including a spouse or relative). We reply without undue delay and within four weeks.', 'seoprocookieconsent') . '</p>';
        }
        $contact_url    = self::contact_page_url();
        $explicit_email = sanitize_email((string) SEOProCookieConsent_Settings::get('data_request_email'));
        if ('' !== $contact_url) {
            $link = '<a href="' . esc_url($contact_url) . '">' . esc_html__('our Contact page', 'seoprocookieconsent') . '</a>';
            echo '<noscript><p class="spcc-dsar__noscript">' . sprintf(
                /* translators: %s: HTML link to the site Contact page. */
                esc_html__('JavaScript is needed to send this form online. You can reach us through %s.', 'seoprocookieconsent'),
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped HTML anchor built above.
                $link
            ) . '</p></noscript>';
        } elseif ('' !== $explicit_email) {
            echo '<noscript><p class="spcc-dsar__noscript">' . esc_html(sprintf(
                /* translators: %s: contact email address. */
                __('JavaScript is needed to send this form online. You can email your request directly to %s.', 'seoprocookieconsent'),
                $explicit_email
            )) . '</p></noscript>';
        } else {
            echo '<noscript><p class="spcc-dsar__noscript">' . esc_html__('JavaScript is needed to send this form online. Please contact us using the details in our privacy policy.', 'seoprocookieconsent') . '</p></noscript>';
        }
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
            <div class="spcc-dsar__field spcc-dsar__relationship-other" hidden>
                <label for="spcc-dsar-relationship-other"><?php esc_html_e('Please specify your relationship', 'seoprocookieconsent'); ?> <span class="spcc-dsar__req" aria-hidden="true">*</span></label>
                <input type="text" id="spcc-dsar-relationship-other" name="relationship_other" maxlength="200" autocomplete="off" />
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
        SEOProCookieConsent_Data_Request_Turnstile::render_widget(SEOProCookieConsent_Data_Request_Turnstile::config());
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
}
