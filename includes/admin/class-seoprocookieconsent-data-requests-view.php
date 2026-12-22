<?php
/**
 * View templates for Tools → Personal Data Requests (list and detail screens).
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
     * Status labels.
     *
     * @return array<string,string>
     */
    public static function status_labels() {
        return array(
            'open'        => __('Open', 'seoprocookieconsent'),
            'awaiting_id' => __('Awaiting ID', 'seoprocookieconsent'),
            'in_progress' => __('In progress', 'seoprocookieconsent'),
            'unverified'  => __('Unverified', 'seoprocookieconsent'),
            'completed'   => __('Completed', 'seoprocookieconsent'),
            'declined'    => __('Declined', 'seoprocookieconsent'),
        );
    }

    /**
     * Identity verification state labels.
     *
     * @return array<string,string>
     */
    public static function identity_labels() {
        return array(
            'unverified'      => __('Unverified', 'seoprocookieconsent'),
            'email_verified'  => __('Email confirmed', 'seoprocookieconsent'),
            'proof_requested' => __('Additional proof requested', 'seoprocookieconsent'),
            'proof_verified'  => __('Identity & authority verified', 'seoprocookieconsent'),
        );
    }

    /**
     * Documented refusal or closure reasons for anti-spoofing and statutory exemptions.
     *
     * @return array<string,string>
     */
    public static function refusal_reasons() {
        return array(
            ''                        => __('— None / standard completion —', 'seoprocookieconsent'),
            'unverified_identity'     => __('Identity not verified', 'seoprocookieconsent'),
            'no_authority'            => __('Third-party authority not provided', 'seoprocookieconsent'),
            'no_personal_data'        => __('No personal data held / business data only', 'seoprocookieconsent'),
            'statutory_exemption'     => __('Legal / statutory retention obligation applies', 'seoprocookieconsent'),
            'unfounded_or_excessive'  => __('Manifestly unfounded, excessive or fabricated notice', 'seoprocookieconsent'),
            'withdrawn'               => __('Withdrawn by requester', 'seoprocookieconsent'),
        );
    }

    /**
     * Render the paged requests list screen.
     *
     * @param string $status Active status filter.
     * @param int    $paged  Current page number.
     */
    public static function render_list($status, $paged) {
        $counts = SEOProCookieConsent_Data_Request_Store::counts();
        $list   = SEOProCookieConsent_Data_Request_Store::list_page($status, $paged, 25);
        $base   = admin_url('tools.php?page=' . SEOProCookieConsent_Data_Requests_Page::PAGE);
        $export = wp_nonce_url(admin_url('admin-post.php?action=seoprocookieconsent_data_requests_export'), 'seoprocookieconsent_data_requests_export');
        ?>
        <div class="spcc-dsar-admin__head">
            <div>
                <h2><?php esc_html_e('Personal Data Requests', 'seoprocookieconsent'); ?></h2>
                <p class="description"><?php esc_html_e('Verify identity and authority before releasing or deleting personal data. Requests never delete data automatically.', 'seoprocookieconsent'); ?></p>
            </div>
            <div class="spcc-dsar-admin__head-actions">
                <a class="button" href="<?php echo esc_url(SEOProCookieConsent_Admin_Manager::tab_url('policies')); ?>"><?php esc_html_e('Policies settings', 'seoprocookieconsent'); ?></a>
                <?php if (SEOProCookieConsent_Data_Request_Store::ready()) : ?>
                    <a class="button" href="<?php echo esc_url($export); ?>"><?php esc_html_e('Export CSV', 'seoprocookieconsent'); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        self::render_filters($status, $counts, $base);
        self::render_table($list['rows'], $base);
        self::render_pagination($list['total'], $paged, $status, $base);
    }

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
        $labels   = self::status_labels();
        $st_label = $labels[(string) $row['status']] ?? (string) $row['status'];
        ?>
        <p><a href="<?php echo esc_url($base); ?>">&larr; <?php esc_html_e('All Personal Data Requests', 'seoprocookieconsent'); ?></a></p>
        <div class="spcc-dsar-admin__head">
            <div>
                <h2><?php echo esc_html((string) $row['reference'] . ' — ' . $st_label); ?></h2>
                <p><?php self::echo_deadline_badge($row); ?></p>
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
     * Render status filter pills.
     *
     * @param string            $status Active status.
     * @param array<string,int> $counts Per-status counts.
     * @param string            $base   Base screen URL.
     */
    private static function render_filters($status, array $counts, $base) {
        $views = array_merge(array('all' => __('All', 'seoprocookieconsent')), self::status_labels());
        echo '<nav aria-label="' . esc_attr__('Filter requests by status', 'seoprocookieconsent') . '"><ul class="spcc-dsar-admin__filters">';
        foreach ($views as $key => $label) {
            $url     = 'all' === $key ? $base : add_query_arg('status', $key, $base);
            $classes = 'spcc-dsar-admin__filter' . ($status === $key ? ' spcc-dsar-admin__filter--current' : '');
            $current = $status === $key ? ' aria-current="page"' : '';
            printf(
                '<li><a href="%1$s" class="%2$s"%3$s>%4$s <span class="spcc-dsar-admin__count">(%5$s)</span></a></li>',
                esc_url($url),
                esc_attr($classes),
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute string.
                $current,
                esc_html($label),
                esc_html((string) (int) ($counts[$key] ?? 0))
            );
        }
        echo '</ul></nav>';
    }

    /**
     * Render requests table.
     *
     * @param array<int,array<string,mixed>> $rows Hydrated rows.
     * @param string                         $base Base screen URL.
     */
    private static function render_table(array $rows, $base) {
        ?>
        <div class="spcc-dsar-admin__table-wrap">
            <table class="widefat striped spcc-dsar-admin__table">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('Reference', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('Requester', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('Requests', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('Status', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('Identity', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('4-week deadline', 'seoprocookieconsent'); ?></th>
                        <th scope="col"><?php esc_html_e('Received', 'seoprocookieconsent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)) : ?>
                        <tr><td colspan="7"><?php esc_html_e('No personal data requests found.', 'seoprocookieconsent'); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ($rows as $row) : ?>
                            <?php self::render_table_row($row, $base); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render one table row.
     *
     * @param array<string,mixed> $row  Hydrated row.
     * @param string              $base Base screen URL.
     */
    private static function render_table_row(array $row, $base) {
        $detail_url = add_query_arg('request', absint($row['id']), $base);
        $st_labels  = self::status_labels();
        $id_labels  = self::identity_labels();
        $received   = (string) wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $row['created_at']);
        ?>
        <tr>
            <td>
                <strong><a href="<?php echo esc_url($detail_url); ?>"><?php echo esc_html((string) $row['reference']); ?></a></strong>
                <?php if ('other' === $row['on_behalf_of']) : ?>
                    <span class="spcc-dsar-admin__tag spcc-dsar-admin__tag--warn"><?php esc_html_e('3rd party', 'seoprocookieconsent'); ?></span>
                <?php endif; ?>
            </td>
            <td>
                <?php if (!empty($row['scrubbed_at'])) : ?>
                    <em><?php esc_html_e('Scrubbed (anonymised log)', 'seoprocookieconsent'); ?></em>
                <?php else : ?>
                    <?php echo esc_html((string) $row['requester_name']); ?><br />
                    <code><?php echo esc_html((string) $row['requester_email']); ?></code>
                <?php endif; ?>
            </td>
            <td><?php echo esc_html(implode(', ', (array) $row['request_types'])); ?></td>
            <td><span class="spcc-dsar-admin__tag"><?php echo esc_html($st_labels[(string) $row['status']] ?? (string) $row['status']); ?></span></td>
            <td><?php echo esc_html($id_labels[(string) $row['identity_status']] ?? (string) $row['identity_status']); ?></td>
            <td><?php self::echo_deadline_badge($row); ?></td>
            <td><?php echo esc_html($received); ?></td>
        </tr>
        <?php
    }

    /**
     * Render table pagination links.
     *
     * @param int    $total  Total matching rows.
     * @param int    $paged  Current page number.
     * @param string $status Active status filter.
     * @param string $base   Base screen URL.
     */
    private static function render_pagination($total, $paged, $status, $base) {
        $pages = (int) ceil($total / 25);
        if ($pages <= 1) {
            return;
        }
        $links = paginate_links(array(
            'base'      => add_query_arg('paged', '%#%', 'all' === $status ? $base : add_query_arg('status', $status, $base)),
            'format'    => '',
            'current'   => $paged,
            'total'     => $pages,
            'type'      => 'array',
            'prev_text' => '&laquo;',
            'next_text' => '&raquo;',
        ));
        if (!is_array($links)) {
            return;
        }
        echo '<div class="tablenav"><div class="tablenav-pages">';
        foreach ($links as $link) {
            echo wp_kses((string) $link, array('a' => array('href' => true, 'class' => true), 'span' => array('class' => true, 'aria-current' => true)));
        }
        echo '</div></div>';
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
        $id_labels   = self::identity_labels();
        $is_third    = 'other' === $row['on_behalf_of'];
        ?>
        <div class="spcc-dsar-admin__card">
            <h3><?php esc_html_e('Request details', 'seoprocookieconsent'); ?></h3>
            <dl class="spcc-dsar-admin__dl">
                <dt><?php esc_html_e('On behalf of', 'seoprocookieconsent'); ?></dt>
                <dd><?php echo $is_third ? esc_html__('Someone else (authorised representative)', 'seoprocookieconsent') : esc_html__('Myself', 'seoprocookieconsent'); ?></dd>
                <dt><?php esc_html_e('Identity check', 'seoprocookieconsent'); ?></dt>
                <dd><?php echo esc_html($id_labels[(string) $row['identity_status']] ?? (string) $row['identity_status']); ?></dd>
                <?php self::render_requester_dd($row, $scrubbed, $is_third); ?>
                <dt><?php esc_html_e('Requested actions', 'seoprocookieconsent'); ?></dt>
                <dd><ul>
                    <?php foreach ((array) $row['request_types'] as $type) : ?>
                        <li><?php echo esc_html($type_labels[$type] ?? (string) $type); ?></li>
                    <?php endforeach; ?>
                </ul></dd>
                <?php if (!empty($row['relationships'])) : ?>
                    <?php $rels = array_map(function ($r) use ($rel_labels) { return $rel_labels[$r] ?? (string) $r; }, (array) $row['relationships']); ?>
                    <dt><?php esc_html_e('Relationships', 'seoprocookieconsent'); ?></dt>
                    <dd><?php echo esc_html(implode(', ', $rels)); ?></dd>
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
     * Render requester and optional third-party subject contact rows.
     *
     * @param array<string,mixed> $row      Hydrated row.
     * @param bool                $scrubbed Whether personal details were scrubbed.
     * @param bool                $is_third Whether acting for someone else.
     */
    private static function render_requester_dd(array $row, $scrubbed, $is_third) {
        if ($scrubbed) {
            return;
        }
        ?>
        <dt><?php esc_html_e('Requester', 'seoprocookieconsent'); ?></dt>
        <dd><?php echo esc_html((string) $row['requester_name']); ?> &lt;<code><?php echo esc_html((string) $row['requester_email']); ?></code>&gt;</dd>
        <?php if ('' !== (string) $row['requester_phone']) : ?>
            <dt><?php esc_html_e('Phone', 'seoprocookieconsent'); ?></dt>
            <dd><?php echo esc_html((string) $row['requester_phone']); ?></dd>
        <?php endif; ?>
        <?php if ($is_third) : ?>
            <dt><?php esc_html_e('Data subject', 'seoprocookieconsent'); ?></dt>
            <dd><?php echo esc_html((string) $row['subject_name']); ?> &lt;<code><?php echo esc_html((string) $row['subject_email']); ?></code>&gt;</dd>
        <?php endif; ?>
        <?php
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
                    <li><strong><?php esc_html_e('FluentCRM contact:', 'seoprocookieconsent'); ?></strong> <?php echo esc_html((string) $matches['fluentcrm']); ?></li>
                <?php endif; ?>
                <?php if (null !== ($matches['fluentforms'] ?? null)) : ?>
                    <li><strong><?php esc_html_e('Fluent Forms matches:', 'seoprocookieconsent'); ?></strong> <?php echo esc_html((string) absint($matches['fluentforms'])); ?></li>
                <?php endif; ?>
                <?php self::render_consent_match($row, $matches); ?>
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
     * Render optional Consent ID lookup item.
     *
     * @param array<string,mixed> $row     Hydrated row.
     * @param array<string,mixed> $matches Match summary.
     */
    private static function render_consent_match(array $row, array $matches) {
        if ('' === (string) $row['consent_id']) {
            return;
        }
        ?>
        <li>
            <strong><?php esc_html_e('Consent ID:', 'seoprocookieconsent'); ?></strong>
            <code><?php echo esc_html((string) $row['consent_id']); ?></code>
            (<?php echo esc_html((string) absint($matches['consent_records'] ?? 0)); ?>)
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="spcc-dsar-admin__inline-form">
                <input type="hidden" name="action" value="seoprocookieconsent_records_lookup" />
                <?php wp_nonce_field('seoprocookieconsent_records_lookup', '_wpnonce', false); ?>
                <input type="hidden" name="visitor_id" value="<?php echo esc_attr((string) $row['consent_id']); ?>" />
                <button type="submit" class="button button-small"><?php esc_html_e('Look up consent history', 'seoprocookieconsent'); ?></button>
            </form>
        </li>
        <?php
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
        $req_id = (string) absint($row['id']);
        $action = SEOProCookieConsent_Data_Requests_Page::ACTION;
        ?>
        <hr />
        <h4><?php esc_html_e('WordPress Core Export & Erase', 'seoprocookieconsent'); ?></h4>
        <p class="description"><?php esc_html_e('Creates a confirmed WordPress privacy request for the target email. You still run the actual export or erasure on WordPress\'s Tools screen.', 'seoprocookieconsent'); ?></p>
        <div class="spcc-dsar-admin__core-actions">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>" />
                <input type="hidden" name="request_id" value="<?php echo esc_attr($req_id); ?>" />
                <input type="hidden" name="operation" value="wp_export" />
                <?php wp_nonce_field($action); ?>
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
     * Render identity proof request and clock resume card.
     *
     * @param array<string,mixed> $row Hydrated row.
     */
    private static function render_identity_card(array $row) {
        $req_id = (string) absint($row['id']);
        $action = SEOProCookieConsent_Data_Requests_Page::ACTION;
        ?>
        <div class="spcc-dsar-admin__card">
            <h3><?php esc_html_e('Identity verification workflow', 'seoprocookieconsent'); ?></h3>
            <p class="description"><?php esc_html_e('Where you have reasonable doubt about identity or third-party authority, request proportionate proof. The 4-week clock pauses while awaiting proof and resumes automatically once verified.', 'seoprocookieconsent'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>" />
                <input type="hidden" name="request_id" value="<?php echo esc_attr($req_id); ?>" />
                <input type="hidden" name="operation" value="request_id" />
                <?php wp_nonce_field($action); ?>
                <p><label for="spcc-id-msg"><?php esc_html_e('Optional extra instruction in the identity-request email', 'seoprocookieconsent'); ?></label></p>
                <p><textarea id="spcc-id-msg" name="id_message" rows="3" class="large-text" placeholder="<?php esc_attr_e('For example: reply with an invoice number or signed written authorisation from the data subject.', 'seoprocookieconsent'); ?>"></textarea></p>
                <p><button type="submit" class="button"><?php esc_html_e('Email proof-of-identity request & pause clock', 'seoprocookieconsent'); ?></button></p>
            </form>
            <?php if ('awaiting_id' === $row['status'] || 'proof_requested' === $row['identity_status']) : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>" />
                    <input type="hidden" name="request_id" value="<?php echo esc_attr($req_id); ?>" />
                    <input type="hidden" name="operation" value="resume_verified" />
                    <?php wp_nonce_field($action); ?>
                    <p><button type="submit" class="button button-primary"><?php esc_html_e('Mark identity verified & resume clock', 'seoprocookieconsent'); ?></button></p>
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
                        <?php foreach (self::status_labels() as $val => $label) : ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($row['status'], $val); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="spcc-dsar-id-status"><strong><?php esc_html_e('Identity check', 'seoprocookieconsent'); ?></strong></label><br />
                    <select id="spcc-dsar-id-status" name="identity_status">
                        <?php foreach (self::identity_labels() as $val => $label) : ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($row['identity_status'], $val); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="spcc-dsar-reason"><strong><?php esc_html_e('Refusal / closure reason (optional)', 'seoprocookieconsent'); ?></strong></label><br />
                    <select id="spcc-dsar-reason" name="outcome_reason">
                        <?php foreach (self::refusal_reasons() as $val => $label) : ?>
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

    /**
     * Output the escaped 4-week SLA deadline badge.
     *
     * @param array<string,mixed> $row Hydrated row.
     */
    private static function echo_deadline_badge(array $row) {
        if ('unverified' === $row['status']) {
            esc_html_e('Waiting for email verification', 'seoprocookieconsent');
            return;
        }
        if (in_array($row['status'], array('completed', 'declined'), true)) {
            $done = (int) $row['completed_at'];
            echo esc_html($done > 0 ? sprintf(/* translators: %s: completion date. */ __('Closed %s', 'seoprocookieconsent'), (string) wp_date(get_option('date_format'), $done)) : __('Closed', 'seoprocookieconsent'));
            return;
        }
        if ('awaiting_id' === $row['status'] && !empty($row['paused_at'])) {
            echo '<span class="spcc-dsar-admin__tag">' . esc_html__('Clock paused (awaiting proof of ID)', 'seoprocookieconsent') . '</span>';
            return;
        }
        $due = (int) $row['due_at'];
        if ($due <= 0) {
            echo esc_html('—');
            return;
        }
        $days_left = (int) floor(($due - time()) / DAY_IN_SECONDS);
        $date      = (string) wp_date(get_option('date_format'), $due);
        if ($days_left < 0) {
            echo '<span class="spcc-dsar-admin__tag spcc-dsar-admin__tag--danger">' . esc_html(sprintf(/* translators: 1: due date, 2: days overdue. */ __('Overdue: %1$s (%2$dd)', 'seoprocookieconsent'), $date, abs($days_left))) . '</span>';
        } elseif ($days_left <= 7) {
            echo '<span class="spcc-dsar-admin__tag spcc-dsar-admin__tag--warn">' . esc_html(sprintf(/* translators: 1: due date, 2: days remaining. */ __('%1$s (%2$dd left)', 'seoprocookieconsent'), $date, $days_left)) . '</span>';
        } else {
            echo esc_html(sprintf(/* translators: 1: due date, 2: days remaining. */ __('%1$s (%2$dd left)', 'seoprocookieconsent'), $date, $days_left));
        }
    }
}
