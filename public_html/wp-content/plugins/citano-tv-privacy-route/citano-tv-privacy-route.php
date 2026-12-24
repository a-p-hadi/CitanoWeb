<?php
/**
 * Plugin Name: Citano TV Privacy Route
 * Description: Serve the TV privacy page on its public path with plain WordPress permalinks.
 * Version: 1.0.0
 */

defined( 'ABSPATH' ) || exit;

function citano_tv_privacy_route( $enabled ) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    $file = get_home_path() . '.htaccess';
    $rules = $enabled ? array(
        '<IfModule mod_rewrite.c>',
        'RewriteEngine On',
        'RewriteRule ^privacy-policy/citanotv/?$ index.php?pagename=privacy-policy/citanotv [L]',
        '</IfModule>',
    ) : array();
    if ( ! insert_with_markers( $file, 'Citano TV Privacy', $rules ) ) {
        wp_die( 'Unable to update the Citano TV privacy route.' );
    }
}

register_activation_hook( __FILE__, static function () {
    $page = get_page_by_path( 'privacy-policy/citanotv' );
    if ( ! $page || 'publish' !== $page->post_status ) {
        wp_die( 'Publish the Citano TV privacy page first.' );
    }
    citano_tv_privacy_route( true );
} );

register_deactivation_hook( __FILE__, static function () {
    citano_tv_privacy_route( false );
} );
