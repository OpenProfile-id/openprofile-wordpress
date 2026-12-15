<?php
/** Offline checks for the profile identifiers accepted by the block and shortcode. */

use function OpenProfile\Cards\origin;
use function OpenProfile\Cards\reference;

if ( PHP_SAPI !== 'cli' ) {
    exit;
}

define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/openprofile-cards/includes/client.php';

$host = 'https://profiles.example';
$checks = 0;
function expect_value( $expected, $actual, $context ) {
    global $checks;
    ++$checks;
    if ( $expected !== $actual ) {
        fwrite( STDERR, 'Unexpected result for ' . $context . PHP_EOL );
        exit( 1 );
    }
}

expect_value( $host, origin( 'HTTPS://Profiles.Example/' ), 'server URL' );
foreach ( array( 'http://profiles.example', 'https://profiles.example/path', 'https://other.example@profiles.example', 'https://127.0.0.1' ) as $bad ) {
    expect_value( '', origin( $bad ), $bad );
}

foreach ( array( 'nora-winter', '@Nora-Winter', 'profiles.example/nora-winter.json', $host . '/nora-winter/' ) as $input ) {
    expect_value( 'nora-winter', reference( $input, $host ), $input );
}
foreach ( array( 'per_demo_7b4132e8', 'org_demo_7b4132e9' ) as $id ) {
    foreach ( array( $id, $host . '/id/' . $id, $host . '/id/' . $id . '.json' ) as $input ) {
        expect_value( $id, reference( $input, $host ), $input );
    }
}
foreach ( array( 'https://other.example/nora-winter', $host . '.example/nora-winter', $host . '/id/nora-winter', 'nora-winter?show=all', 'per_', 'org_' . str_repeat( 'x', 37 ) ) as $input ) {
    expect_value( '', reference( $input, $host ), $input );
}

echo $checks . ' profile reference checks passed.' . PHP_EOL;
