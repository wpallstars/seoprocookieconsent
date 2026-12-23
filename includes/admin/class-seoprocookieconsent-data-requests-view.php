<?php
/**
 * Detail screen view for Tools → Personal Data Requests.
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

final class SEOProCookieConsent_Data_Requests_View {

    /**
     * Render one request's detail view.
     *
     * @param int $id Request ID.
     */
    public static function render_detail($id) {
        $row  = SEOProCookieConsent_Data_Request_Store::get($id);
        $base = admin_url('tools.php?page=' . SEOProCookieConsent_Data_Requests_Page::PAGE);
        if (!$row) {
            echo '<p>' . esc_html__('Request not found.', 'seoprocookieconsent') . '</p>';
            echo '<p><a class="button" href="' . esc_url($base) . '">' . esc_html__('Back to requests', 'seoprocookieconsent') . '</a></p>';
            return;
        }
        $scrubbed = !empty($row['scrubbed_at']);
        $matches  = $scrubbed ? array() : SEOProCookieConsent_Data_Request_Matcher::site_matches($row);
        $labels   = SEOProCookieConsent_Data_Requests_List_View::status_labels();
        $st_label = $labels[(string) $row['status']] ?? (string) $row['status'];
        ?>
        <p><a href="<?php echo esc_url($base); ?>">&larr; <?php esc_html_e('All Personal Data Requests', 'seoprocookieconsent'); ?></a></p>
        <div class="spcc-dsar-admin__head">
            <div>
                <h2><?php echo esc_html((string) $row['reference'] . ' — ' . $st_label); ?></h2>
                <p><?php SEOProCookieConsent_Data_Requests_List_View::echo_deadline_badge($row); ?></p>
            </div>
        </div>
        <?php
        self::render_callouts($row, $scrubbed, $matches);
        echo '<div class="spcc-dsar-admin__grid">';
        self::render_details_card($row, $scrubbed);
        if (!$scrubbed) {
            self::render_matches_card($row, $matches);
        }
        echo '</div>';
        if (!$scrubbed) {
            echo '<div class="spcc-dsar-admin__grid">';
            self::render_identity_card($row);
            self::render_update_card($row);
            echo '</div>';
        }
        self::render_audit_card($row);
    }

    /**
     * Render anti-spoofing, third-party and zero-match callouts.
     *
     * @param array<string,mixed> $row      Hydrated row.
     * @param bool                $scrubbed Whether personal details were scrubbed.
     * @param array<string,mixed> $matches  Read-only site matches.
     */
    private static function render_callouts(array $row, $scrubbed, array $matches) {
        if ($scrubbed) {
            echo '<div class="spcc-dsar-admin__callout"><p>' . esc_html__('Personal details for this completed request have been scrubbed under your retention setting. Only the anonymised statutory compliance record remains.', 'seoprocookieconsent') . '</p></div>';
            return;
        }
        $types = (array) $row['request_types'];
        if ('other' === $row['on_behalf_of']) {
            echo '<div class="spcc-dsar-admin__callout spcc-dsar-admin__callout--warning"><p><strong>' . esc_html__('Third-party representative request:', 'seoprocookieconsent') . '</strong> ' . esc_html__('Do not release, alter or delete another person\'s data (including for a spouse or relative) until you receive signed written authorisation from the data subject and verify identity.', 'seoprocookieconsent') . '</p></div>';
        }
        if (in_array('erasure', $types, true) || in_array('restriction', $types, true)) {
            echo '<div class="spcc-dsar-admin__callout spcc-dsar-admin__callout--warning"><p><strong>' . esc_html__('Anti-spoofing & fabricated takedown safeguard:', 'seoprocookieconsent') . '</strong> ' . esc_html__('Confirm the requester owns the personal data before deleting or restricting anything. Watch for grievance or competitor takedown attempts targeting public business listings or another person\'s records. When in doubt, request additional proof of identity first (which pauses the 4-week clock) or decline with a documented reason.', 'seoprocookieconsent') . '</p></div>';
        }
        if (0 === (int) ($matches['total_signals'] ?? 0)) {
            echo '<div class="spcc-dsar-admin__callout"><p><strong>' . esc_html__('No site records matched:', 'seoprocookieconsent') . '</strong> ' . esc_html__('No WordPress account, comments, consent records or connected CRM/form/order records matched this email on this site. Check offline systems or confirm whether this request is misdirected or unfounded before acting.', 'seoprocookieconsent') . '</p></div>';
        }
    }

    /**
     * Render request metadata card.
     *
     * @param array<string,mixed> $row      Hydrated row.
     * @param bool                $scrubbed Whether personal details were scrubbed.
     */
    private static function render_details_card(array $row, $scrubbed) {
        $type_labels = SEOProCookieConsent_Data_Request_UI::request_type_options();
        $rel_labels  = SEOProCookieConsent_Data_Request_UI::relationship_options();
        $id_labels   = SEOProCookieConsent_Data_Requests_List_View::identity_labels();
        $is_third    = 'other' === $row['on_behalf_of'];
        ?>
        <div class="spcc-dsar-admin__card">
            <h3><?php esc_html_e('Request details', 'seoprocookieconsent'); ?></h3>
            <dl class="spcc-dsar-admin__dl">
                <dt><?php esc_html_e('On behalf of', 'seoprocookieconsent'); ?></dt>
                <dd><?php echo $is_third ? esc_html__('Someone else (authorised representative)', 'seoprocookieconsent') : esc_html__('Myself', 'seoprocookieconsent'); ?></dd>
                <dt><?php esc_html_e('Identity check', 'seoprocookieconsent'); ?></dt>
                <dd><?php echo esc_html($id_labels[(string) $row['identity_status']] ?? (string) $row['identity_status']); ?></dd>
                <?php self::echo_requester_rows($row, $scrubbed, $is_third); ?>
                <dt><?php esc_html_e('Requested actions', 'seoprocookieconsent'); ?></dt>
                <dd><ul>
                    <?php foreach ((array) $row['request_types'] as $type) : ?>
                        <li><?php echo esc_html($type_labels[$type] ?? (string) $type); ?></li>
                    <?php endforeach; ?>
                </ul></dd>
                <?php if (!empty($row['relationships'])) : ?>
                    <dt><?php esc_html_e('Relationships', 'seoprocookieconsent'); ?></dt>
                    <dd><?php echo esc_html(self::format_relationships($row, $rel_labels, $scrubbed)); ?></dd>
                <?php endif; ?>
                <?php if (!$scrubbed && '' !== (string) $row['notes']) : ?>
                    <dt><?php esc_html_e('Requester notes', 'seoprocookieconsent'); ?></dt>
                    <dd class="spcc-dsar-admin__notes"><?php echo nl2br(esc_html((string) $row['notes'])); ?></dd>
                <?php endif; ?>
            </dl>
        </div>
        <?php
    }

    /**
     * Output requester and optional third-party subject definition rows.
     *
     * @param array<string,mixed> $row      Hydrated row.
     * @param bool                $scrubbed Whether personal details were scrubbed.
     * @param bool                $is_third Whether acting for someone else.
     */
    private static function echo_requester_rows(array $row, $scrubbed, $is_third) {
        if ($scrubbed) {
            return;
        }
        echo '<dt>' . esc_html__('Requester', 'seoprocookieconsent') . '</dt>';
        echo '<dd>' . esc_html((string) $row['requester_name']) . ' &lt;<code>' . esc_html((string) $row['requester_email']) . '</code>&gt;</dd>';
        if ('' !== (string) $row['requester_phone']) {
            echo '<dt>' . esc_html__('Phone', 'seoprocookieconsent') . '</dt>';
            echo '<dd>' . esc_html((string) $row['requester_phone']) . '</dd>';
        }
        if ($is_third) {
            echo '<dt>' . esc_html__('Data subject', 'seoprocookieconsent') . '</dt>';
            echo '<dd>' . esc_html((string) $row['subject_name']) . ' &lt;<code>' . esc_html((string) $row['subject_email']) . '</code>&gt;</dd>';
        }
    }

    /**
     * Format relationship labels including optional "Other" detail when not scrubbed.
     *
     * @param array<string,mixed>  $row        Hydrated row.
     * @param array<string,string> $rel_labels Relationship label map.
     * @param bool                 $scrubbed   Whether PII was scrubbed.
     * @return string
     */
    private static function format_relationships(array $row, array $rel_labels, $scrubbed) {
        $other = $scrubbed ? '' : trim((string) ($row['relationship_other'] ?? ''));
        $items = array();
        foreach ((array) $row['relationships'] as $rel) {
            $label = $rel_labels[$rel] ?? (string) $rel;
            if ('other' === $rel && '' !== $other) {
                $label .= ': ' . $other;
            }
            $items[] = $label;
        }
        return implode(', ', $items);
    }

    /**
     * Render read-only site records match summary and WP Core handoff card.
     *
     * @param array<string,mixed> $row     Hydrated row.
     * @param array<string,mixed> $matches Read-only site matches.
     */
    private static function render_matches_card(array $row, array $matches) {
        ?>
        <div class="spcc-dsar-admin__card">
            <h3><?php esc_html_e('Site records match (read-only)', 'seoprocookieconsent'); ?></h3>
            <p class="description">
                <?php echo esc_html(sprintf(/* translators: %s: target email address. */ __('Signals checked for %s:', 'seoprocookieconsent'), (string) ($matches['target_email'] ?? ''))); ?>
            </p>
            <ul class="spcc-dsar-admin__matches">
                <li><strong><?php esc_html_e('WordPress user:', 'seoprocookieconsent'); ?></strong> <?php self::render_user_match($matches['user'] ?? null); ?></li>
                <li><strong><?php esc_html_e('Comments:', 'seoprocookieconsent'); ?></strong> <?php echo esc_html((string) absint($matches['comments'] ?? 0)); ?></li>
                <?php if (null !== ($matches['woocommerce'] ?? null)) : ?>
                    <li><strong><?php esc_html_e('WooCommerce orders:', 'seoprocookieconsent'); ?></strong> <?php echo esc_html((string) absint($matches['woocommerce'])); ?></li>
                <?php endif; ?>
                <?php if (null !== ($matches['fluentcrm'] ?? null)) : ?>
                    <li><strong><?php esc_html_e('FluentCRM contact:', 'seoprocookieconsent'); ?></strong> <?php self::render_fluentcrm_match($matches['fluentcrm']); ?></li>
                <?php endif; ?>
                <?php if (null !== ($matches['fluentsupport'] ?? null)) : ?>
                    <li><strong><?php esc_html_e('Fluent Support customer:', 'seoprocookieconsent'); ?></strong> <?php self::render_fluentsupport_match($matches['fluentsupport']); ?></li>
                <?php endif; ?>
                <?php if (!empty($row['support_ticket_id'])) : ?>
                    <li><strong><?php esc_html_e('DSAR support ticket:', 'seoprocookieconsent'); ?></strong> <a href="<?php echo esc_url(admin_url('admin.php?page=fluent-support#/tickets/' . absint($row['support_ticket_id']) . '/view')); ?>"><?php echo esc_html(sprintf(/* translators: %d: ticket ID. */ __('Ticket #%d', 'seoprocookieconsent'), absint($row['support_ticket_id']))); ?></a></li>
                <?php endif; ?>
                <?php if (null !== ($matches['fluentforms'] ?? null)) : ?>
                    <li><strong><?php esc_html_e('Fluent Forms matches:', 'seoprocookieconsent'); ?></strong> <?php echo esc_html((string) absint($matches['fluentforms'])); ?></li>
                <?php endif; ?>
                <?php self::echo_consent_match($row, $matches); ?>
            </ul>
            <?php self::render_wp_requests_list((array) ($matches['wp_requests'] ?? array())); ?>
            <?php self::render_wp_core_bridge($row); ?>
        </div>
        <?php
    }

    /**
     * Render matched WordPress user link or "None".
     *
     * @param array<string,mixed>|null $user Matched user summary.
     */
    private static function render_user_match($user) {
        if (!is_array($user) || empty($user['id'])) {
            esc_html_e('None', 'seoprocookieconsent');
            return;
        }
        $uid = absint($user['id']);
        printf(
            '<a href="%1$s">#%2$s (%3$s)</a> — %4$s',
            esc_url(admin_url('user-edit.php?user_id=' . $uid)),
            esc_html((string) $uid),
            esc_html((string) ($user['login'] ?? '')),
            esc_html(implode(', ', (array) ($user['roles'] ?? array())))
        );
    }

    /**
     * Render matched FluentCRM contact link and compliance hold indicator.
     *
     * @param array<string,mixed>|string $crm FluentCRM match value.
     */
    private static function render_fluentcrm_match($crm) {
        if (!is_array($crm) || empty($crm['id'])) {
            esc_html_e('None', 'seoprocookieconsent');
            return;
        }
        $cid = absint($crm['id']);
        printf(
            '<a href="%1$s">#%2$s (%3$s)</a>',
            esc_url(admin_url('admin.php?page=fluentcrm-admin#/subscribers/' . $cid)),
            esc_html((string) $cid),
            esc_html((string) ($crm['status'] ?? 'found'))
        );
        if (!empty($crm['hold'])) {
            echo ' <span class="spcc-dsar-admin__tag spcc-dsar-admin__tag--warn">' . esc_html__('DSAR verification hold', 'seoprocookieconsent') . '</span>';
        }
    }

    /**
     * Render matched Fluent Support customer profile link and ticket count.
     *
     * @param array<string,mixed>|string $support Fluent Support match value.
     */
    private static function render_fluentsupport_match($support) {
        if (!is_array($support) || empty($support['id'])) {
            esc_html_e('None', 'seoprocookieconsent');
            return;
        }
        $sid     = absint($support['id']);
        $tickets = absint($support['tickets'] ?? 0);
        printf(
            '<a href="%1$s">#%2$s</a> (%3$s)',
            esc_url(admin_url('admin.php?page=fluent-support#/customers/' . $sid . '/view')),
            esc_html((string) $sid),
            esc_html(sprintf(/* translators: %d: ticket count. */ _n('%d ticket', '%d tickets', $tickets, 'seoprocookieconsent'), $tickets))
        );
    }

    /**
     * Output optional Consent ID lookup list item.
     *
     * @param array<string,mixed> $row     Hydrated row.
     * @param array<string,mixed> $matches Match summary.
     */
    private static function echo_consent_match(array $row, array $matches) {
        if ('' === (string) $row['consent_id']) {
            return;
        }
        echo '<li><strong>' . esc_html__('Consent ID:', 'seoprocookieconsent') . '</strong> '
            . '<code>' . esc_html((string) $row['consent_id']) . '</code> '
            . '(' . esc_html((string) absint($matches['consent_records'] ?? 0)) . ')'
            . '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="spcc-dsar-admin__inline-form">'
            . '<input type="hidden" name="action" value="seoprocookieconsent_records_lookup" />';
        wp_nonce_field('seoprocookieconsent_records_lookup', '_wpnonce', false);
        echo '<input type="hidden" name="visitor_id" value="' . esc_attr((string) $row['consent_id']) . '" />'
            . '<button type="submit" class="button button-small">' . esc_html__('Look up consent history', 'seoprocookieconsent') . '</button>'
            . '</form></li>';
    }

    /**
     * Render existing WordPress Core privacy requests for the target email.
     *
     * @param array<int,array<string,mixed>> $wp_reqs Core privacy requests.
     */
    private static function render_wp_requests_list(array $wp_reqs) {
        if (empty($wp_reqs)) {
            return;
        }
        echo '<h4>' . esc_html__('WordPress Core privacy requests for this email', 'seoprocookieconsent') . '</h4><ul>';
        foreach ($wp_reqs as $wp_req) {
            printf(
                '<li>#%1$s — %2$s (%3$s)</li>',
                esc_html((string) absint($wp_req['ID'] ?? 0)),
                esc_html((string) ($wp_req['post_name'] ?? '')),
                esc_html((string) ($wp_req['post_status'] ?? ''))
            );
        }
        echo '</ul>';
    }

    /**
     * Render admin-confirmed WordPress Core Export and Erase handoff controls.
     *
     * @param array<string,mixed> $row Hydrated row.
     */
    private static function render_wp_core_bridge(array $row) {
        if (!(bool) SEOProCookieConsent_Settings::get('data_request_wp_core')) {
            return;
        }
        $verified = 'proof_verified' === (string) ($row['identity_status'] ?? '');
        ?>
        <hr />
        <h4><?php esc_html_e('WordPress Core Export & Erase', 'seoprocookieconsent'); ?></h4>
        <?php if (!$verified) : ?>
            <p class="description"><strong><?php esc_html_e('Locked until identity is verified:', 'seoprocookieconsent'); ?></strong> <?php esc_html_e('Complete the Identity verification workflow card below (and confirm signed written authority for third-party requests) before creating a WordPress Export or Erase request.', 'seoprocookieconsent'); ?></p>
            <?php
            return;
        endif;
        $req_id   = (string) absint($row['id']);
        $action   = SEOProCookieConsent_Data_Requests_Page::ACTION;
        $is_third = 'other' === (string) $row['on_behalf_of'];
        ?>
        <p class="description"><?php esc_html_e('Creates a confirmed WordPress privacy request for the target email. You still run the actual export or erasure on WordPress\'s Tools screen.', 'seoprocookieconsent'); ?></p>
        <div class="spcc-dsar-admin__core-actions">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>" />
                <input type="hidden" name="request_id" value="<?php echo esc_attr($req_id); ?>" />
                <input type="hidden" name="operation" value="wp_export" />
                <?php wp_nonce_field($action); ?>
                <p><label><input type="checkbox" name="confirm_verified_export" value="1" required /> <?php esc_html_e('I verified the requester\'s identity and confirmed they are authorised to receive this personal data export.', 'seoprocookieconsent'); ?></label></p>
                <?php if ($is_third) : ?>
                    <p><label><input type="checkbox" name="confirm_written_authority" value="1" required /> <?php esc_html_e('I received and verified signed written authorisation from the data subject.', 'seoprocookieconsent'); ?></label></p>
                <?php endif; ?>
                <div class="spcc-dsar-admin__action-row">
                    <button type="submit" class="button"><?php esc_html_e('Create WP Export Request', 'seoprocookieconsent'); ?></button>
                    <?php if (!empty($row['wp_export_id'])) : ?>
                        <a href="<?php echo esc_url(admin_url('export-personal-data.php')); ?>"><?php echo esc_html(sprintf(/* translators: %d: request ID. */ __('Open Export (#%d)', 'seoprocookieconsent'), absint($row['wp_export_id']))); ?></a>
                    <?php endif; ?>
                </div>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="spcc-dsar-admin__erase-form">
                <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>" />
                <input type="hidden" name="request_id" value="<?php echo esc_attr($req_id); ?>" />
                <input type="hidden" name="operation" value="wp_erase" />
                <?php wp_nonce_field($action); ?>
                <p><label><input type="checkbox" name="confirm_verified_erase" value="1" required /> <?php esc_html_e('I verified the requester\'s identity and authority and confirmed this is not a fabricated or third-party takedown.', 'seoprocookieconsent'); ?></label></p>
                <?php if ($is_third) : ?>
                    <p><label><input type="checkbox" name="confirm_written_authority" value="1" required /> <?php esc_html_e('I received and verified signed written authorisation from the data subject.', 'seoprocookieconsent'); ?></label></p>
                <?php endif; ?>
                <div class="spcc-dsar-admin__action-row">
                    <button type="submit" class="button"><?php esc_html_e('Create WP Erase Request', 'seoprocookieconsent'); ?></button>
                    <?php if (!empty($row['wp_erase_id'])) : ?>
                        <a href="<?php echo esc_url(admin_url('erase-personal-data.php')); ?>"><?php echo esc_html(sprintf(/* translators: %d: request ID. */ __('Open Erasure (#%d)', 'seoprocookieconsent'), absint($row['wp_erase_id']))); ?></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * Render identity proof request, 4-step checklist and verification confirmation card.
     *
     * @param array<string,mixed> $row Hydrated row.
     */
    private static function render_identity_card(array $row) {
        $req_id   = (string) absint($row['id']);
        $action   = SEOProCookieConsent_Data_Requests_Page::ACTION;
        $is_third = 'other' === (string) $row['on_behalf_of'];
        $verified = 'proof_verified' === (string) ($row['identity_status'] ?? '');
        ?>
        <div class="spcc-dsar-admin__card">
            <h3><?php esc_html_e('Identity verification workflow', 'seoprocookieconsent'); ?></h3>
            <p class="description"><?php esc_html_e('Email confirmation only proves control of an inbox. Complete this checklist before releasing, changing or deleting personal data in WordPress, FluentCRM or Fluent Support.', 'seoprocookieconsent'); ?></p>
            <ol class="spcc-dsar-admin__checklist">
                <li><?php esc_html_e('Email ownership confirmed via one-time link (never rely on email alone for high-risk disclosure or erasure).', 'seoprocookieconsent'); ?></li>
                <li><?php esc_html_e('Independently corroborate identity (account/order details or proportionate ID check).', 'seoprocookieconsent'); ?></li>
                <li><?php esc_html_e('If acting for someone else (including spouse or relative): obtain signed written authorisation and verify both parties.', 'seoprocookieconsent'); ?></li>
                <li><?php esc_html_e('Check for fabricated or competitor takedown attempts, then check matched records across WordPress, FluentCRM, Fluent Support and Fluent Forms.', 'seoprocookieconsent'); ?></li>
            </ol>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>" />
                <input type="hidden" name="request_id" value="<?php echo esc_attr($req_id); ?>" />
                <input type="hidden" name="operation" value="request_id" />
                <?php wp_nonce_field($action); ?>
                <p><label for="spcc-id-msg"><?php esc_html_e('Optional extra instruction in the identity-request email', 'seoprocookieconsent'); ?></label></p>
                <p><textarea id="spcc-id-msg" name="id_message" rows="3" class="large-text" placeholder="<?php esc_attr_e('For example: reply with an invoice number or signed written authorisation from the data subject.', 'seoprocookieconsent'); ?>"></textarea></p>
                <p><button type="submit" class="button"><?php esc_html_e('Email proof-of-identity request & pause clock', 'seoprocookieconsent'); ?></button></p>
            </form>
            <?php if (!$verified) : ?>
                <hr />
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>" />
                    <input type="hidden" name="request_id" value="<?php echo esc_attr($req_id); ?>" />
                    <input type="hidden" name="operation" value="resume_verified" />
                    <?php wp_nonce_field($action); ?>
                    <p>
                        <label for="spcc-verify-method"><strong><?php esc_html_e('How identity was verified (recorded in audit trail)', 'seoprocookieconsent'); ?></strong></label><br />
                        <input type="text" id="spcc-verify-method" name="verify_method" class="regular-text" maxlength="200" placeholder="<?php esc_attr_e('e.g. Photo ID checked via Fluent Support ticket #123', 'seoprocookieconsent'); ?>" />
                    </p>
                    <p><label><input type="checkbox" name="confirm_id_checked" value="1" required /> <?php esc_html_e('I verified the requester\'s identity and confirmed they are entitled to make this request.', 'seoprocookieconsent'); ?></label></p>
                    <?php if ($is_third) : ?>
                        <p><label><input type="checkbox" name="confirm_authority_checked" value="1" required /> <?php esc_html_e('I verified signed written authorisation from the data subject for this third-party request.', 'seoprocookieconsent'); ?></label></p>
                    <?php endif; ?>
                    <p><button type="submit" class="button button-primary"><?php esc_html_e('Mark identity verified & unlock Export/Erase', 'seoprocookieconsent'); ?></button></p>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render status, refusal reason, extension and response card.
     *
     * @param array<string,mixed> $row Hydrated row.
     */
    private static function render_update_card(array $row) {
        $req_id = (string) absint($row['id']);
        $action = SEOProCookieConsent_Data_Requests_Page::ACTION;
        ?>
        <div class="spcc-dsar-admin__card">
            <h3><?php esc_html_e('Update status, outcome or extension', 'seoprocookieconsent'); ?></h3>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>" />
                <input type="hidden" name="request_id" value="<?php echo esc_attr($req_id); ?>" />
                <input type="hidden" name="operation" value="update" />
                <?php wp_nonce_field($action); ?>
                <p>
                    <label for="spcc-dsar-status"><strong><?php esc_html_e('Status', 'seoprocookieconsent'); ?></strong></label><br />
                    <select id="spcc-dsar-status" name="status">
                        <?php foreach (SEOProCookieConsent_Data_Requests_List_View::status_labels() as $val => $label) : ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($row['status'], $val); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="spcc-dsar-id-status"><strong><?php esc_html_e('Identity check', 'seoprocookieconsent'); ?></strong></label><br />
                    <select id="spcc-dsar-id-status" name="identity_status">
                        <?php foreach (SEOProCookieConsent_Data_Requests_List_View::identity_labels() as $val => $label) : ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($row['identity_status'], $val); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="spcc-dsar-reason"><strong><?php esc_html_e('Refusal / closure reason (optional)', 'seoprocookieconsent'); ?></strong></label><br />
                    <select id="spcc-dsar-reason" name="outcome_reason">
                        <?php foreach (SEOProCookieConsent_Data_Requests_List_View::refusal_reasons() as $val => $label) : ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($row['outcome_reason'], $val); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="spcc-dsar-extend"><strong><?php esc_html_e('Extend deadline for complex request (days, 0–60)', 'seoprocookieconsent'); ?></strong></label><br />
                    <input type="number" id="spcc-dsar-extend" name="extend_days" min="0" max="60" value="0" class="small-text" />
                </p>
                <p>
                    <label for="spcc-dsar-note"><strong><?php esc_html_e('Audit note / message to requester', 'seoprocookieconsent'); ?></strong></label><br />
                    <textarea id="spcc-dsar-note" name="admin_note" rows="4" class="large-text"></textarea>
                </p>
                <p><label><input type="checkbox" name="send_reply" value="1" /> <?php esc_html_e('Email this note to the requester', 'seoprocookieconsent'); ?></label></p>
                <p><button type="submit" class="button button-primary"><?php esc_html_e('Save update', 'seoprocookieconsent'); ?></button></p>
            </form>
        </div>
        <?php
    }

    /**
     * Render immutable audit trail table card.
     *
     * @param array<string,mixed> $row Hydrated row.
     */
    private static function render_audit_card(array $row) {
        ?>
        <div class="spcc-dsar-admin__card">
            <h3><?php esc_html_e('Audit trail', 'seoprocookieconsent'); ?></h3>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('Time (UTC)', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('Actor', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('Event', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('Note', 'seoprocookieconsent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse((array) $row['audit_log']) as $entry) : ?>
                        <tr>
                            <td><?php echo esc_html(gmdate('Y-m-d H:i:s', (int) ($entry['time'] ?? 0))); ?></td>
                            <td><?php echo esc_html((string) ($entry['actor'] ?? '-')); ?></td>
                            <td><code><?php echo esc_html((string) ($entry['event'] ?? '')); ?></code></td>
                            <td><?php echo esc_html((string) ($entry['note'] ?? '')); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
