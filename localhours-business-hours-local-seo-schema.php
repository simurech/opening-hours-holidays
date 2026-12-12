<?php
/**
 * Plugin Name:       LocalHours – Business Hours & Local SEO Schema
 * Plugin URI:        https://pulacha-labs.ch/en/plugins/localhours/
 * Description:       Manage regular opening hours and holiday exceptions, display them via shortcodes and add schema.org structured data for local SEO.
 * Version:           3.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Pulacha Labs
 * Author URI:        https://pulacha-labs.ch/en/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       localhours-business-hours-local-seo-schema
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('OHHOL_VERSION', '3.0.0');
define('OHHOL_PATH', plugin_dir_path(__FILE__));
define('OHHOL_URL', plugin_dir_url(__FILE__));

require_once OHHOL_PATH . 'includes/settings.php';
require_once OHHOL_PATH . 'includes/holidays.php';
require_once OHHOL_PATH . 'includes/shortcodes.php';
require_once OHHOL_PATH . 'includes/schema.php';
require_once OHHOL_PATH . 'includes/csv.php';
require_once OHHOL_PATH . 'includes/block.php';

/**
 * Admin assets (settings page only).
 */
function ohhol_admin_assets($hook): void {
    if ($hook !== 'toplevel_page_ohhol-settings') {
        return;
    }

    wp_enqueue_style('ohhol-admin', OHHOL_URL . 'admin/admin.css', [], OHHOL_VERSION);
    wp_enqueue_script('ohhol-admin', OHHOL_URL . 'admin/admin.js', ['jquery'], OHHOL_VERSION, true);
    wp_localize_script('ohhol-admin', 'ohholAdmin', [
        'statusClosed'    => __('Closed', 'localhours-business-hours-local-seo-schema'),
        'statusModified'  => __('Modified hours', 'localhours-business-hours-local-seo-schema'),
        'notePlaceholder' => __('e.g. Public holiday', 'localhours-business-hours-local-seo-schema'),
        'removeLabel'     => __('Remove entry', 'localhours-business-hours-local-seo-schema'),
        'nextDay'         => __('Ends on the following day', 'localhours-business-hours-local-seo-schema'),
        'fromLabel'       => __('From', 'localhours-business-hours-local-seo-schema'),
        'toLabel'         => __('To (optional)', 'localhours-business-hours-local-seo-schema'),
        'yearlyLabel'     => __('Every year', 'localhours-business-hours-local-seo-schema'),
    ]);
}
add_action('admin_enqueue_scripts', 'ohhol_admin_assets');
