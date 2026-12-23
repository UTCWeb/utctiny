<?php
/*
Plugin Name: Sean's QR Code Short URLs
Plugin URI: https://github.com/seandrickson/YOURLS-QRCode-Plugin
Description: Loads Sean's QR Code Short URLs from Composer.
Author: Sean Hendrickson
*/

use Composer\InstalledVersions;

if ( ! defined( 'YOURLS_ABSPATH' ) ) {
    exit;
}

$package = 'seandrickson/yourls-qrcode-plugin';
$path = InstalledVersions::isInstalled( $package ) ? InstalledVersions::getInstallPath( $package ) : null;

if ( $path === null || ! is_file( $path . '/plugin.php' ) ) {
    yourls_add_notice( 'Run composer install to install Sean’s QR Code Short URLs.', 'error' );
    return;
}

require_once $path . '/plugin.php';

yourls_add_action( 'html_head', 'utc_seans_qr_admin_assets' );

function utc_seans_qr_admin_assets( array $args ): void {
    if ( $args[0] !== 'index' ) {
        return;
    }

    $assets = yourls_plugin_url( __DIR__ );
    ?>
    <link rel="stylesheet" href="<?php echo yourls_esc_url( $assets . '/admin-qr.css' ); ?>">
    <script defer src="<?php echo yourls_esc_url( $assets . '/admin-qr.js' ); ?>"></script>
    <?php
}
