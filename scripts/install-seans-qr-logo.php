<?php

use Composer\InstalledVersions;

if ( PHP_SAPI !== 'cli' ) {
    exit( 1 );
}

$root = dirname( __DIR__ );
require $root . '/includes/vendor/autoload.php';

$plugin = InstalledVersions::getInstallPath( 'seandrickson/yourls-qrcode-plugin' );
$logo = $root . '/user/plugins/utc-qr-logo-toggle/logo.png';
if ( $plugin === null || ! is_file( $plugin . '/plugin.php' ) || ! copy( $logo, $plugin . '/logo.png' ) ) {
    fwrite( STDERR, "Unable to install the UTC Power C logo for Sean's QR Code plugin.\n" );
    exit( 1 );
}
