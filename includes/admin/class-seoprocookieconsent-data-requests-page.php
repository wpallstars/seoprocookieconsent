<?php
/**
 * Admin screen under Tools → Personal Data Requests: verification checklist,
 * anti-spoofing safeguards, SLA countdown with identity-check pauses, site
 * records lookup, Consent ID link and WordPress Core Export/Erase bridge.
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

final class SEOProCookieConsent_Data_Requests_Page {

    const PAGE = 'seoprocookieconsent-requests';
    const ACTION = 'seoprocookieconsent_data_request_action';
    const NOTICE_ARG = 'spcc_dsar_msg';

    /** Registered screen hook suffix. @var string */
    private static $hook = '';

    /** Register admin menu, theme screen hook and POST handler. */
    public static function boot() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'), 15);
        add_filter('seoprocookieconsent_admin_theme_screens', array(__CLASS__, 'theme_screens'));
        add_filter('removable_query_args', array(__CLASS__, 'removable_args'));
        add_action('admin_post_' . self::ACTION, array(__CLASS__, 'handle_post'));
    }

    /** Add Tools → Personal Data Requests (site admin only). */
    public static function menu() {
        if (is_network_admin()) {
            return;
        }
        $active      = SEOProCookieConsent_Data_Request_Store::active_count();
        $menu_title  = __('Personal Data Requests', 'seoprocookieconsent');
        if ($active > 0) {
            $menu_title .= ' <span class="awaiting-mod">' . (int) $active . '</span>';
        }
        self::$hook = (string) add_management_page(
            __('Personal Data Requests', 'seoprocookieconsent'),
            $menu_title,
            'manage_options',
            self::PAGE,
            array(__CLASS__, 'render')
        );
    }

    /**
     * Join the shared Light / Dark / System admin colour mode before head paint.
     *
     * @param string[] $screens Registered screen hooks.
     * @return string[]
     */
    public static function theme_screens($screens) {
        $screens   = (array) $screens;
        $screens[] = 'tools_page_' . self::PAGE;
        if ('' !== self::$hook) {
            $screens[] = self::$hook;
        }
        return array_values(array_unique($screens));
    }

    /**
     * Enqueue the shared plugin header stylesheet on our screen only.
     *
     * @param string $hook Current admin screen hook.
     */
    public static function enqueue($hook) {
        if ($hook !== self::$hook && 'tools_page_' . self::PAGE !== $hook) {
            return;
        }
        SEOProCookieConsent_Admin_Manager::enqueue_header();
        $css = 'assets/css/data-requests-admin.css';
        wp_enqueue_style(
            'seoprocookieconsent-data-requests-admin',
            SEOProCookieConsent::asset_url($css),
            array('seoprocookieconsent-header'),
            SEOProCookieConsent_Setup::asset_version($css)
        );
    }

    /**
     * Remove one-shot notice query arg after redirect.
     *
     * @param string[] $args Removable args.
     * @return string[]
     */
    public static function removable_args($args) {
        $args[] = self::NOTICE_ARG;
        return $args;
    }

    /**
     * Handle POST workflow actions on a request.
     */
    public static function handle_post() {
        if (!current_user_can('manage_options') || is_network_admin()) {
            wp_die(esc_html__('You cannot manage personal data requests.', 'seoprocookieconsent'), '', array('response' => 403));
        }
        check_admin_referer(self::ACTION);

        $id   = isset($_POST['request_id']) ? absint($_POST['request_id']) : 0;
        $op   = isset($_POST['operation']) ? sanitize_key(wp_unslash($_POST['operation'])) : '';
        $row  = SEOProCookieConsent_Data_Request_Store::get($id);
        $user = wp_get_current_user();
        $who  = $user instanceof WP_User && '' !== $user->user_login ? $user->user_login : 'admin';

        if (!$row) {
            self::redirect(array(self::NOTICE_ARG => 'not_found'));
            return;
        }

        if ('request_id' === $op) {
            $custom = isset($_POST['id_message']) ? sanitize_textarea_field(wp_unslash($_POST['id_message'])) : '';
            $sent   = self::send_identity_request_email($row, $custom);
            SEOProCookieConsent_Data_Request_Store::update(
                $id,
                array(
                    'status'          => 'awaiting_id',
                    'identity_status' => 'proof_requested',
                    'event'           => 'proof_requested',
                    'note'            => $sent
                        ? __('Sent additional proof of identity request email; 4-week clock paused.', 'seoprocookieconsent')
                        : __('Marked awaiting proof of identity (email failed to send); 4-week clock paused.', 'seoprocookieconsent'),
                ),
                $who
            );
            self::redirect(array('request' => $id, self::NOTICE_ARG => $sent ? 'id_requested' : 'mail_failed'));
        }

        if ('resume_verified' === $op) {
            SEOProCookieConsent_Data_Request_Store::update(
                $id,
                array(
                    'status'          => 'in_progress',
                    'identity_status' => 'proof_verified',
                    'event'           => 'proof_verified',
                    'note'            => __('Identity and authority verified; statutory clock resumed.', 'seoprocookieconsent'),
                ),
                $who
            );
            self::redirect(array('request' => $id, self::NOTICE_ARG => 'proof_verified'));
        }

        if ('wp_export' === $op) {
            $res = SEOProCookieConsent_Data_Request_Store::create_wp_core_request($id, 'export_personal_data', $who);
            self::redirect(array('request' => $id, self::NOTICE_ARG => is_wp_error($res) ? 'wp_error' : 'wp_export_created'));
        }

        if ('wp_erase' === $op) {
            if (empty($_POST['confirm_verified_erase'])) {
                self::redirect(array('request' => $id, self::NOTICE_ARG => 'confirm_erase_required'));
            }
            $res = SEOProCookieConsent_Data_Request_Store::create_wp_core_request($id, 'remove_personal_data', $who);
            self::redirect(array('request' => $id, self::NOTICE_ARG => is_wp_error($res) ? 'wp_error' : 'wp_erase_created'));
        }

        if ('update' === $op) {
            $status      = isset($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : (string) $row['status'];
            $id_status   = isset($_POST['identity_status']) ? sanitize_key(wp_unslash($_POST['identity_status'])) : (string) $row['identity_status'];
            $reason      = isset($_POST['outcome_reason']) ? sanitize_key(wp_unslash($_POST['outcome_reason'])) : '';
            $extend_days = isset($_POST['extend_days']) ? absint($_POST['extend_days']) : 0;
            $note        = isset($_POST['admin_note']) ? sanitize_textarea_field(wp_unslash($_POST['admin_note'])) : '';
            $send_reply  = !empty($_POST['send_reply']);

            $updated = SEOProCookieConsent_Data_Request_Store::update(
                $id,
                array(
                    'status'          => $status,
                    'identity_status' => $id_status,
                    'outcome_reason'  => $reason,
                    'extend_days'     => $extend_days,
                    'note'            => $note,
                    'event'           => $extend_days > 0 ? 'extended' : ('status_' . $status),
                ),
                $who
            );
            if (!is_wp_error($updated) && $send_reply && '' !== $note) {
                self::send_outcome_email($updated, $note);
            }
            self::redirect(array('request' => $id, self::NOTICE_ARG => is_wp_error($updated) ? 'update_failed' : 'updated'));
        }

        self::redirect(array('request' => $id));
    }

    /** Render either the single-request workflow detail or the paged list screen. */
    public static function render() {
        if (!current_user_can('manage_options') || is_network_admin()) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation parameters.
        $request_id = isset($_GET['request']) ? absint($_GET['request']) : 0;
        ?>
        <div class="wrap spcc-wrap">
            <?php SEOProCookieConsent_Admin_Manager::render_header(); ?>
            <hr class="wp-header-end" />
            <div class="spcc-main spcc-main--wide">
                <?php self::render_notice(); ?>
                <?php
                if ($request_id > 0) {
                    self::render_detail($request_id);
                } else {
                    self::render_list();
                }
                ?>
            </div>
        </div>
        <?php
    }

    /** Render the paged list of requests. */
    private static function render_list() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter and page number.
        $status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : 'all';
        if ('all' !== $status && !in_array($status, SEOProCookieConsent_Data_Request_Store::STATUSES, true)) {
            $status = 'all';
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page number.
        $paged  = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $counts = SEOProCookieConsent_Data_Request_Store::counts();
        $list   = SEOProCookieConsent_Data_Request_Store::list_page($status, $paged, 25);
        $base   = admin_url('tools.php?page=' . self::PAGE);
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

        <nav aria-label="<?php esc_attr_e('Filter requests by status', 'seoprocookieconsent'); ?>">
            <ul class="spcc-dsar-admin__filters">
                <?php
                $labels = self::status_labels();
                $views  = array_merge(array('all' => __('All', 'seoprocookieconsent')), $labels);
                foreach ($views as $key => $label) {
                    $url     = 'all' === $key ? $base : add_query_arg('status', $key, $base);
                    $classes = 'spcc-dsar-admin__filter' . ($status === $key ? ' spcc-dsar-admin__filter--current' : '');
                    $current = $status === $key ? ' aria-current="page"' : '';
                    printf(
                        '<li><a href="%1$s" class="%2$s"%3$s>%4$s <span class="spcc-dsar-admin__count">(%5$d)</span></a></li>',
                        esc_url($url),
                        esc_attr($classes),
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute string.
                        $current,
                        esc_html($label),
                        (int) ($counts[$key] ?? 0)
                    );
                }
                ?>
            </ul>
        </nav>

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
                    <?php if (empty($list['rows'])) : ?>
                        <tr><td colspan="7"><?php esc_html_e('No personal data requests found.', 'seoprocookieconsent'); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ($list['rows'] as $row) : ?>
                            <?php $detail_url = add_query_arg('request', (int) $row['id'], $base); ?>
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
                                <td><span class="spcc-dsar-admin__tag"><?php echo esc_html(self::status_label((string) $row['status'])); ?></span></td>
                                <td><?php echo esc_html(self::identity_label((string) $row['identity_status'])); ?></td>
                                <td><?php echo wp_kses_post(self::deadline_badge($row)); ?></td>
                                <td><?php echo esc_html((string) wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $row['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php
        $pages = (int) ceil($list['total'] / 25);
        if ($pages > 1) {
            echo '<div class="tablenav"><div class="tablenav-pages">';
            echo wp_kses_post((string) paginate_links(array(
                'base'      => add_query_arg('paged', '%#%', 'all' === $status ? $base : add_query_arg('status', $status, $base)),
                'format'    => '',
                'current'   => $paged,
                'total'     => $pages,
                'prev_text' => '&laquo;',
                'next_text' => '&raquo;',
            )));
            echo '</div></div>';
        }
    }

    /**
     * Render one request's detail, anti-spoofing checklist, site matches, WP
     * core bridge, workflow controls and audit trail.
     *
     * @param int $id Request ID.
     */
    private static function render_detail($id) {
        $row  = SEOProCookieConsent_Data_Request_Store::get($id);
        $base = admin_url('tools.php?page=' . self::PAGE);
        if (!$row) {
            echo '<div class="spcc-panel-note spcc-panel-note--warning"><p>' . esc_html__('Request not found.', 'seoprocookieconsent') . '</p></div>';
            echo '<p><a class="button" href="' . esc_url($base) . '">' . esc_html__('Back to requests', 'seoprocookieconsent') . '</a></p>';
            return;
        }

        $scrubbed    = !empty($row['scrubbed_at']);
        $matches     = $scrubbed ? array() : SEOProCookieConsent_Data_Request_Store::site_matches($row);
        $types       = (array) $row['request_types'];
        $type_labels = SEOProCookieConsent_Data_Request::request_type_options();
        $rel_labels  = SEOProCookieConsent_Data_Request::relationship_options();
        $has_erasure = in_array('erasure', $types, true) || in_array('restriction', $types, true);
        $is_third    = 'other' === $row['on_behalf_of'];
        ?>
        <p><a href="<?php echo esc_url($base); ?>">&larr; <?php esc_html_e('All Personal Data Requests', 'seoprocookieconsent'); ?></a></p>

        <div class="spcc-dsar-admin__head">
            <div>
                <h2><?php echo esc_html((string) $row['reference']); ?> — <?php echo esc_html(self::status_label((string) $row['status'])); ?></h2>
                <p><?php echo wp_kses_post(self::deadline_badge($row)); ?></p>
            </div>
        </div>

        <?php if ($scrubbed) : ?>
            <div class="spcc-dsar-admin__callout">
                <p><?php esc_html_e('Personal details for this completed request have been scrubbed under your retention setting. Only the anonymised statutory compliance record remains.', 'seoprocookieconsent'); ?></p>
            </div>
        <?php else : ?>
            <?php if ($is_third) : ?>
                <div class="spcc-dsar-admin__callout spcc-dsar-admin__callout--warning">
                    <p><strong><?php esc_html_e('Third-party representative request:', 'seoprocookieconsent'); ?></strong> <?php esc_html_e('Do not release, alter or delete another person\'s data (including for a spouse or relative) until you receive signed written authorisation from the data subject and verify identity.', 'seoprocookieconsent'); ?></p>
                </div>
            <?php endif; ?>
            <?php if ($has_erasure) : ?>
                <div class="spcc-dsar-admin__callout spcc-dsar-admin__callout--warning">
                    <p><strong><?php esc_html_e('Anti-spoofing & fabricated takedown safeguard:', 'seoprocookieconsent'); ?></strong> <?php esc_html_e('Confirm the requester owns the personal data before deleting or restricting anything. Watch for grievance or competitor takedown attempts targeting public business listings or another person\'s records. When in doubt, request additional proof of identity first (which pauses the 4-week clock) or decline with a documented reason.', 'seoprocookieconsent'); ?></p>
                </div>
            <?php endif; ?>
            <?php if (0 === (int) ($matches['total_signals'] ?? 0)) : ?>
                <div class="spcc-dsar-admin__callout">
                    <p><strong><?php esc_html_e('No site records matched:', 'seoprocookieconsent'); ?></strong> <?php esc_html_e('No WordPress account, comments, consent records or connected CRM/form/order records matched this email on this site. Check offline systems or confirm whether this request is misdirected or unfounded before acting.', 'seoprocookieconsent'); ?></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="spcc-dsar-admin__grid">
            <div class="spcc-card spcc-dsar-admin__card">
                <h3><?php esc_html_e('Request details', 'seoprocookieconsent'); ?></h3>
                <dl class="spcc-dsar-admin__dl">
                    <dt><?php esc_html_e('On behalf of', 'seoprocookieconsent'); ?></dt>
                    <dd><?php echo $is_third ? esc_html__('Someone else (authorised representative)', 'seoprocookieconsent') : esc_html__('Myself', 'seoprocookieconsent'); ?></dd>
                    <dt><?php esc_html_e('Identity check', 'seoprocookieconsent'); ?></dt>
                    <dd><?php echo esc_html(self::identity_label((string) $row['identity_status'])); ?></dd>
                    <?php if (!$scrubbed) : ?>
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
                    <?php endif; ?>
                    <dt><?php esc_html_e('Requested actions', 'seoprocookieconsent'); ?></dt>
                    <dd>
                        <ul>
                            <?php foreach ($types as $type) : ?>
                                <li><?php echo esc_html($type_labels[$type] ?? (string) $type); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </dd>
                    <?php if (!empty($row['relationships'])) : ?>
                        <dt><?php esc_html_e('Relationships', 'seoprocookieconsent'); ?></dt>
                        <dd>
                            <?php
                            $rels = array();
                            foreach ((array) $row['relationships'] as $rel) {
                                $rels[] = $rel_labels[$rel] ?? (string) $rel;
                            }
                            echo esc_html(implode(', ', $rels));
                            ?>
                        </dd>
                    <?php endif; ?>
                    <?php if (!$scrubbed && '' !== (string) $row['notes']) : ?>
                        <dt><?php esc_html_e('Details from requester', 'seoprocookieconsent'); ?></dt>
                        <dd><div class="spcc-dsar-admin__notes"><?php echo nl2br(esc_html((string) $row['notes'])); ?></div></dd>
                    <?php endif; ?>
                    <?php if ('' !== (string) $row['outcome_reason']) : ?>
                        <dt><?php esc_html_e('Outcome / refusal reason', 'seoprocookieconsent'); ?></dt>
                        <dd><?php echo esc_html(SEOProCookieConsent_Data_Request::refusal_reasons()[$row['outcome_reason']] ?? (string) $row['outcome_reason']); ?></dd>
                    <?php endif; ?>
                </dl>
            </div>

            <?php if (!$scrubbed) : ?>
                <div class="spcc-card spcc-dsar-admin__card">
                    <h3><?php esc_html_e('Site records match (read-only)', 'seoprocookieconsent'); ?></h3>
                    <p class="description"><?php echo esc_html(sprintf(/* translators: %s: target email. */ __('Checked against: %s', 'seoprocookieconsent'), (string) ($matches['target_email'] ?? ''))); ?></p>
                    <ul class="spcc-dsar-admin__matches">
                        <li>
                            <strong><?php esc_html_e('WordPress user:', 'seoprocookieconsent'); ?></strong>
                            <?php if (!empty($matches['user'])) : ?>
                                <?php
                                $u = (array) $matches['user'];
                                printf(
                                    '<a href="%1$s">#%2$d (%3$s)</a> — %4$s',
                                    esc_url(admin_url('user-edit.php?user_id=' . (int) $u['id'])),
                                    (int) $u['id'],
                                    esc_html((string) $u['login']),
                                    esc_html(implode(', ', (array) $u['roles']))
                                );
                                ?>
                            <?php else : ?>
                                <?php esc_html_e('None', 'seoprocookieconsent'); ?>
                            <?php endif; ?>
                        </li>
                        <li><strong><?php esc_html_e('Comments:', 'seoprocookieconsent'); ?></strong> <?php echo (int) ($matches['comments'] ?? 0); ?></li>
                        <?php if (null !== ($matches['woocommerce'] ?? null)) : ?>
                            <li><strong><?php esc_html_e('WooCommerce orders:', 'seoprocookieconsent'); ?></strong> <?php echo (int) $matches['woocommerce']; ?></li>
                        <?php endif; ?>
                        <?php if (null !== ($matches['fluentcrm'] ?? null)) : ?>
                            <li><strong><?php esc_html_e('FluentCRM contact:', 'seoprocookieconsent'); ?></strong> <?php echo esc_html((string) $matches['fluentcrm']); ?></li>
                        <?php endif; ?>
                        <?php if (null !== ($matches['fluentforms'] ?? null)) : ?>
                            <li><strong><?php esc_html_e('Fluent Forms matches:', 'seoprocookieconsent'); ?></strong> <?php echo (int) $matches['fluentforms']; ?></li>
                        <?php endif; ?>
                        <?php if ('' !== (string) $row['consent_id']) : ?>
                            <li>
                                <strong><?php esc_html_e('Consent ID:', 'seoprocookieconsent'); ?></strong>
                                <code><?php echo esc_html((string) $row['consent_id']); ?></code>
                                (<?php echo (int) ($matches['consent_records'] ?? 0); ?>)
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="spcc-dsar-admin__inline-form">
                                    <input type="hidden" name="action" value="seoprocookieconsent_records_lookup" />
                                    <?php wp_nonce_field('seoprocookieconsent_records_lookup', '_wpnonce', false); ?>
                                    <input type="hidden" name="visitor_id" value="<?php echo esc_attr((string) $row['consent_id']); ?>" />
                                    <button type="submit" class="button button-small"><?php esc_html_e('Look up consent history', 'seoprocookieconsent'); ?></button>
                                </form>
                            </li>
                        <?php endif; ?>
                    </ul>

                    <?php if (!empty($matches['wp_requests'])) : ?>
                        <h4><?php esc_html_e('WordPress Core privacy requests for this email', 'seoprocookieconsent'); ?></h4>
                        <ul>
                            <?php foreach ((array) $matches['wp_requests'] as $wp_req) : ?>
                                <li>
                                    #<?php echo (int) $wp_req['ID']; ?> — <?php echo esc_html((string) $wp_req['post_name']); ?> (<?php echo esc_html((string) $wp_req['post_status']); ?>)
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ((bool) SEOProCookieConsent_Settings::get('data_request_wp_core')) : ?>
                        <hr />
                        <h4><?php esc_html_e('WordPress Core Export & Erase', 'seoprocookieconsent'); ?></h4>
                        <p class="description"><?php esc_html_e('Creates a confirmed WordPress privacy request for the target email. You still run the actual export or erasure on WordPress\'s Tools screen.', 'seoprocookieconsent'); ?></p>
                        <div class="spcc-dsar-admin__core-actions">
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>" />
                                <input type="hidden" name="request_id" value="<?php echo (int) $row['id']; ?>" />
                                <input type="hidden" name="operation" value="wp_export" />
                                <?php wp_nonce_field(self::ACTION); ?>
                                <div class="spcc-dsar-admin__action-row">
                                    <button type="submit" class="button"><?php esc_html_e('Create WP Export Request', 'seoprocookieconsent'); ?></button>
                                    <?php if (!empty($row['wp_export_id'])) : ?>
                                        <a href="<?php echo esc_url(admin_url('export-personal-data.php')); ?>"><?php echo esc_html(sprintf(/* translators: %d: request ID. */ __('Open Export (#%d)', 'seoprocookieconsent'), (int) $row['wp_export_id'])); ?></a>
                                    <?php endif; ?>
                                </div>
                            </form>

                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="spcc-dsar-admin__erase-form">
                                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>" />
                                <input type="hidden" name="request_id" value="<?php echo (int) $row['id']; ?>" />
                                <input type="hidden" name="operation" value="wp_erase" />
                                <?php wp_nonce_field(self::ACTION); ?>
                                <p><label><input type="checkbox" name="confirm_verified_erase" value="1" required /> <?php esc_html_e('I verified the requester\'s identity and authority and confirmed this is not a fabricated or third-party takedown.', 'seoprocookieconsent'); ?></label></p>
                                <div class="spcc-dsar-admin__action-row">
                                    <button type="submit" class="button"><?php esc_html_e('Create WP Erase Request', 'seoprocookieconsent'); ?></button>
                                    <?php if (!empty($row['wp_erase_id'])) : ?>
                                        <a href="<?php echo esc_url(admin_url('erase-personal-data.php')); ?>"><?php echo esc_html(sprintf(/* translators: %d: request ID. */ __('Open Erasure (#%d)', 'seoprocookieconsent'), (int) $row['wp_erase_id'])); ?></a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$scrubbed) : ?>
            <div class="spcc-dsar-admin__grid">
                <div class="spcc-card spcc-dsar-admin__card">
                    <h3><?php esc_html_e('Identity verification workflow', 'seoprocookieconsent'); ?></h3>
                    <p class="description"><?php esc_html_e('Where you have reasonable doubt about identity or third-party authority, request proportionate proof. The 4-week clock pauses while awaiting proof and resumes automatically once verified.', 'seoprocookieconsent'); ?></p>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>" />
                        <input type="hidden" name="request_id" value="<?php echo (int) $row['id']; ?>" />
                        <input type="hidden" name="operation" value="request_id" />
                        <?php wp_nonce_field(self::ACTION); ?>
                        <p><label for="spcc-id-msg"><?php esc_html_e('Optional extra instruction in the identity-request email', 'seoprocookieconsent'); ?></label></p>
                        <p><textarea id="spcc-id-msg" name="id_message" rows="3" class="large-text" placeholder="<?php esc_attr_e('For example: reply with an invoice number or signed written authorisation from the data subject.', 'seoprocookieconsent'); ?>"></textarea></p>
                        <p><button type="submit" class="button"><?php esc_html_e('Email proof-of-identity request & pause clock', 'seoprocookieconsent'); ?></button></p>
                    </form>
                    <?php if ('awaiting_id' === $row['status'] || 'proof_requested' === $row['identity_status']) : ?>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>" />
                            <input type="hidden" name="request_id" value="<?php echo (int) $row['id']; ?>" />
                            <input type="hidden" name="operation" value="resume_verified" />
                            <?php wp_nonce_field(self::ACTION); ?>
                            <p><button type="submit" class="button button-primary"><?php esc_html_e('Mark identity verified & resume clock', 'seoprocookieconsent'); ?></button></p>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="spcc-card spcc-dsar-admin__card">
                    <h3><?php esc_html_e('Update status, outcome or extension', 'seoprocookieconsent'); ?></h3>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>" />
                        <input type="hidden" name="request_id" value="<?php echo (int) $row['id']; ?>" />
                        <input type="hidden" name="operation" value="update" />
                        <?php wp_nonce_field(self::ACTION); ?>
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
                                <?php foreach (SEOProCookieConsent_Data_Request::refusal_reasons() as $val => $label) : ?>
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
                        <p>
                            <label><input type="checkbox" name="send_reply" value="1" /> <?php esc_html_e('Email this note to the requester', 'seoprocookieconsent'); ?></label>
                        </p>
                        <p><button type="submit" class="button button-primary"><?php esc_html_e('Save update', 'seoprocookieconsent'); ?></button></p>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="spcc-card spcc-dsar-admin__card">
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
     * Send an email asking for proportionate proof of identity (and signed
     * third-party written authority when applicable).
     *
     * @param array<string,mixed> $row    Request row.
     * @param string              $custom Optional admin note.
     * @return bool
     */
    private static function send_identity_request_email(array $row, $custom) {
        $site    = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Identity verification needed for request %2$s', 'seoprocookieconsent'), $site, (string) $row['reference']);
        $lines   = array(
            /* translators: %s: requester name. */
            sprintf(__('Hello %s,', 'seoprocookieconsent'), (string) $row['requester_name']),
            '',
            sprintf(
                /* translators: 1: request reference, 2: site name. */
                __('To protect personal data before processing your request (%1$s) on %2$s, we need to confirm your identity.', 'seoprocookieconsent'),
                (string) $row['reference'],
                $site
            ),
        );
        if ('other' === $row['on_behalf_of']) {
            $lines[] = __('Because you are acting on behalf of someone else, please also provide signed written authorisation from the data subject confirming you are authorised to make this request (this also applies to spouses and relatives).', 'seoprocookieconsent');
        }
        if ('' !== trim($custom)) {
            $lines[] = '';
            $lines[] = trim($custom);
        } else {
            $lines[] = __('Please reply to this email with proportionate details that confirm your identity and help us locate your records.', 'seoprocookieconsent');
        }
        $lines[] = '';
        $lines[] = __('Our four-week response period is paused while we wait for confirmation and will resume as soon as we receive it.', 'seoprocookieconsent');

        $headers = array('Reply-To: ' . SEOProCookieConsent_Data_Request::notification_email());
        return (bool) wp_mail((string) $row['requester_email'], $subject, implode("\n", $lines), $headers);
    }

    /**
     * Send an admin response / outcome note to the requester.
     *
     * @param array<string,mixed> $row  Updated row.
     * @param string              $note Response message.
     * @return bool
     */
    private static function send_outcome_email(array $row, $note) {
        $site    = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        /* translators: 1: site name, 2: request reference. */
        $subject = sprintf(__('[%1$s] Update on personal data request %2$s', 'seoprocookieconsent'), $site, (string) $row['reference']);
        $lines   = array(
            /* translators: %s: requester name. */
            sprintf(__('Hello %s,', 'seoprocookieconsent'), (string) $row['requester_name']),
            '',
            sprintf(
                /* translators: 1: request reference, 2: status label. */
                __('Status update for your personal data request (%1$s): %2$s.', 'seoprocookieconsent'),
                (string) $row['reference'],
                self::status_label((string) $row['status'])
            ),
            '',
            $note,
        );
        $headers = array('Reply-To: ' . SEOProCookieConsent_Data_Request::notification_email());
        return (bool) wp_mail((string) $row['requester_email'], $subject, implode("\n", $lines), $headers);
    }

    /**
     * Redirect back to Tools → Personal Data Requests.
     *
     * @param array<string,mixed> $args Query arguments.
     */
    private static function redirect(array $args) {
        wp_safe_redirect(add_query_arg(array_merge(array('page' => self::PAGE), $args), admin_url('tools.php')));
        exit;
    }

    /** Render one-shot status notice after redirect. */
    private static function render_notice() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only message code stripped by removable_query_args.
        $code = isset($_GET[self::NOTICE_ARG]) ? sanitize_key(wp_unslash($_GET[self::NOTICE_ARG])) : '';
        if ('' === $code) {
            return;
        }
        $messages = array(
            'updated'                => array('success', __('Request updated.', 'seoprocookieconsent')),
            'id_requested'           => array('success', __('Proof-of-identity email sent and 4-week deadline paused.', 'seoprocookieconsent')),
            'proof_verified'         => array('success', __('Identity marked verified and 4-week deadline resumed.', 'seoprocookieconsent')),
            'wp_export_created'      => array('success', __('WordPress Export Personal Data request created. Run the export under Tools → Export Personal Data.', 'seoprocookieconsent')),
            'wp_erase_created'       => array('success', __('WordPress Erase Personal Data request created. Complete erasure under Tools → Erase Personal Data.', 'seoprocookieconsent')),
            'confirm_erase_required' => array('warning', __('Tick the verification safeguard checkbox before creating a WordPress erasure request.', 'seoprocookieconsent')),
            'wp_error'               => array('warning', __('Could not create the WordPress privacy request (a matching open request may already exist under Tools → Export/Erase Personal Data).', 'seoprocookieconsent')),
            'mail_failed'            => array('warning', __('Status updated, but the email could not be sent. Check your site mail settings.', 'seoprocookieconsent')),
            'update_failed'          => array('warning', __('Could not update this request.', 'seoprocookieconsent')),
            'not_found'              => array('warning', __('Request not found.', 'seoprocookieconsent')),
        );
        if (!isset($messages[$code])) {
            return;
        }
        list($kind, $text) = $messages[$code];
        $class             = 'warning' === $kind ? 'spcc-panel-note spcc-panel-note--warning' : 'spcc-panel-note';
        echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($text) . '</p></div>';
    }

    /**
     * Format the 4-week SLA deadline badge.
     *
     * @param array<string,mixed> $row Hydrated row.
     * @return string Safe HTML.
     */
    private static function deadline_badge(array $row) {
        if ('unverified' === $row['status']) {
            return esc_html__('Waiting for email verification', 'seoprocookieconsent');
        }
        if (in_array($row['status'], array('completed', 'declined'), true)) {
            $done = (int) $row['completed_at'];
            return $done > 0 ? esc_html(sprintf(/* translators: %s: completion date. */ __('Closed %s', 'seoprocookieconsent'), (string) wp_date(get_option('date_format'), $done))) : esc_html__('Closed', 'seoprocookieconsent');
        }
        if ('awaiting_id' === $row['status'] && !empty($row['paused_at'])) {
            return '<span class="spcc-dsar-admin__tag">' . esc_html__('Clock paused (awaiting proof of ID)', 'seoprocookieconsent') . '</span>';
        }
        $due = (int) $row['due_at'];
        if ($due <= 0) {
            return '—';
        }
        $days_left = (int) floor(($due - time()) / DAY_IN_SECONDS);
        $date      = (string) wp_date(get_option('date_format'), $due);
        if ($days_left < 0) {
            return '<span class="spcc-dsar-admin__tag spcc-dsar-admin__tag--danger">' . esc_html(sprintf(/* translators: 1: due date, 2: days overdue. */ __('Overdue: %1$s (%2$dd)', 'seoprocookieconsent'), $date, abs($days_left))) . '</span>';
        }
        if ($days_left <= 7) {
            return '<span class="spcc-dsar-admin__tag spcc-dsar-admin__tag--warn">' . esc_html(sprintf(/* translators: 1: due date, 2: days remaining. */ __('%1$s (%2$dd left)', 'seoprocookieconsent'), $date, $days_left)) . '</span>';
        }
        return esc_html(sprintf(/* translators: 1: due date, 2: days remaining. */ __('%1$s (%2$dd left)', 'seoprocookieconsent'), $date, $days_left));
    }

    /**
     * Status labels.
     *
     * @return array<string,string>
     */
    private static function status_labels() {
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
     * Label for one status key.
     *
     * @param string $status Status key.
     * @return string
     */
    private static function status_label($status) {
        $labels = self::status_labels();
        return $labels[$status] ?? $status;
    }

    /**
     * Identity verification state labels.
     *
     * @return array<string,string>
     */
    private static function identity_labels() {
        return array(
            'unverified'      => __('Unverified', 'seoprocookieconsent'),
            'email_verified'  => __('Email confirmed', 'seoprocookieconsent'),
            'proof_requested' => __('Additional proof requested', 'seoprocookieconsent'),
            'proof_verified'  => __('Identity & authority verified', 'seoprocookieconsent'),
        );
    }

    /**
     * Label for one identity status key.
     *
     * @param string $status Identity key.
     * @return string
     */
    private static function identity_label($status) {
        $labels = self::identity_labels();
        return $labels[$status] ?? $status;
    }
}
