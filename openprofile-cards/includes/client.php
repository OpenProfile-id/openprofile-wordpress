<?php
namespace OpenProfile\Cards;

defined( 'ABSPATH' ) || exit;

/**
 * Only a site administrator can choose the service. Neither block content nor
 * the JSON response may choose another HTTP destination, path or port.
 */
function origin( $value ) {
    if ( ! is_string( $value ) ) {
        return '';
    }
    $value = strtolower( rtrim( trim( $value ), '/' ) );
    if ( ! preg_match( '~^https://([a-z0-9.-]{1,253})$~D', $value, $match )
        || ! filter_var( $match[1], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME )
        || ! preg_match( '/\.[a-z][a-z0-9-]+$/D', $match[1] ) ) {
        return '';
    }
    return $value;
}

function is_profile_id( $id ) {
    return is_string( $id ) && preg_match( '/^(per|org)_[a-z0-9_]{1,36}$/D', $id );
}

function is_handle( $handle ) {
    return is_string( $handle ) && preg_match( '/^[a-z0-9][a-z0-9-]{1,28}[a-z0-9]$/D', $handle );
}

function reference( $value, $host ) {
    if ( ! is_string( $value ) || strlen( $value ) > 400 || ! $host ) {
        return '';
    }
    $value = strtolower( trim( $value ) );
    $prefix = $host . '/';
    if ( 0 === strpos( $value, $prefix ) ) {
        $value = substr( $value, strlen( $prefix ) );
    } elseif ( 0 === strpos( $value, substr( $prefix, 8 ) ) ) {
        $value = substr( $value, strlen( $prefix ) - 8 );
    }
    $value = preg_replace( '~(?:\.json)?/?$~D', '', $value );
    if ( 0 === strpos( $value, 'id/' ) ) {
        return is_profile_id( substr( $value, 3 ) ) ? substr( $value, 3 ) : '';
    }
    $value = preg_replace( '/^@/', '', $value );
    return is_handle( $value ) || is_profile_id( $value ) ? $value : '';
}

function problem( $code ) {
    $messages = array(
        'disabled' => __( 'Enable the connection in Settings → OpenProfile first.', 'openprofile-cards' ),
        'input' => __( 'Use a username, a profile ID or a profile URL on the configured server.', 'openprofile-cards' ),
        'missing' => __( 'This profile is unavailable. Check the address and whether it is public.', 'openprofile-cards' ),
        'invalid' => __( 'The server did not return a matching OpenProfile. Check the configured server and profile.', 'openprofile-cards' ),
        'offline' => __( 'The profile could not be refreshed. Please try again later.', 'openprofile-cards' ),
    );
    return new \WP_Error( 'opcards_' . $code, $messages[ $code ], array( 'status' => 'offline' === $code ? 503 : 400 ) );
}

function cache_key( $cfg, $ref ) {
    return 'opcards_' . md5( $cfg['version'] . '|' . $cfg['origin'] . '|' . $ref );
}

function request( $host, $path, $photo = false, $etag = '' ) {
    $headers = array( 'Accept' => $photo ? 'image/jpeg,image/png,image/webp' : 'application/json' );
    if ( $etag && is_string( $etag ) && preg_match( '~^(?:W/)?"[a-zA-Z0-9_.:-]{1,150}"$~D', $etag ) ) {
        $headers['If-None-Match'] = $etag;
    }
    $args = array(
        'timeout' => 4, 'redirection' => 0, 'headers' => $headers,
        'limit_response_size' => $photo ? 4194305 : 7340032,
        'user-agent' => 'OpenProfile-Cards/' . VERSION,
        'cookies' => array(), 'sslverify' => true,
    );
    // A developer can pin one trusted HTTPS DDEV host in local wp-config.php.
    if ( 'local' === wp_get_environment_type() && defined( 'OPENPROFILE_CARDS_LOCAL_ORIGIN' )
        && OPENPROFILE_CARDS_LOCAL_ORIGIN === $host && preg_match( '~^https://[a-z0-9-]+\.ddev\.site$~D', $host ) ) {
        return wp_remote_get( $host . $path, $args );
    }
    return wp_safe_remote_get( $host . $path, $args );
}

