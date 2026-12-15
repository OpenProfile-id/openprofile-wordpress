<?php
/**
 * Plugin Name: OpenProfile Cards
 * Plugin URI: https://openprofile.id/
 * Description: Show current public OpenProfile details in a block, a shortcode or an automatic author box.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: OpenProfile
 * Text Domain: openprofile-cards
 * Domain Path: /languages
 * Update URI: https://openprofile.id/
 */

namespace OpenProfile\Cards;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.0.0';
const FILE = __FILE__;
const OPTION = 'opcards_settings';
const DEFAULT_ORIGIN = 'https://openprofile.id';

require_once __DIR__ . '/includes/client.php';
require_once __DIR__ . '/includes/display.php';
require_once __DIR__ . '/includes/admin.php';

add_action( 'init', __NAMESPACE__ . '\register' );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\front_styles' );
add_action( 'rest_api_init', __NAMESPACE__ . '\routes' );
add_action( 'admin_menu', __NAMESPACE__ . '\menu' );
add_action( 'admin_init', __NAMESPACE__ . '\admin_init' );
add_filter( 'plugin_action_links_' . plugin_basename( FILE ), __NAMESPACE__ . '\settings_link' );
add_filter( 'the_content', __NAMESPACE__ . '\automatic_author', 20 );
add_action( 'show_user_profile', __NAMESPACE__ . '\user_fields' );
add_action( 'edit_user_profile', __NAMESPACE__ . '\user_fields' );
add_action( 'user_profile_update_errors', __NAMESPACE__ . '\validate_user', 10, 3 );
add_action( 'profile_update', __NAMESPACE__ . '\save_user' );

function settings() {
    $values = get_option( OPTION, array() );
    return wp_parse_args( is_array( $values ) ? $values : array(), array(
        'origin' => DEFAULT_ORIGIN, 'enabled' => false, 'auto' => false,
        'theme' => 'original', 'version' => '1', 'ttl' => 15,
        'photo' => true, 'role' => true, 'location' => true, 'bio' => true,
        'profileLink' => false, 'vcard' => false, 'links' => false,
    ) );
}

function register() {
    load_plugin_textdomain( 'openprofile-cards', false, dirname( plugin_basename( FILE ) ) . '/languages' );
    wp_register_style( 'opcards-card', plugins_url( 'block/card.css', FILE ), array(), VERSION );
    wp_register_style( 'opcards-editor', plugins_url( 'block/editor.css', FILE ), array( 'opcards-card' ), VERSION );
    wp_register_script( 'opcards-editor', plugins_url( 'block/editor.js', FILE ),
        array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-api-fetch', 'wp-i18n' ), VERSION, true );
    wp_set_script_translations( 'opcards-editor', 'openprofile-cards', __DIR__ . '/languages' );
    $cfg = settings();
    wp_localize_script( 'opcards-editor', 'opCardsConfig', array(
        'enabled' => (int) $cfg['enabled'], 'origin' => $cfg['origin'],
        'settings' => current_user_can( 'manage_options' ) ? settings_url() : '',
        'themes' => themes(), 'fields' => field_labels(),
        'attributes' => json_decode( file_get_contents( __DIR__ . '/block/block.json' ), true )['attributes'],
    ) );
    register_block_type( __DIR__ . '/block', array( 'render_callback' => __NAMESPACE__ . '\render_block' ) );
    add_shortcode( 'openprofile', __NAMESPACE__ . '\shortcode' );
}

function front_styles() {
    // Shortcodes and author boxes can also appear outside block content.
    if ( settings()['enabled'] ) {
        wp_enqueue_style( 'opcards-card' );
    }
}
