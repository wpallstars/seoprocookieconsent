<?php
/**
 * Optional FluentCRM and Fluent Support verification safeguards for Personal
 * Data Requests (DSAR). Flags existing CRM contacts (never creating marketing
 * subscribers) and logs an internal agent verification checklist in Fluent
 * Support without exposing third-party records to requesters.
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

final class SEOProCookieConsent_Data_Request_Integrations {

    const CRM_TAG_SLUG = 'dsar-verification-required';

    /** Register verification and workflow-update hooks. */
    public static function boot() {
        add_action('seoprocookieconsent_data_request_verified', array(__CLASS__, 'on_verified'), 20);
        add_action('seoprocookieconsent_data_request_updated', array(__CLASS__, 'on_updated'), 20, 2);
    }

    /**
     * Trigger CRM hold tag and Fluent Support verification ticket on email verification.
     *
     * @param array<string,mixed> $row Verified request row.
     */
    public static function on_verified(array $row) {
        if ((bool) SEOProCookieConsent_Settings::get('data_request_crm_hold')) {
            self::apply_crm_hold($row);
        }
        if ((bool) SEOProCookieConsent_Settings::get('data_request_support_ticket')) {
            self::create_support_ticket($row);
        }
    }

    /**
     * Sync identity verification and closure states back to FluentCRM and Fluent Support.
     *
     * @param array<string,mixed> $updated  Updated row.
     * @param array<string,mixed> $previous Row before update.
     */
    public static function on_updated(array $updated, array $previous) {
        $status_changed = (string) ($updated['status'] ?? '') !== (string) ($previous['status'] ?? '');
        $id_changed     = (string) ($updated['identity_status'] ?? '') !== (string) ($previous['identity_status'] ?? '');
        if (!$status_changed && !$id_changed) {
            return;
        }
        if ((bool) SEOProCookieConsent_Settings::get('data_request_crm_hold')) {
            self::sync_crm_state($updated, $status_changed, $id_changed);
        }
        if ((bool) SEOProCookieConsent_Settings::get('data_request_support_ticket')) {
            self::sync_support_note($updated, $status_changed, $id_changed);
        }
    }

    /**
     * Flag an existing FluentCRM contact with a compliance hold tag and note.
     * Never creates a new marketing subscriber.
     *
     * @param array<string,mixed> $row Verified row.
     */
    private static function apply_crm_hold(array $row) {
        if (!class_exists('FluentCrm\App\Models\Subscriber') || !class_exists('FluentCrm\App\Models\Tag')) {
            return;
        }
        $email = SEOProCookieConsent_Data_Request_Matcher::target_email($row);
        if (!is_email($email)) {
            return;
        }
        try {
            $contact = \FluentCrm\App\Models\Subscriber::where('email', $email)->first();
            if (!$contact) {
                return;
            }
            $tag = \FluentCrm\App\Models\Tag::firstOrCreate(
                array('slug' => self::CRM_TAG_SLUG),
                array(
                    'title'       => __('DSAR — Verify Identity Before Disclosure', 'seoprocookieconsent'),
                    'description' => __('Compliance hold: do not disclose, alter or delete personal data until identity and authority are verified.', 'seoprocookieconsent'),
                )
            );
            if ($tag && !empty($tag->id)) {
                $contact->attachTags(array((int) $tag->id));
            }
            self::add_crm_note(
                (int) $contact->id,
                sprintf(
                    /* translators: %s: request reference. */
                    __('DSAR Hold: %s', 'seoprocookieconsent'),
                    (string) $row['reference']
                ),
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
     * @param array<string,mixed> $row            Updated row.
     * @param bool                $status_changed Whether status changed.
     * @param bool                $id_changed     Whether identity status changed.
     */
    private static function sync_crm_state(array $row, $status_changed, $id_changed) {
        if (!class_exists('FluentCrm\App\Models\Subscriber') || !class_exists('FluentCrm\App\Models\Tag')) {
            return;
        }
        $email = SEOProCookieConsent_Data_Request_Matcher::target_email($row);
        if (!is_email($email)) {
            return;
        }
        try {
            $contact = \FluentCrm\App\Models\Subscriber::where('email', $email)->first();
            if (!$contact) {
                return;
            }
            $closed = $status_changed && in_array((string) $row['status'], array('completed', 'declined'), true);
            if ($closed) {
                $tag = \FluentCrm\App\Models\Tag::where('slug', self::CRM_TAG_SLUG)->first();
                if ($tag && !empty($tag->id)) {
                    $contact->detachTags(array((int) $tag->id));
                }
                self::add_crm_note(
                    (int) $contact->id,
                    sprintf(/* translators: %s: request reference. */ __('DSAR Closed: %s', 'seoprocookieconsent'), (string) $row['reference']),
                    sprintf(/* translators: 1: request reference, 2: status. */ __('Personal data request %1$s closed with status "%2$s". Compliance hold tag removed.', 'seoprocookieconsent'), (string) $row['reference'], (string) $row['status'])
                );
            } elseif ($id_changed && 'proof_verified' === (string) $row['identity_status']) {
                self::add_crm_note(
                    (int) $contact->id,
                    sprintf(/* translators: %s: request reference. */ __('DSAR Verified: %s', 'seoprocookieconsent'), (string) $row['reference']),
                    sprintf(/* translators: %s: request reference. */ __('Identity and authority verified for personal data request %s.', 'seoprocookieconsent'), (string) $row['reference'])
                );
            }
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
    private static function add_crm_note($subscriber_id, $title, $description) {
        if ($subscriber_id <= 0 || !class_exists('FluentCrm\App\Models\SubscriberNote')) {
            return;
        }
        \FluentCrm\App\Models\SubscriberNote::create(
            array(
                'subscriber_id' => $subscriber_id,
                'type'          => 'note',
                'title'         => sanitize_text_field($title),
                'description'   => wp_kses_post($description),
                'created_by'    => get_current_user_id() ?: null,
            )
        );
    }

    /**
     * Create a Fluent Support ticket with a customer-safe opening summary and a
     * private internal agent note carrying the 4-step verification SOP.
     *
     * @param array<string,mixed> $row Verified row.
     */
    private static function create_support_ticket(array $row) {
        if (!empty($row['support_ticket_id']) || !class_exists('FluentSupport\App\Models\Ticket') || !class_exists('FluentSupport\App\Services\Tickets\TicketService') || !class_exists('FluentSupport\App\Modules\Customers\CustomerService')) {
            return;
        }
        $email = (string) ($row['requester_email'] ?? '');
        if (!is_email($email)) {
            return;
        }
        try {
            $parts    = preg_split('/\s+/', trim((string) ($row['requester_name'] ?? '')), 2);
            $customer = \FluentSupport\App\Modules\Customers\CustomerService::findOrCreate(
                array(
                    'email'      => $email,
                    'first_name' => (string) ($parts[0] ?? ''),
                    'last_name'  => (string) ($parts[1] ?? ''),
                )
            );
            if (!$customer || empty($customer->id)) {
                return;
            }
            $ticket_data = array(
                'title'      => sprintf(/* translators: %s: request reference. */ __('[%s] Personal data request — identity verification required', 'seoprocookieconsent'), (string) $row['reference']),
                'content'    => self::customer_safe_ticket_body($row),
                'priority'   => 'medium',
                'source'     => 'web',
                'mailbox_id' => self::default_mailbox_id(),
            );
            $ticket = (new \FluentSupport\App\Services\Tickets\TicketService())->storeTicket($ticket_data, $customer);
            if (!$ticket || empty($ticket->id)) {
                return;
            }
            $ticket_id = (int) $ticket->id;
            self::add_support_internal_note($ticket_id, self::agent_verification_checklist_html($row));
            SEOProCookieConsent_Data_Request_Store::record_support_ticket((int) $row['id'], $ticket_id);
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * Append a short internal agent note when a linked ticket's DSAR status changes.
     *
     * @param array<string,mixed> $row            Updated row.
     * @param bool                $status_changed Whether status changed.
     * @param bool                $id_changed     Whether identity status changed.
     */
    private static function sync_support_note(array $row, $status_changed, $id_changed) {
        $ticket_id = (int) ($row['support_ticket_id'] ?? 0);
        if ($ticket_id <= 0) {
            return;
        }
        $parts = array();
        if ($id_changed) {
            $parts[] = sprintf(/* translators: %s: identity state. */ __('Identity check: %s', 'seoprocookieconsent'), (string) $row['identity_status']);
        }
        if ($status_changed) {
            $parts[] = sprintf(/* translators: %s: request status. */ __('Status: %s', 'seoprocookieconsent'), (string) $row['status']);
        }
        if (!$parts) {
            return;
        }
        self::add_support_internal_note(
            $ticket_id,
            '<p><strong>' . esc_html((string) $row['reference']) . '</strong> — ' . esc_html(implode(' · ', $parts)) . '</p>'
        );
    }

    /**
     * Resolve Fluent Support's default mailbox ID (or first available mailbox).
     *
     * @return int
     */
    private static function default_mailbox_id() {
        if (!class_exists('FluentSupport\App\Models\MailBox')) {
            return 0;
        }
        $box = \FluentSupport\App\Models\MailBox::where('is_default', 'yes')->first();
        if (!$box) {
            $box = \FluentSupport\App\Models\MailBox::first();
        }
        return $box && !empty($box->id) ? (int) $box->id : 0;
    }

    /**
     * Add an internal agent-only note ('note') to a Fluent Support ticket.
     *
     * @param int    $ticket_id Fluent Support ticket ID.
     * @param string $html      Sanitized HTML note content.
     */
    private static function add_support_internal_note($ticket_id, $html) {
        if ($ticket_id <= 0 || !class_exists('FluentSupport\App\Models\Conversation') || !class_exists('FluentSupport\App\Models\Agent')) {
            return;
        }
        try {
            $agent = \FluentSupport\App\Models\Agent::first();
            if (!$agent || empty($agent->id)) {
                return;
            }
            \FluentSupport\App\Models\Conversation::create(
                array(
                    'ticket_id'         => $ticket_id,
                    'person_id'         => (int) $agent->id,
                    'conversation_type' => 'note',
                    'content'           => wp_kses_post($html),
                    'source'            => 'web',
                )
            );
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * Customer-safe ticket summary containing ONLY what the requester submitted.
     * Never includes third-party records, CRM status or site match signals.
     *
     * @param array<string,mixed> $row Verified row.
     * @return string
     */
    private static function customer_safe_ticket_body(array $row) {
        $type_labels = SEOProCookieConsent_Data_Request_UI::request_type_options();
        $chosen      = array_values(array_intersect_key($type_labels, array_flip((array) $row['request_types'])));
        $lines       = array(
            sprintf(/* translators: %s: request reference. */ __('Personal data request %s has confirmed email ownership.', 'seoprocookieconsent'), (string) $row['reference']),
            sprintf(/* translators: %s: requested actions. */ __('Requested actions: %s.', 'seoprocookieconsent'), implode('; ', $chosen)),
            __('Important: confirming your email address only confirms access to that inbox. Before we disclose, correct or delete any personal data, our team will verify your identity — and, if acting on behalf of someone else, signed written authorisation from the data subject.', 'seoprocookieconsent'),
        );
        return '<p>' . implode('</p><p>', array_map('esc_html', $lines)) . '</p>';
    }

    /**
     * Private internal agent-only 4-step identity verification checklist HTML.
     *
     * @param array<string,mixed> $row Verified row.
     * @return string
     */
    private static function agent_verification_checklist_html(array $row) {
        $matches   = SEOProCookieConsent_Data_Request_Matcher::site_matches($row);
        $admin_url = admin_url('tools.php?page=seoprocookieconsent-requests&request=' . (int) $row['id']);
        $is_third  = 'other' === (string) ($row['on_behalf_of'] ?? 'self');
        $html      = '<p><strong>' . esc_html__('INTERNAL ONLY — DO NOT DISCLOSE DATA UNTIL IDENTITY IS VERIFIED', 'seoprocookieconsent') . '</strong></p>';
        if ($is_third) {
            $html .= '<p><strong>' . esc_html__('THIRD-PARTY REQUEST WARNING:', 'seoprocookieconsent') . '</strong> ' . esc_html__('Requester is acting on behalf of another person. Require signed written authorisation from the data subject AND verify both parties before releasing or deleting any data (applies equally to spouses and relatives).', 'seoprocookieconsent') . '</p>';
        }
        $html .= '<ol>'
            . '<li>' . esc_html__('Email confirmation is NOT identity proof. Never confirm whether an account exists or disclose personal data in replies until verified.', 'seoprocookieconsent') . '</li>'
            . '<li>' . esc_html__('Request proportionate proof of identity (or corroborate via existing account/order details) and pause the 4-week clock in Tools → Personal Data Requests.', 'seoprocookieconsent') . '</li>'
            . '<li>' . esc_html__('Check for fabricated, grievance or competitor takedown attempts against public listings or third-party records.', 'seoprocookieconsent') . '</li>'
            . '<li>' . esc_html__('Mark identity verified in WordPress before creating any Export or Erase request, then check WordPress, FluentCRM, Fluent Support, WooCommerce and Fluent Forms.', 'seoprocookieconsent') . '</li>'
            . '</ol>';
        $html .= '<p>' . esc_html(sprintf(/* translators: %d: matched site signal count. */ __('Read-only site signal count for target email: %d.', 'seoprocookieconsent'), absint($matches['total_signals'] ?? 0))) . ' '
            . '<a href="' . esc_url($admin_url) . '">' . esc_html__('Open request in Tools → Personal Data Requests', 'seoprocookieconsent') . '</a></p>';
        return $html;
    }
}