function plain( $s, $max = 240 ) {
    if ( ! is_string( $s ) ) {
        return '';
    }
    $s = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $s ) ) );
    return wp_html_excerpt( $s, $max, '…' );
}

/** Drop all data unrelated to cards, including proofs, private notes and contact lists. */
function normalize( $json, $ref, $host ) {
    $id = $json['id'] ?? null;
    $handle = $json['handle'] ?? null;
    $person = ( $json['profileType'] ?? '' ) === 'person';
    $name = plain( $json['displayName'] ?? '' );
    if ( ! is_profile_id( $id ) || ! is_handle( $handle ) || '' === $name
        || ( ! $person && ( $json['profileType'] ?? '' ) !== 'organization' )
        || substr( $id, 0, 4 ) !== ( $person ? 'per_' : 'org_' )
        || ( is_profile_id( $ref ) ? $ref !== $id : $ref !== $handle ) ) {
        return false;
    }
    $location = is_array( $json['location'] ?? null ) ? $json['location'] : array();
    $links = array();
    if ( is_array( $json['links'] ?? null ) ) {
        foreach ( $json['links'] as $item ) {
            $url = $item['url'] ?? '';
            if ( ! is_string( $url ) || strlen( $url ) > 2048 || ! preg_match( '~^https?://~i', $url )
                || ! filter_var( $url, FILTER_VALIDATE_URL ) || wp_parse_url( $url, PHP_URL_USER ) !== null ) {
                continue;
            }
            $label = plain( $item['label'] ?? '', 48 );
            $links[] = array( 'url' => $url, 'label' => $label ?: wp_parse_url( $url, PHP_URL_HOST ) );
            if ( count( $links ) >= 5 ) {
                break;
            }
        }
    }
    $photo = $json['photo'] ?? '';
    return array(
        'id' => $id, 'handle' => $handle, 'source' => $host . '/id/' . $id, 'name' => $name,
        'company' => ! $person,
        'role' => $person ? implode( ', ', array_filter( array( plain( $json['jobTitle'] ?? '' ), plain( $json['organization'] ?? '' ) ) ) ) : plain( $json['tagline'] ?? '' ),
        'location' => implode( ', ', array_filter( array( plain( $location['city'] ?? '' ), plain( $location['country'] ?? '' ) ) ) ),
        'bio' => plain( $json['bio'] ?? '', 360 ), 'links' => $links,
        'photo' => is_string( $photo ) && '' !== $photo ? md5( $photo ) : '',
    );
}

/**
 * The freshness interval is shorter than transient retention so an ETag
 * survives between requests. A failed revalidation never displays old data.
 */
