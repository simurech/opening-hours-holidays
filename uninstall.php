<?php
/**
 * Uninstall: remove all plugin data (on every site of a multisite network).
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Delete the plugin's options on the current site.
 */
function localhours_uninstall_site(): void {
    $options = [
        'localhours_hours',
        'localhours_holidays',
        'localhours_options',
        'localhours_design',
    ];
    foreach ($options as $option) {
        delete_option($option);
    }
}

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $localhours_site_id) {
        switch_to_blog($localhours_site_id);
        localhours_uninstall_site();
        restore_current_blog();
    }
} else {
    localhours_uninstall_site();
}
