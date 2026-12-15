<?php
namespace OpenProfile\Cards;

defined( 'ABSPATH' ) || exit;

function themes() {
    return array( 'original', 'dark', 'paper', 'midnight', 'ocean', 'forest', 'rose', '1337' );
}

function field_labels() {
    return array(
        'photo'       => __( 'Photo or initials', 'openprofile-cards' ),
        'role'        => __( 'Role and company or tagline', 'openprofile-cards' ),
        'location'    => __( 'City and country', 'openprofile-cards' ),
        'bio'         => __( 'Short bio', 'openprofile-cards' ),
        'links'       => __( 'Public links (up to five)', 'openprofile-cards' ),
        'profileLink' => __( 'View profile link', 'openprofile-cards' ),
        'vcard'       => __( 'Save contact link (full public vCard)', 'openprofile-cards' ),
    );
}

function display_options( $args ) {
    $out = array( 'theme' => in_array( $args['theme'] ?? null, themes(), true ) ? $args['theme'] : 'original' );
    foreach ( field_labels() as $key => $unused ) {
        $fallback = in_array( $key, array( 'role', 'location', 'photo', 'bio' ), true );
        $out[ $key ] = filter_var( $args[ $key ] ?? $fallback, FILTER_VALIDATE_BOOLEAN );
    }
    return $out;
}

function author_source( $user_id ) {
    if ( ! $user_id ) { return ''; }
    $value = get_user_option( 'opcards_source', $user_id );
    return is_string( $value ) ? $value : '';
}

function initials( $name ) {
    $letters = '';
    foreach ( array_slice( explode( ' ', $name ), 0, 2 ) as $word ) {
        if ( preg_match( '/^./u', $word, $first ) ) {
            $letters .= $first[0];
        }
    }
    return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $letters, 'UTF-8' ) : strtoupper( $letters );
}

function icon( $type ) {
    $paths = array(
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>',
        'link' => '<path d="M5 19 18 6M6 6h12v12"/>',
        'pin' => '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.6"/>',
    );
    return '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $type ] . '</svg>';
}

function card( $data, $args ) {
    if ( is_wp_error( $data ) ) {
        return '';
    }
    $opt = display_options( $args );
    $photo = $opt['photo'] ? thumbnail( $data ) : '';
    $url = $data['source'];
    ob_start();
    ?>
    <div class="opcards-card opcards-<?php echo esc_attr( $opt['theme'] ); ?>">
        <div class="opcards-identity">
            <?php if ( $opt['photo'] ) : ?>
                <div class="opcards-photo" aria-hidden="true">
                    <?php if ( $photo ) : ?>
                        <img src="data:image/jpeg;base64,<?php echo esc_attr( $photo ); ?>" alt="" width="72" height="72" decoding="async">
                    <?php else : ?>
                        <?php echo esc_html( initials( $data['name'] ) ); ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="opcards-details">
                <strong class="opcards-name"><?php echo esc_html( $data['name'] ); ?></strong>
                <?php if ( $opt['role'] && $data['role'] ) : ?>
                    <span class="opcards-role"><?php echo esc_html( $data['role'] ); ?></span>
                <?php endif; ?>
                <?php if ( $opt['location'] && $data['location'] ) : ?>
                    <span class="opcards-location"><?php echo icon( 'pin' ); ?><?php echo esc_html( $data['location'] ); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ( $opt['bio'] && $data['bio'] ) : ?>
            <div class="opcards-bio"><?php echo esc_html( $data['bio'] ); ?></div>
        <?php endif; ?>
        <?php if ( $opt['links'] && $data['links'] ) : ?>
            <div class="opcards-links">
                <?php foreach ( $data['links'] as $link ) : ?>
                    <a href="<?php echo esc_url( $link['url'], array( 'https', 'http' ) ); ?>" rel="nofollow noopener noreferrer"><?php echo esc_html( $link['label'] ); ?><?php echo icon( 'link' ); ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ( $opt['profileLink'] || $opt['vcard'] ) : ?>
            <div class="opcards-actions">
                <?php if ( $opt['profileLink'] ) : ?>
                    <a class="opcards-view" href="<?php echo esc_url( $url ); ?>" rel="noopener noreferrer"><?php esc_html_e( 'View profile', 'openprofile-cards' ); ?><?php echo icon( 'link' ); ?></a>
                <?php endif; ?>
                <?php if ( $opt['vcard'] ) : ?>
                    <a class="opcards-save" href="<?php echo esc_url( $url . '.vcf' ); ?>" rel="noreferrer"><?php echo icon( 'download' ); ?><?php esc_html_e( 'Save contact', 'openprofile-cards' ); ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    // Dynamic blocks run before do_shortcode. Published text must stay text.
    return str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), trim( ob_get_clean() ) );
}

function render_block( $attributes, $content, $block ) {
    $source = $attributes['source'] ?? '';
    if ( ! empty( $attributes['useAuthor'] ) ) {
        $id = $block->context['postId'] ?? get_the_ID();
        $source = $id ? author_source( (int) get_post_field( 'post_author', $id ) ) : '';
    }
    if ( ! $source ) {
        return '';
    }
    $markup = card( pinned( $source ), $attributes );
    return $markup ? '<div ' . get_block_wrapper_attributes() . '>' . $markup . '</div>' : '';
}

function shortcode( $attributes ) {
    $attrs = is_array( $attributes ) ? $attributes : array();
    $input = $attrs['profile'] ?? ( $attrs['id'] ?? '' );
    if ( '' === $input ) {
        $input = author_source( (int) get_the_author_meta( 'ID' ) );
    }
    if ( isset( $attrs['profilelink'] ) ) {
        $attrs['profileLink'] = $attrs['profilelink'];
    }
    return $input ? card( pinned( $input ), $attrs ) : '';
}

function automatic_author( $content ) {
    $cfg = settings();
    if ( ! $cfg['enabled'] || ! $cfg['auto'] || is_admin() || is_feed() || is_embed()
        || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || post_password_required()
        || get_the_ID() !== get_queried_object_id()
        || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || false !== strpos( $content, 'class="opcards-card ' ) ) {
        return $content;
    }
    $source = author_source( (int) get_post_field( 'post_author', get_the_ID() ) );
    if ( ! $source ) {
        return $content;
    }
    $markup = card( fetch( $source ), $cfg );
    return $markup ? $content . '<aside class="opcards-author" aria-label="' . esc_attr__( 'About the author', 'openprofile-cards' ) . '">' . $markup . '</aside>' : $content;
}
