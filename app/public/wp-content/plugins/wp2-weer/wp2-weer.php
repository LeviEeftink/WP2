<?php
/**
 * Plugin Name: WP2 Weer
 * Description: Actueel weer en verwachtingen van Open-Meteo via instelbare shortcodes.
 * Version: 1.0.0
 * Author: Levi Eeftink
 * Author URI: https://github.com/LeviEeftink
 * Plugin URI: https://github.com/LeviEeftink/WP2
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp2-weer
 */

defined('ABSPATH') || exit;

define('WP2_WEER_VERSION', '1.0.0');
define('WP2_WEER_FILE', __FILE__);

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/shortcodes.php';

// Instellingen blijven bij deactiveren bewaard; verwijderen ruimt ze op.
register_activation_hook(__FILE__, 'wp2_weer_activate');
function wp2_weer_activate() {
    add_option('wp2_weer_options', wp2_weer_defaults());
}

add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'wp2_weer_settings_link');
function wp2_weer_settings_link($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=wp2-weer')) . '">Instellingen</a>');
    return $links;
}
