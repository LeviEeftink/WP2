<?php
defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('wp2_weer_options');

// Alleen de eigen transients verwijderen, ook als een objectcache actief is.
global $wpdb;
$prefix = '_transient_wp2_weer_';
$names = $wpdb->get_col($wpdb->prepare(
    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
    $wpdb->esc_like($prefix) . '%'
));
foreach ($names as $name) {
    delete_transient(substr($name, strlen('_transient_')));
}
