<?php
/**
 * Validation, Turnstile delegation and HMAC rate limiting for Personal Data
 * Request REST intake.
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

final class SEOProCookieConsent_Data_Request_Intake {

    /**
     * Validate bot-timing, declaration, fields, Turnstile and rate limits.
     *
     * @param array<string,mixed> $data Decoded JSON payload.
     * @return array<string,mixed>|WP_Error
     */
    public static function validate(array $data) {
        $elapsed = isset($data['elapsed_ms']) && is_numeric($data['elapsed_ms']) ? (int) $data['elapsed_ms'] : 0;
        if ($elapsed > 0 && $elapsed < SEOProCookieConsent_Data_Request::MIN_FILL_MS) {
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
        if (!SEOProCookieConsent_Data_Request_Turnstile::verify((string) ($data['turnstile'] ?? ''))) {
            return new WP_Error('spcc_dsar_turnstile', __('Please complete the security check and try again.', 'seoprocookieconsent'), array('status' => 400));
        }
        if (!self::within_rate_limit((string) $fields['requester_email'])) {
            return new WP_Error('spcc_dsar_rate_limit', __('Too many requests were submitted recently. Please wait an hour before trying again, or reach us through our Contact page.', 'seoprocookieconsent'), array('status' => 429));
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
        $rel_other = in_array('other', $rels, true) ? substr(sanitize_text_field((string) ($data['relationship_other'] ?? '')), 0, 200) : '';

        return array(
            'on_behalf_of'       => $on_behalf,
            'requester_name'     => substr(sanitize_text_field((string) ($data['requester_name'] ?? '')), 0, 200),
            'requester_email'    => substr(sanitize_email((string) ($data['requester_email'] ?? '')), 0, 200),
            'requester_phone'    => substr(sanitize_text_field((string) ($data['requester_phone'] ?? '')), 0, 60),
            'subject_name'       => 'other' === $on_behalf ? substr(sanitize_text_field((string) ($data['subject_name'] ?? '')), 0, 200) : '',
            'subject_email'      => 'other' === $on_behalf ? substr(sanitize_email((string) ($data['subject_email'] ?? '')), 0, 200) : '',
            'consent_id'         => preg_match('/^[a-f0-9]{32}$/D', $consent) ? $consent : '',
            'request_types'      => $types,
            'relationships'      => $rels,
            'relationship_other' => $rel_other,
            'notes'              => substr(sanitize_textarea_field((string) ($data['notes'] ?? '')), 0, 5000),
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
        if (in_array('other', (array) $fields['relationships'], true) && '' === trim((string) ($fields['relationship_other'] ?? ''))) {
            return new WP_Error('spcc_dsar_relationship_other', __('Please specify your relationship when selecting "Other".', 'seoprocookieconsent'), array('status' => 400));
        }
        return true;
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
            if ((int) get_transient($key) >= SEOProCookieConsent_Data_Request::RATE_LIMIT) {
                return false;
            }
        }
        foreach ($keys as $key) {
            set_transient($key, (int) get_transient($key) + 1, HOUR_IN_SECONDS);
        }
        return true;
    }
}