function fetch( $input, $refresh = false ) {
    $cfg = settings();
    $host = origin( $cfg['origin'] );
    if ( ! $cfg['enabled'] || ! $host ) {
        return problem( 'disabled' );
    }
    $ref = reference( $input, $host );
    if ( ! $ref ) {
        return problem( 'input' );
    }
    $by_id = is_profile_id( $ref );
    $key = cache_key( $cfg, $ref );
    $old = get_transient( $key );
    if ( ! $refresh && is_array( $old ) && $old['until'] > time() ) {
        return isset( $old['error'] ) ? problem( $old['error'] ) : $old['data'];
    }

    $path = ( $by_id ? '/id/' : '/' ) . $ref . '.json';
    $res = request( $host, $path, false, $old['etag'] ?? '' );
    $status = (int) wp_remote_retrieve_response_code( $res );
    $ttl = (int) $cfg['ttl'] * MINUTE_IN_SECONDS;
    if ( 304 === $status && isset( $old['data'] ) && ! empty( $old['etag'] ) ) {
        $old['until'] = time() + $ttl;
        set_transient( $key, $old, DAY_IN_SECONDS );
        return $old['data'];
    }
    $error = in_array( $status, array( 403, 404, 410 ), true ) ? 'missing' : 'offline';
    if ( 200 === $status ) {
        $body = json_decode( wp_remote_retrieve_body( $res ), true, 32 );
        $data = is_array( $body ) ? normalize( $body, $ref, $host ) : false;
        if ( $data ) {
            $etag = wp_remote_retrieve_header( $res, 'etag' );
            $row = array( 'data' => $data, 'until' => time() + $ttl, 'etag' => is_string( $etag ) ? $etag : '' );
            set_transient( $key, $row, DAY_IN_SECONDS );
            if ( ! $by_id ) {
                // Initial render can use the same snapshot. The ID resource has its own validator.
                $row['etag'] = '';
                set_transient( cache_key( $cfg, $data['id'] ), $row, DAY_IN_SECONDS );
            }
            return $data;
        }
        $error = 'invalid';
    }
    set_transient( $key, array( 'error' => $error, 'until' => time() + 60 ), 60 );
    return problem( $error );
}

/** Shortcodes entered as handles are pinned to an ID on their first successful render. */
function pinned( $input ) {
    $host = origin( settings()['origin'] );
    $ref = reference( $input, $host );
    if ( ! $ref || is_profile_id( $ref ) ) {
        return fetch( $input );
    }
    $key = 'opcards_pin_' . md5( $host . '/' . $ref );
    $saved = get_option( $key );
    if ( $saved ) {
        return fetch( $saved );
    }
    $data = fetch( $ref );
    if ( ! is_wp_error( $data ) ) {
        if ( ! add_option( $key, $data['source'], '', false ) ) {
            return fetch( get_option( $key, $data['source'] ) );
        }
    }
    return $data;
}

/** Never load the URL supplied by the profile. Use the fixed public image route. */
function thumbnail( $data ) {
    if ( ! $data['photo'] || ! function_exists( 'imagecreatefromstring' ) || ! function_exists( 'imagejpeg' ) ) {
        return '';
    }
    $cfg = settings();
    $key = cache_key( $cfg, 'img/' . $data['id'] . '/' . $data['photo'] );
    $saved = get_transient( $key );
    if ( false !== $saved ) {
        return $saved;
    }
    $res = request( $cfg['origin'], '/id/' . $data['id'] . '/embed/photo', true );
    $jpeg = '';
    if ( 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
        $bytes = wp_remote_retrieve_body( $res );
        $info = @getimagesizefromstring( $bytes );
        if ( $info && $info[0] > 0 && $info[1] > 0 && $info[0] * $info[1] <= 12000000
            && strlen( $bytes ) <= 4194304 && in_array( $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) ) {
            $src = @imagecreatefromstring( $bytes );
            if ( $src ) {
                $dst = imagecreatetruecolor( 160, 160 );
                imagefill( $dst, 0, 0, imagecolorallocate( $dst, 255, 255, 255 ) );
                $scale = 160 / ( $data['company'] ? max( $info[0], $info[1] ) : min( $info[0], $info[1] ) );
                $w = (int) round( $scale * $info[0] );
                $h = (int) round( $scale * $info[1] );
                imagecopyresampled( $dst, $src, (int) ( ( 160 - $w ) / 2 ), (int) ( ( 160 - $h ) / 2 ), 0, 0, $w, $h, $info[0], $info[1] );
                ob_start();
                imagejpeg( $dst, null, 86 );
                $jpeg = base64_encode( ob_get_clean() );
                unset( $src, $dst );
            }
        }
    }
    set_transient( $key, $jpeg, $jpeg ? DAY_IN_SECONDS : MINUTE_IN_SECONDS );
    return $jpeg;
}
