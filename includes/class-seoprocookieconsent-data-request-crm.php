<?php
/**
 * Optional FluentCRM verification safeguards and read-only contact matching for
 * Personal Data Requests (DSAR). Flags existing contacts with a compliance hold
 * tag and internal note; never creates marketing subscribers.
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

final class SEOProCookieConsent_Data_Request_CRM {

    const TAG_SLUG = 'dsar-verification-required';

    /** Register verification and workflow-update hooks. */
    public static function boot() {
        add_action('seoprocookieconsent_data_request_verified', array(__CLASS__, 'on_verified'), 20);
        add_action('seoprocookieconsent_data_request_updated', array(__CLASS__, 'on_updated'), 20, 2);
    }

    /**
     * Read-only FluentCRM subscriber match (ID, status and DSAR hold tag).
     *
     * @param string $email Target email.
     * @return array{id:int,status:string,hold:bool}|string|null
     */
    public static function match_contact($email) {
        if (!class_exists('FluentCrm\App\Models\Subscriber')) {
            return null;
        }
        try {
            $contact = \FluentCrm\App\Models\Subscriber::where('email', $email)->first();
            if (!$contact) {
                return 'none';
            }
            return array(
                'id'     => (int) $contact->id,
                'status' => (string) ($contact->status ?? 'found'),
                'hold'   => self::contact_has_hold($contact),
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Flag an existing FluentCRM contact with a compliance hold tag and note.
     *
     * @param array<string,mixed> $row Verified row.
     */
    public static function on_verified(array $row) {
        $contact = self::find_contact($row);
        if (!$contact || !class_exists('FluentCrm\App\Models\Tag')) {
            return;
        }
        try {
            $tag = \FluentCrm\App\Models\Tag::firstOrCreate(
                array('slug' => self::TAG_SLUG),
                array(
                    'title'       => __('DSAR — Verify Identity Before Disclosure', 'seoprocookieconsent'),
                    'description' => __('Compliance hold: do not disclose, alter or delete personal data until identity and authority are verified.', 'seoprocookieconsent'),
                )
            );
            if ($tag && !empty($tag->id)) {
                $contact->attachTags(array((int) $tag->id));
            }
            self::add_note(
                (int) $contact->id,
                sprintf(/* translators: %s: request reference. */ __('DSAR Hold: %s', 'seoprocookieconsent'), (string) $row['reference']),
                sprintf(
                    /* translators: 1: request reference, 2: admin URL. */
                    __('Personal data request %1$s confirmed email ownership only. Identity is NOT yet verified. Do not disclose, alter or delete this contact\'s personal data until identity (and signed written authority for third-party requests) is verified under Tools → Personal Data Requests: %2$s', 'seoprocookieconsent'),
                    (string) $row['reference'],
                    admin_url('tools.php?page=seoprocookieconsent-requests&request=' . (int) $row['id'])
                )
            );
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * Remove the FluentCRM hold tag on closure and record an internal compliance note.
     *
     * @param array<string,mixed> $updated  Updated row.
     * @param array<string,mixed> $previous Row before update.
     */
    public static function on_updated(array $updated, array $previous) {
        $contact = self::find_contact($updated);
        if (!$contact) {
            return;
        }
        $status_changed = (string) ($updated['status'] ?? '') !== (string) ($previous['status'] ?? '');
        $id_changed     = (string) ($updated['identity_status'] ?? '') !== (string) ($previous['identity_status'] ?? '');
        if ($status_changed && in_array((string) $updated['status'], array('completed', 'declined'), true)) {
            self::clear_hold($contact, $updated);
        } elseif ($id_changed && 'proof_verified' === (string) $updated['identity_status']) {
            self::add_note(
                (int) $contact->id,
                sprintf(/* translators: %s: request reference. */ __('DSAR Verified: %s', 'seoprocookieconsent'), (string) $updated['reference']),
                sprintf(/* translators: %s: request reference. */ __('Identity and authority verified for personal data request %s.', 'seoprocookieconsent'), (string) $updated['reference'])
            );
        }
    }

    /**
     * Find an existing FluentCRM contact for the request target email when enabled.
     *
     * @param array<string,mixed> $row Request row.
     * @return mixed|null
     */
    private static function find_contact(array $row) {
        if (!(bool) SEOProCookieConsent_Settings::get('data_request_crm_hold')
            || !class_exists('FluentCrm\App\Models\Subscriber')
            || !class_exists('FluentCrm\App\Models\Tag')) {
            return null;
        }
        $email = SEOProCookieConsent_Data_Request_Matcher::target_email($row);
        if (!is_email($email)) {
            return null;
        }
        try {
            return \FluentCrm\App\Models\Subscriber::where('email', $email)->first() ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Check whether a FluentCRM contact currently carries the DSAR hold tag.
     *
     * @param mixed $contact FluentCRM Subscriber instance.
     * @return bool
     */
    private static function contact_has_hold($contact) {
        if (!is_callable(array($contact, 'hasAnyTagId')) || !class_exists('FluentCrm\App\Models\Tag')) {
            return false;
        }
        $tag = \FluentCrm\App\Models\Tag::where('slug', self::TAG_SLUG)->first();
        return $tag && !empty($tag->id) ? (bool) call_user_func(array($contact, 'hasAnyTagId'), array((int) $tag->id)) : false;
    }

    /**
     * Detach the compliance hold tag and log closure on a FluentCRM contact.
     *
     * @param mixed               $contact FluentCRM Subscriber instance.
     * @param array<string,mixed> $row     Closed request row.
     */
    private static function clear_hold($contact, array $row) {
        if (!class_exists('FluentCrm\App\Models\Tag')) {
            return;
        }
        try {
            $tag = \FluentCrm\App\Models\Tag::where('slug', self::TAG_SLUG)->first();
            if ($tag && !empty($tag->id)) {
                $contact->detachTags(array((int) $tag->id));
            }
            self::add_note(
                (int) $contact->id,
                sprintf(/* translators: %s: request reference. */ __('DSAR Closed: %s', 'seoprocookieconsent'), (string) $row['reference']),
                sprintf(/* translators: 1: request reference, 2: status. */ __('Personal data request %1$s closed with status "%2$s". Compliance hold tag removed.', 'seoprocookieconsent'), (string) $row['reference'], (string) $row['status'])
            );
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * Create an internal FluentCRM note on an existing contact.
     *
     * @param int    $subscriber_id FluentCRM subscriber ID.
     * @param string $title         Note title.
     * @param string $description   Note body.
     */
    private static function add_note($subscriber_id, $title, $description) {
        if ($subscriber_id <= 0 || !class_exists('FluentCrm\App\Models\SubscriberNote')) {
            return;
        }
        try {
            \FluentCrm\App\Models\SubscriberNote::create(
                array(
                    'subscriber_id' => $subscriber_id,
                    'type'          => 'note',
                    'title'         => sanitize_text_field($title),
                    'description'   => wp_kses_post($description),
                    'created_by'    => get_current_user_id() ?: null,
                )
            );
        } catch (\Throwable $e) {
            return;
        }
    }
}
