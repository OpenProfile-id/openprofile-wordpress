<?php
namespace OpenProfile\Cards;

defined( 'ABSPATH' ) || exit;

function settings_url() {
    return admin_url( 'options-general.php?page=openprofile-cards' );
}

function settings_link( $links ) {
    array_unshift( $links, '<a href="' . esc_url( settings_url() ) . '">' . esc_html__( 'Settings', 'openprofile-cards' ) . '</a>' );
    return $links;
}

function menu() {
    $page = add_options_page( 'OpenProfile', 'OpenProfile', 'manage_options', 'openprofile-cards', __NAMESPACE__ . '\settings_page' );
    add_action( 'load-' . $page, function () {
        wp_enqueue_style( 'opcards-card' );
        wp_enqueue_style( 'opcards-settings', plugins_url( 'includes/settings.css', FILE ), array(), VERSION );
        wp_enqueue_script( 'opcards-settings', plugins_url( 'includes/settings.js', FILE ), array( 'wp-api-fetch' ), VERSION, true );
    } );
}

function admin_init() {
    register_setting( 'opcards', OPTION, array( 'type' => 'array', 'sanitize_callback' => __NAMESPACE__ . '\sanitize_options' ) );
}

function sanitize_options( $input ) {
    $input = is_array( $input ) ? $input : array();
    $previous = settings();
    $origin = origin( $input['origin'] ?? '' );
    if ( ! $origin ) {
        add_settings_error( OPTION, 'address', __( 'Enter a public HTTPS server address without a path or port.', 'openprofile-cards' ) );
        $previous['enabled'] = false;
        return $previous;
    }
    $ttl = (int) ( $input['ttl'] ?? 15 );
    $result = array(
        'origin' => $origin, 'enabled' => ! empty( $input['enabled'] ), 'auto' => ! empty( $input['auto'] ),
        'ttl' => in_array( $ttl, array( 5, 15, 60 ), true ) ? $ttl : 15,
        'theme' => in_array( $input['theme'] ?? null, themes(), true ) ? $input['theme'] : 'original',
        'version' => wp_generate_uuid4(),
    );
    foreach ( field_labels() as $key => $unused ) {
        $result[ $key ] = ! empty( $input[ $key ] );
    }
    return $result;
}

function option_check( $key, $label, $cfg ) {
    printf( '<label class="opcs-check"><input type="checkbox" name="%s[%s]" value="1" %s> %s</label>',
        esc_attr( OPTION ), esc_attr( $key ), checked( $cfg[ $key ], true, false ), esc_html( $label ) );
}

function settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $cfg = settings();
    $demo = array(
        'name' => 'Nora Winter', 'role' => 'Lead Product Designer, Studio Morgen',
        'location' => __( 'Cologne, Germany', 'openprofile-cards' ),
        'bio' => __( 'I design digital products and write about the decisions behind them.', 'openprofile-cards' ),
        'source' => 'https://profiles.example/id/per_demo_7b4132e8', 'photo' => '', 'links' => array(
            array( 'label' => 'Studio Morgen', 'url' => 'https://studio.example/' ),
        ),
    );
    ?>
    <div class="wrap opcs">
        <h1>OpenProfile</h1>
        <p class="opcs-intro"><?php esc_html_e( 'Connect once. Keep the same author details across every post.', 'openprofile-cards' ); ?></p>
        <div class="opcs-grid">
        <form action="options.php" method="post" id="opcs-options">
            <?php settings_fields( 'opcards' ); ?>
            <section>
                <h2><?php esc_html_e( 'Connection', 'openprofile-cards' ); ?></h2>
                <label for="opcs-origin"><?php esc_html_e( 'OpenProfile server', 'openprofile-cards' ); ?></label>
                <input required type="url" autocomplete="off" id="opcs-origin" name="opcards_settings[origin]" value="<?php echo esc_attr( $cfg['origin'] ); ?>">
                <p class="description"><?php esc_html_e( 'Use openprofile.id or the HTTPS address of your own instance. Changing servers requires reconnecting existing cards.', 'openprofile-cards' ); ?></p>
                <?php option_check( 'enabled', __( 'Allow WordPress to fetch public profiles and photos from this server.', 'openprofile-cards' ), $cfg ); ?>
                <p class="description"><?php esc_html_e( 'The server receives the requested username or ID and your WordPress server’s IP address. Visitors load cards and images from your site.', 'openprofile-cards' ); ?></p>
                <label for="opcs-ttl"><?php esc_html_e( 'Check for changes on the first visit after', 'openprofile-cards' ); ?></label>
                <select id="opcs-ttl" name="opcards_settings[ttl]">
                    <?php foreach ( array( 5, 15, 60 ) as $minutes ) : ?>
                    <option value="<?php echo (int) $minutes; ?>" <?php selected( $minutes, $cfg['ttl'] ); ?>><?php echo esc_html( sprintf( __( '%d minutes', 'openprofile-cards' ), $minutes ) ); ?></option>
                    <?php endforeach; ?>
                </select>
            </section>
            <section>
                <h2><?php esc_html_e( 'Automatic author box', 'openprofile-cards' ); ?></h2>
                <?php option_check( 'auto', __( 'Show a box below single posts by connected authors.', 'openprofile-cards' ), $cfg ); ?>
                <p class="description"><?php esc_html_e( 'Connect each author under Users → Profile. Posts with a manually inserted card keep their own layout.', 'openprofile-cards' ); ?></p>
                <label for="opcs-theme"><?php esc_html_e( 'Design', 'openprofile-cards' ); ?></label>
                <select id="opcs-theme" name="opcards_settings[theme]">
                    <?php foreach ( themes() as $theme ) : ?>
                    <option value="<?php echo esc_attr( $theme ); ?>" <?php selected( $theme, $cfg['theme'] ); ?>><?php echo esc_html( ucfirst( $theme ) ); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="opcs-switches">
                <?php foreach ( field_labels() as $key => $label ) { option_check( $key, $label, $cfg ); } ?>
                </div>
            </section>
            <?php submit_button(); ?>
            <p class="description"><?php esc_html_e( 'Saving invalidates the card cache. If you also use a page cache, clear it separately.', 'openprofile-cards' ); ?></p>
        </form>
        <div class="opcs-aside">
            <section>
                <h2><?php esc_html_e( 'Author box preview', 'openprofile-cards' ); ?></h2>
                <p class="description"><?php esc_html_e( 'Local example with fictional details. No connection needed.', 'openprofile-cards' ); ?></p>
                <div id="opcs-demo" inert><?php echo card( $demo, array_fill_keys( array_keys( field_labels() ), true ) ); ?></div>
            </section>
            <section>
                <h2><?php esc_html_e( 'Add your first card', 'openprofile-cards' ); ?></h2>
                <p><?php esc_html_e( 'Save the connection, then insert the OpenProfile block in a post or page. Enter a username, ID or profile link and choose Connect.', 'openprofile-cards' ); ?></p>
                <p><a href="<?php echo esc_url( admin_url( 'profile.php#opcards-author' ) ); ?>"><?php esc_html_e( 'Connect my author profile', 'openprofile-cards' ); ?> →</a></p>
                <p><?php esc_html_e( 'You can also use a shortcode in the classic editor.', 'openprofile-cards' ); ?></p>
                <code>[openprofile profile="poolie"]</code>
                <?php if ( $cfg['enabled'] ) : ?>
                    <hr>
                    <form id="opcs-lookup">
                        <label for="opcs-check"><?php esc_html_e( 'Test a public profile with the saved connection', 'openprofile-cards' ); ?></label>
                        <div class="opcs-row"><input required type="text" id="opcs-check" maxlength="400" placeholder="poolie">
                        <button class="button" type="submit"><?php esc_html_e( 'Test', 'openprofile-cards' ); ?></button></div>
                        <div id="opcs-result" aria-live="polite"></div>
                    </form>
                <?php endif; ?>
            </section>
        </div></div>
    </div>
    <?php
}

