<?php
/**
 * Shared labels, SLA deadline badge and list screen view for Tools → Personal
 * Data Requests.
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

final class SEOProCookieConsent_Data_Requests_List_View {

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
            ''                       => __('— None / standard completion —', 'seoprocookieconsent'),
            'unverified_identity'    => __('Identity not verified', 'seoprocookieconsent'),
            'no_authority'           => __('Third-party authority not provided', 'seoprocookieconsent'),
            'no_personal_data'       => __('No personal data held / business data only', 'seoprocookieconsent'),
            'statutory_exemption'    => __('Legal / statutory retention obligation applies', 'seoprocookieconsent'),
            'unfounded_or_excessive' => __('Manifestly unfounded, excessive or fabricated notice', 'seoprocookieconsent'),
            'withdrawn'              => __('Withdrawn by requester', 'seoprocookieconsent'),
        );
    }

    /**
     * Render the paged requests list screen.
     *
     * @param string $status Active status filter.
     * @param int    $paged  Current page number.
     */
    public static function render_list($status, $paged) {
        $counts = SEOProCookieConsent_Data_Request_Lifecycle::counts();
        $list   = SEOProCookieConsent_Data_Request_Lifecycle::list_page($status, $paged, 25);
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
        self::render_health_bar();
        self::render_filters($status, $counts, $base);
        self::render_table($list['rows'], $base);
        self::render_pagination($list['total'], $paged, $status, $base);
    }

    /** Render Turnstile spam protection status and retention cleanup cron health bar. */
    private static function render_health_bar() {
        $health    = SEOProCookieConsent_Data_Request_Lifecycle::cron_health();
        $turnstile = SEOProCookieConsent_Data_Request_Turnstile::config();
        $fmt       = get_option('date_format') . ' ' . get_option('time_format');
        $next_str  = $health['next_run'] > 0 ? (string) wp_date($fmt, $health['next_run']) : __('Not scheduled', 'seoprocookieconsent');
        $last      = $health['last'];
        $last_str  = is_array($last)
            ? sprintf(
                /* translators: 1: date/time, 2: expired deleted, 3: scrubbed, 4: logs deleted. */
                __('%1$s (%2$d expired, %3$d scrubbed, %4$d logs removed)', 'seoprocookieconsent'),
                (string) wp_date($fmt, $last['time']),
                $last['expired'],
                $last['scrubbed'],
                $last['deleted_logs']
            )
            : __('Not yet run', 'seoprocookieconsent');
        $ts_str = '' !== $turnstile['site_key']
            ? sprintf(/* translators: %s: source plugin. */ __('Active (%s)', 'seoprocookieconsent'), SEOProCookieConsent_Data_Request_Turnstile::source_label($turnstile['source']))
            : __('Not configured', 'seoprocookieconsent');
        ?>
        <div class="spcc-dsar-admin__health">
            <div>
                <strong><?php esc_html_e('Turnstile spam protection:', 'seoprocookieconsent'); ?></strong>
                <span class="spcc-dsar-admin__tag<?php echo '' === $turnstile['site_key'] ? ' spcc-dsar-admin__tag--warn' : ''; ?>"><?php echo esc_html($ts_str); ?></span>
                &nbsp;·&nbsp;
                <strong><?php esc_html_e('Next retention cleanup:', 'seoprocookieconsent'); ?></strong>
                <?php if ($health['overdue']) : ?>
                    <span class="spcc-dsar-admin__tag spcc-dsar-admin__tag--danger"><?php echo esc_html(sprintf(/* translators: %s: overdue schedule date. */ __('Overdue (%s) — check WP-Cron', 'seoprocookieconsent'), $next_str)); ?></span>
                <?php else : ?>
                    <span><?php echo esc_html($next_str); ?></span>
                <?php endif; ?>
                &nbsp;·&nbsp;
                <strong><?php esc_html_e('Last cleanup:', 'seoprocookieconsent'); ?></strong>
                <span><?php echo esc_html($last_str); ?></span>
            </div>
            <?php if (SEOProCookieConsent_Data_Request_Store::ready()) : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="<?php echo esc_attr(SEOProCookieConsent_Data_Requests_Page::ACTION); ?>" />
                    <input type="hidden" name="operation" value="run_cleanup" />
                    <?php wp_nonce_field(SEOProCookieConsent_Data_Requests_Page::ACTION); ?>
                    <button type="submit" class="button button-small"><?php esc_html_e('Run retention cleanup now', 'seoprocookieconsent'); ?></button>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Output the escaped 4-week SLA deadline badge.
     *
     * @param array<string,mixed> $row Hydrated row.
     */
    public static function echo_deadline_badge(array $row) {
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
}
