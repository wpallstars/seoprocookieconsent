<?php
/**
 * Multi-source Cloudflare Turnstile integration for Personal Data Requests
 * (DSAR). Automatically detects keys from Simple Cloudflare Turnstile,
 * Fluent Forms, FluentAuth, or a custom filter, stays page-cache-safe, and
 * verifies tokens server-side with Cloudflare's siteverify API.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 * SPDX-FileCopyrightText: 2026 Marcus Quinn
 * Additional terms (GPL-3.0 section 7(b)): ATTRIBUTION.txt
 * Provenance: wpas-647035161c3dc0ef. Copies, even of part, keep these lines.
 *
 * @package SEOProCookieConsent
 * @since 1.2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

final class SEOProCookieConsent_Data_Request_Turnstile {

    const SCRIPT_HANDLE = 'seoprocookieconsent-turnstile';

    const WIDGET_SUFFIX = '-spcc-dsar';

    // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Cloudflare Turnstile server-side token verification API endpoint.
    const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /**
     * Resolve active Turnstile site key, secret and source plugin.
     *
     * @return array{site_key:string,secret:string,source:string}
     */
    public static function config() {
        $empty = array('site_key' => '', 'secret' => '', 'source' => '');
        if (!(bool) SEOProCookieConsent_Settings::get('data_request_turnstile')) {
            return $empty;
        }
        $detected = self::detect_from_plugins();
        /**
         * Filter the Turnstile keys used by the Personal Data Request form.
         *
         * @since 1.2.0
         *
         * @param array{site_key:string,secret:string,source:string} $detected Auto-detected keys.
         */
        $filtered = apply_filters('seoprocookieconsent_data_request_turnstile_keys', $detected);
        if (!is_array($filtered)) {
            return $empty;
        }
        $site_key = trim((string) ($filtered['site_key'] ?? ''));
        $secret   = trim((string) ($filtered['secret'] ?? ''));
        if ('' === $site_key || '' === $secret) {
            return $empty;
        }
        $source = sanitize_key((string) ($filtered['source'] ?? ''));
        return array(
            'site_key' => $site_key,
            'secret'   => $secret,
            'source'   => '' !== $source ? $source : 'filter',
        );
    }

    /**
     * Human-readable label for the resolved Turnstile key source.
     *
     * @param string $source Source slug.
     * @return string
     */
    public static function source_label($source) {
        $labels = array(
            'sct'        => __('Simple Cloudflare Turnstile', 'seoprocookieconsent'),
            'fluentform' => __('Fluent Forms', 'seoprocookieconsent'),
            'fluentauth' => __('FluentAuth', 'seoprocookieconsent'),
            'filter'     => __('Custom configuration', 'seoprocookieconsent'),
        );
        return $labels[$source] ?? '';
    }

    /**
     * Enqueue Cloudflare Turnstile script matching the active source.
     *
     * @param array{site_key:string,secret:string,source:string} $config Resolved config.
     */
    public static function enqueue(array $config) {
        if ('' === $config['site_key']) {
            return;
        }
        if ('sct' === $config['source'] && function_exists('cfturnstile_script_enqueue')) {
            cfturnstile_script_enqueue();
            return;
        }
        if (!wp_script_is('cfturnstile', 'enqueued') && !wp_script_is(self::SCRIPT_HANDLE, 'enqueued')) {
            // phpcs:disable WordPress.WP.EnqueuedResourceParameters.MissingVersion,PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent -- Cloudflare Turnstile requires loading api.js directly from Cloudflare without a version query.
            wp_enqueue_script(
                self::SCRIPT_HANDLE,
                'https://challenges.cloudflare.com/turnstile/v0/api.js',
                array(),
                null,
                array('in_footer' => true, 'strategy' => 'defer')
            );
            // phpcs:enable WordPress.WP.EnqueuedResourceParameters.MissingVersion,PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent
        }
    }

    /**
     * Render the page-cache-safe Turnstile widget container.
     *
     * @param array{site_key:string,secret:string,source:string} $config Resolved config.
     */
    public static function render_widget(array $config) {
        if ('' === $config['site_key']) {
            return;
        }
        printf(
            '<div class="spcc-dsar__turnstile"><div id="cf-turnstile%1$s" class="cf-turnstile" data-sitekey="%2$s" data-theme="auto" data-action="spcc_data_request"></div></div>',
            esc_attr(self::WIDGET_SUFFIX),
            esc_attr($config['site_key'])
        );
    }

    /**
     * Verify a submitted Turnstile response token server-side (fail-closed).
     *
     * @param string $token Raw token from request payload.
     * @return bool
     */
    public static function verify($token) {
        $config = self::config();
        if ('' === $config['site_key'] || '' === $config['secret']) {
            return true;
        }
        $clean = sanitize_text_field((string) $token);
        if ('' === $clean) {
            return false;
        }
        /**
         * Short-circuit server-side Turnstile verification for testing or custom handling.
         *
         * @since 1.2.0
         *
         * @param bool|null                                          $pre    Return bool to bypass remote siteverify.
         * @param string                                             $clean  Sanitized token.
         * @param array{site_key:string,secret:string,source:string} $config Active Turnstile config.
         */
        $pre = apply_filters('seoprocookieconsent_data_request_turnstile_verify', null, $clean, $config);
        if (is_bool($pre)) {
            return $pre;
        }
        $response = wp_remote_post(
            self::VERIFY_URL,
            array(
                'timeout' => 3,
                'body'    => array(
                    'secret'   => $config['secret'],
                    'response' => $clean,
                ),
            )
        );
        if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
            return false;
        }
        $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
        return is_array($decoded) && !empty($decoded['success']);
    }

    /**
     * Check supported plugins in priority order for existing Turnstile keys.
     *
     * @return array{site_key:string,secret:string,source:string}
     */
    private static function detect_from_plugins() {
        $sct_key    = trim((string) get_option('cfturnstile_key', ''));
        $sct_secret = trim((string) get_option('cfturnstile_secret', ''));
        if ('' !== $sct_key && '' !== $sct_secret) {
            return array('site_key' => $sct_key, 'secret' => $sct_secret, 'source' => 'sct');
        }
        $ff = get_option('_fluentform_turnstile_details', array());
        if (is_array($ff)) {
            $ff_key    = trim((string) ($ff['siteKey'] ?? ''));
            $ff_secret = trim((string) ($ff['secretKey'] ?? ''));
            if ('' !== $ff_key && '' !== $ff_secret) {
                return array('site_key' => $ff_key, 'secret' => $ff_secret, 'source' => 'fluentform');
            }
        }
        $fa = get_option('fluent_auth_turnstile_settings', array());
        if (is_array($fa)) {
            $fa_key    = trim((string) ($fa['site_key'] ?? ''));
            $fa_secret = trim((string) ($fa['secret_key'] ?? ''));
            if ('' !== $fa_key && '' !== $fa_secret) {
                return array('site_key' => $fa_key, 'secret' => $fa_secret, 'source' => 'fluentauth');
            }
        }
        return array('site_key' => '', 'secret' => '', 'source' => '');
    }
}