function user_fields( $user ) {
    if ( ! current_user_can( 'edit_user', $user->ID ) ) {
        return;
    }
    $current = author_source( $user->ID );
    if ( ! $current && ( ! settings()['enabled'] || ( ! user_can( $user, 'edit_posts' ) && ! user_can( $user, 'edit_pages' ) ) ) ) {
        return;
    }
    wp_nonce_field( 'opcards_user_' . $user->ID, 'opcards_nonce', false );
    ?>
    <h2 id="opcards-author">OpenProfile</h2>
    <table class="form-table" role="presentation"><tr>
        <th><label for="opcards-input"><?php esc_html_e( 'Public profile', 'openprofile-cards' ); ?></label></th>
        <td>
            <input id="opcards-input" class="regular-text" type="text" name="opcards_input" maxlength="400" value="<?php echo esc_attr( $current ); ?>" placeholder="poolie">
            <p class="description"><?php esc_html_e( 'Enter a username, ID or profile URL. Saving connects the permanent ID. Clear the field to disconnect.', 'openprofile-cards' ); ?></p>
            <?php if ( $current ) : ?>
                <p><code><?php echo esc_html( '[openprofile profile="' . $current . '"]' ); ?></code></p>
            <?php endif; ?>
        </td>
    </tr></table>
    <?php
}

function validate_user( $errors, $update, $user ) {
    if ( ! $update || empty( $user->ID ) || ! isset( $_POST['opcards_input'], $_POST['opcards_nonce'] )
        || ! is_string( $_POST['opcards_input'] ) || ! is_string( $_POST['opcards_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['opcards_nonce'] ) ), 'opcards_user_' . $user->ID )
        || ! current_user_can( 'edit_user', $user->ID ) ) {
        return;
    }
    $input = trim( wp_unslash( $_POST['opcards_input'] ) );
    if ( $input === author_source( $user->ID ) ) {
        return;
    }
    if ( '' !== $input ) {
        $data = fetch( $input, true );
        if ( is_wp_error( $data ) ) {
            $errors->add( 'opcards', 'OpenProfile — ' . $data->get_error_message() );
            return;
        }
        $input = $data['source'];
    }
    // A profile update in core may still fail. Commit only from profile_update.
    $GLOBALS['opcards_pending_user'][ $user->ID ] = $input;
}

function save_user( $user_id ) {
    if ( ! isset( $GLOBALS['opcards_pending_user'][ $user_id ] ) ) {
        return;
    }
    $value = $GLOBALS['opcards_pending_user'][ $user_id ];
    unset( $GLOBALS['opcards_pending_user'][ $user_id ] );
    if ( '' === $value ) {
        delete_user_option( $user_id, 'opcards_source' );
    } else {
        update_user_option( $user_id, 'opcards_source', $value );
    }
}

function routes() {
    register_rest_route( 'openprofile-cards/v1', '/preview', array(
        'methods' => 'POST', 'callback' => __NAMESPACE__ . '\preview',
        'permission_callback' => function () {
            return current_user_can( 'edit_posts' ) || current_user_can( 'edit_pages' ) || current_user_can( 'manage_options' );
        },
        'args' => array(
            'input' => array( 'type' => 'string', 'default' => '', 'maxLength' => 400 ),
            'options' => array( 'type' => 'object', 'default' => array() ),
            'post' => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 ),
            'refresh' => array( 'type' => 'boolean', 'default' => false ),
        ),
    ) );
}

function preview( $request ) {
    $input = $request['input'];
    if ( $request['post'] ) {
        if ( ! current_user_can( 'edit_post', $request['post'] ) ) {
            return new \WP_Error( 'opcards_denied', __( 'You cannot edit this post.', 'openprofile-cards' ), array( 'status' => 403 ) );
        }
        $input = author_source( (int) get_post_field( 'post_author', $request['post'] ) );
        if ( ! $input ) {
            return new \WP_Error( 'opcards_author', __( 'Connect the post author under Users → Profile first.', 'openprofile-cards' ), array( 'status' => 400 ) );
        }
    }
    $data = fetch( $input, $request['refresh'] );
    if ( is_wp_error( $data ) ) {
        return $data;
    }
    return rest_ensure_response( array( 'source' => $data['source'], 'html' => card( $data, $request['options'] ) ) );
}
