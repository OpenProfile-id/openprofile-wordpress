<?php
/** Remove only data owned by this plugin. Post content belongs to the site. */
namespace OpenProfile\Cards;

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

function remove_site_options() {
    global $wpdb;
    delete_option( 'opcards_settings' );
    delete_metadata( 'user', 0, $wpdb->get_blog_prefix() . 'opcards_source', '', true );
    $keys = $wpdb->get_col( $wpdb->prepare(
        "SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
        $wpdb->esc_like( 'opcards_pin_' ) . '%',
        $wpdb->esc_like( '_transient_opcards_' ) . '%',
        $wpdb->esc_like( '_transient_timeout_opcards_' ) . '%'
    ) );
    foreach ( $keys as $key ) {
        if ( preg_match( '/^(?:opcards_pin_|_transient_(?:timeout_)?opcards_)[a-f0-9]{32}$/D', $key ) ) {
            delete_option( $key );
        }
    }
}

if ( is_multisite() ) {
    foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site ) {
        switch_to_blog( $site );
        remove_site_options();
        restore_current_blog();
    }
} else {
    remove_site_options();
}
