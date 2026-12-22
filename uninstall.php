<?php
/**
 * Remove SEO Pro Cookie Consent's settings and caches on uninstall (every site on
 * multisite). Add every option, post meta, user meta, transient, cron hook
 * and file a feature stores (STANDARDS.md → Structure).
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 * SPDX-FileCopyrightText: 2026 Marcus Quinn
 * Additional terms (GPL-3.0 section 7(b)): ATTRIBUTION.txt
 * Provenance: wpas-647035161c3dc0ef. Copies, even of part, keep these lines.
 *
 * @package SEOProCookieConsent
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Delete the plugin's options and transients for the current site.
 */
function seoprocookieconsent_uninstall_site() {
    global $wpdb;

    delete_option('seoprocookieconsent_options');
    delete_option('seoprocookieconsent_options_lock');
    delete_option('seoprocookieconsent_db_version');
    delete_option('seoprocookieconsent_network_seen');
    // The network option's save lock (main site only), if a save stopped.
    delete_option('seoprocookieconsent_network_lock');
    // Services and hosts Cookie consent found on the site's pages.
    delete_option('seoprocookieconsent_seen');
    // Only our import history/configuration; never run source cleanup on uninstall.
    delete_option('seoprocookieconsent_imports');
    delete_option('seoprocookieconsent_migrate');
    delete_option('seoprocookieconsent_import_lock');
    // What the Move here notices last found (SEOProCookieConsent_Migrate::FOUND).
    delete_option('seoprocookieconsent_migrate_found');
    wp_clear_scheduled_hook('seoprocookieconsent_migrate_refresh');
    delete_option('seoprocookieconsent_records_schema');
    wp_clear_scheduled_hook('seoprocookieconsent_records_cleanup');
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- remove only this site's own table on uninstall.
    $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'seoprocookieconsent_records'));
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- remove only this site's private presentation archive.
    $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'seoprocookieconsent_snapshots'));

    delete_option('seoprocookieconsent_data_requests_schema');
    wp_clear_scheduled_hook('seoprocookieconsent_data_requests_cleanup');
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- remove only this site's personal data request table on uninstall.
    $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'seoprocookieconsent_data_requests'));

    wp_unschedule_hook('seoprocookieconsent_thumbnail');
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off removal of indexed, non-autoloaded thumbnail cache options.
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('seoprocookieconsent_thumbnail_') . '%'));
    $upload = wp_upload_dir(null, false);
    $dir    = $upload['basedir'] . '/seoprocookieconsent-thumbnails';
    foreach (glob($dir . '/*.jpg') ?: array() as $file) {
        wp_delete_file($file);
    }
    if (is_dir($dir)) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- remove only our now-empty cache directory.
        rmdir($dir);
    }

    $patterns = array('_transient_seoprocookieconsent_', '_transient_timeout_seoprocookieconsent_');
    foreach ($patterns as $pattern) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off cleanup of our transients.
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like($pattern) . '%'));
    }
}

if (is_multisite()) {
    foreach (get_sites(array('fields' => 'ids', 'number' => 0)) as $seoprocookieconsent_site_id) {
        switch_to_blog($seoprocookieconsent_site_id);
        seoprocookieconsent_uninstall_site();
        restore_current_blog();
    }
    // The network screen's settings (SEOProCookieConsent_Network_Settings).
    delete_site_option('seoprocookieconsent_network');
} else {
    seoprocookieconsent_uninstall_site();
}

// Hidden "SEO Pro Cookie Consent can do the job of these plugins" lines.
delete_metadata('user', 0, 'seoprocookieconsent_replaced_plugins_hidden', '', true);
// Hidden Move here steps (SEOProCookieConsent_Migrate_Notices::HIDDEN).
delete_metadata('user', 0, 'seoprocookieconsent_migrate_hidden', '', true);

require_once __DIR__ . '/admin/includes/class-admin-theme.php';
SEOProCookieConsent_Admin_Theme::uninstall();

// Latest GitHub releases (the shared GitHub updater). Only a cache: another
// plugin's copy asks again.
delete_site_transient('wpallstars_github_releases');
