<?php
/**
 * Admin workflow cards (WordPress Core Export/Erase handoff, 4-step identity
 * verification checklist and status update form) for Tools → Personal Data Requests.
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

final class SEOProCookieConsent_Data_Requests_Cards {

    /**
     * Render anti-spoofing, third-party and zero-match callouts.
     *
     * @param array<string,mixed> $row      Hydrated row.
     * @param bool                $scrubbed Whether personal details were scrubbed.
     * @param array<string,mixed> $matches  Read-only site matches.
     */
    public static function render_callouts(array $row, $scrubbed, array $matches) {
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
     * Render admin-confirmed WordPress Core Export and Erase handoff controls.
     *
     * @param array<string,mixed> $row Hydrated row.
     */
    public static function render_wp_core_bridge(array $row) {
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
                <?php self::echo_authority_checkbox($is_third); ?>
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
                <?php self::echo_authority_checkbox($is_third); ?>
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
    public static function render_identity_card(array $row) {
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
    public static function render_update_card(array $row) {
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
     * Output optional third-party written authority checkbox.
     *
     * @param bool $is_third Whether acting on behalf of another person.
     */
    private static function echo_authority_checkbox($is_third) {
        if ($is_third) {
            echo '<p><label><input type="checkbox" name="confirm_written_authority" value="1" required /> ' . esc_html__('I received and verified signed written authorisation from the data subject.', 'seoprocookieconsent') . '</label></p>';
        }
    }
}
