<?php
/**
 * Optional Fluent Support verification tickets and read-only customer matching
 * for Personal Data Requests (DSAR). Keeps customer-visible ticket text free of
 * third-party records and attaches a private internal agent verification SOP.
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

final class SEOProCookieConsent_Data_Request_Support {

    /** Register verification and workflow-update hooks. */
    public static function boot() {
        add_action('seoprocookieconsent_data_request_verified', array(__CLASS__, 'on_verified'), 20);
        add_action('seoprocookieconsent_data_request_updated', array(__CLASS__, 'on_updated'), 20, 2);
    }

    /**
     * Read-only Fluent Support customer ID and ticket count for an email.
     *
     * @param string $email Target email.
     * @return array{id:int,tickets:int}|string|null
     */
    public static function match_customer($email) {
        global $wpdb;
        $persons = $wpdb->prefix . 'fs_persons';
        $tickets = $wpdb->prefix . 'fs_tickets';
        if (!SEOProCookieConsent_Data_Request_Matcher::table_exists($persons) || !SEOProCookieConsent_Data_Request_Matcher::table_exists($tickets)) {
            return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read-only customer lookup on Fluent Support table.
        $person_id = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE email = %s AND person_type = %s LIMIT 1', $persons, $email, 'customer'));
        if ($person_id <= 0) {
            return 'none';
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read-only ticket count for matched customer.
        $count = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE customer_id = %d', $tickets, $person_id));
        return array('id' => $person_id, 'tickets' => $count);
    }

    /**
     * Create a Fluent Support verification ticket with a private agent SOP note.
     *
     * @param array<string,mixed> $row Verified row.
     */
    public static function on_verified(array $row) {
        if (!self::can_open_ticket($row) || !class_exists('FluentSupport\App\Services\Tickets\TicketService')) {
            return;
        }
        try {
            $customer = self::find_or_create_customer($row);
            if (!$customer) {
                return;
            }
            $ticket = (new \FluentSupport\App\Services\Tickets\TicketService())->storeTicket(
                array(
                    'title'      => sprintf(/* translators: %s: request reference. */ __('[%s] Personal data request — identity verification required', 'seoprocookieconsent'), (string) $row['reference']),
                    'content'    => self::customer_safe_body($row),
                    'priority'   => 'medium',
                    'source'     => 'web',
                    'mailbox_id' => self::default_mailbox_id(),
                ),
                $customer
            );
            if ($ticket && !empty($ticket->id)) {
                $ticket_id = (int) $ticket->id;
                self::add_internal_note($ticket_id, self::agent_checklist_html($row));
                SEOProCookieConsent_Data_Request_Lifecycle::record_support_ticket((int) $row['id'], $ticket_id);
            }
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * Append a short internal agent note when a linked ticket's DSAR status changes.
     *
     * @param array<string,mixed> $updated  Updated row.
     * @param array<string,mixed> $previous Row before update.
     */
    public static function on_updated(array $updated, array $previous) {
        $ticket_id = (int) ($updated['support_ticket_id'] ?? 0);
        if ($ticket_id <= 0 || !(bool) SEOProCookieConsent_Settings::get('data_request_support_ticket')) {
            return;
        }
        $parts = array();
        if ((string) ($updated['identity_status'] ?? '') !== (string) ($previous['identity_status'] ?? '')) {
            $parts[] = sprintf(/* translators: %s: identity state. */ __('Identity check: %s', 'seoprocookieconsent'), (string) $updated['identity_status']);
        }
        if ((string) ($updated['status'] ?? '') !== (string) ($previous['status'] ?? '')) {
            $parts[] = sprintf(/* translators: %s: request status. */ __('Status: %s', 'seoprocookieconsent'), (string) $updated['status']);
        }
        if ($parts) {
            self::add_internal_note($ticket_id, '<p><strong>' . esc_html((string) $updated['reference']) . '</strong> — ' . esc_html(implode(' · ', $parts)) . '</p>');
        }
    }

    /**
     * Check feature opt-in, Fluent Support availability and valid requester email.
     *
     * @param array<string,mixed> $row Request row.
     * @return bool
     */
    private static function can_open_ticket(array $row) {
        return (bool) SEOProCookieConsent_Settings::get('data_request_support_ticket')
            && empty($row['support_ticket_id'])
            && is_email((string) ($row['requester_email'] ?? ''))
            && class_exists('FluentSupport\App\Services\Tickets\TicketService')
            && class_exists('FluentSupport\App\Modules\Customers\CustomerService');
    }

    /**
     * Find or create the Fluent Support customer for the verified requester.
     *
     * @param array<string,mixed> $row Verified row.
     * @return mixed|null
     */
    private static function find_or_create_customer(array $row) {
        if (!class_exists('FluentSupport\App\Modules\Customers\CustomerService')) {
            return null;
        }
        $parts    = preg_split('/\s+/', trim((string) ($row['requester_name'] ?? '')), 2);
        $customer = \FluentSupport\App\Modules\Customers\CustomerService::findOrCreate(
            array(
                'email'      => (string) $row['requester_email'],
                'first_name' => (string) ($parts[0] ?? ''),
                'last_name'  => (string) ($parts[1] ?? ''),
            )
        );
        return $customer && !empty($customer->id) ? $customer : null;
    }

    /**
     * Resolve Fluent Support's default mailbox ID.
     *
     * @return int
     */
    private static function default_mailbox_id() {
        if (!class_exists('FluentSupport\App\Models\MailBox')) {
            return 0;
        }
        $box = \FluentSupport\App\Models\MailBox::where('is_default', 'yes')->first() ?: \FluentSupport\App\Models\MailBox::first();
        return $box && !empty($box->id) ? (int) $box->id : 0;
    }

    /**
     * Add an internal agent-only note ('note') to a Fluent Support ticket.
     *
     * @param int    $ticket_id Fluent Support ticket ID.
     * @param string $html      Sanitized HTML note content.
     */
    private static function add_internal_note($ticket_id, $html) {
        if ($ticket_id <= 0 || !class_exists('FluentSupport\App\Models\Conversation') || !class_exists('FluentSupport\App\Models\Agent')) {
            return;
        }
        try {
            $agent = \FluentSupport\App\Models\Agent::first();
            if ($agent && !empty($agent->id)) {
                \FluentSupport\App\Models\Conversation::create(
                    array(
                        'ticket_id'         => $ticket_id,
                        'person_id'         => (int) $agent->id,
                        'conversation_type' => 'note',
                        'content'           => wp_kses_post($html),
                        'source'            => 'web',
                    )
                );
            }
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * Customer-safe ticket summary containing ONLY what the requester submitted.
     *
     * @param array<string,mixed> $row Verified row.
     * @return string
     */
    private static function customer_safe_body(array $row) {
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
    private static function agent_checklist_html(array $row) {
        $matches   = SEOProCookieConsent_Data_Request_Matcher::site_matches($row);
        $admin_url = admin_url('tools.php?page=seoprocookieconsent-requests&request=' . (int) $row['id']);
        $html      = '<p><strong>' . esc_html__('INTERNAL ONLY — DO NOT DISCLOSE DATA UNTIL IDENTITY IS VERIFIED', 'seoprocookieconsent') . '</strong></p>';
        if ('other' === (string) ($row['on_behalf_of'] ?? 'self')) {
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
