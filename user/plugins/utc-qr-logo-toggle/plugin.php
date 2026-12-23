<?php
/*
Plugin Name: UTC QR Logo Toggle
Description: Lets administrators generate QR codes without the logo. Requires Sean's QR Code Short URLs and Auth Manager Plus.
Version: 1.0
Author: UTC
*/

namespace UTC\QRLogoToggle;

use SeansQRCode\QRCodeRenderer;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\AlphaNum;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;

if ( ! defined( 'YOURLS_ABSPATH' ) ) {
    exit;
}

yourls_add_action( 'html_head', __NAMESPACE__ . '\enqueue_admin_assets' );
yourls_add_action( 'admin_page_before_table', __NAMESPACE__ . '\show_logo_toggle' );
// Handle only the explicit no-logo request before Sean's regular QR handler.
yourls_add_action( 'redirect_keyword_not_found', __NAMESPACE__ . '\serve_plain_qr', 5 );

function qr_plugin_is_available(): bool {
    return yourls_is_active_plugin( 'seans-qrcode/plugin.php' ) && class_exists( QRCodeRenderer::class );
}

function is_administrator(): bool {
    if ( ! defined( 'YOURLS_USER' ) || ! function_exists( 'amp_user_has_role' ) ) {
        return false;
    }

    // The role check alone grants access when Auth Manager Plus has no role assignments.
    amp_env_check();
    return amp_user_is_assigned( strtolower( YOURLS_USER ) )
        && amp_user_has_role( YOURLS_USER, \ampRoles::Administrator );
}

function enqueue_admin_assets( array $args ): void {
    if ( $args[0] !== 'index' || ! qr_plugin_is_available() || ! is_administrator() ) {
        return;
    }

    $assets = yourls_plugin_url( __DIR__ );
    ?>
    <link rel="stylesheet" href="<?php echo yourls_esc_url( $assets . '/logo-toggle.css' ); ?>">
    <script defer src="<?php echo yourls_esc_url( $assets . '/logo-toggle.js' ); ?>"></script>
    <?php
}

function show_logo_toggle(): void {
    if ( yourls_get_html_context() !== 'index' || ! qr_plugin_is_available() || ! is_administrator() ) {
        return;
    }

    ?>
    <div class="alert alert-info utc-qr-logo-alert">
        <label><input type="checkbox" id="utc-qr-logo" checked> <?php yourls_esc_html_e( 'Include logo in QR codes' ); ?></label>
    </div>
    <?php
}

function serve_plain_qr( array $args ): void {
    if ( ($_GET['logo'] ?? null) !== '0' || ! qr_plugin_is_available() ) {
        return;
    }

    $charset = yourls_make_regexp_pattern( yourls_get_shorturl_charset() );
    if ( ! preg_match( "@^([$charset]+)\.qr$@iD", (string) $args[0], $matches ) ) {
        return;
    }
    $keyword = yourls_sanitize_keyword( $matches[1] );
    if ( ! yourls_is_shorturl( $keyword ) ) {
        return;
    }

    $authenticated = defined( 'YOURLS_USER' ) || yourls_is_valid_user() === true;
    header( 'Cache-Control: private, no-store' );
    if ( ! $authenticated || ! is_administrator() ) {
        http_response_code( 403 );
        exit( 'Only administrators can generate QR codes without the logo.' );
    }

    $url = yourls_link( $keyword );
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ( yourls_is_active_plugin( 'case-insensitive/plugin.php' )
        && in_array( yourls_site_url( false ), ["http://$host", "https://$host"], true ) ) {
        $url = strtoupper( $url );
    }

    header( 'Content-Type: image/png' );
    echo render_plain_qr( $url );
    exit;
}

function render_plain_qr( string $url ): string {
    $renderer = sean_qr_renderer();
    if ( ! $renderer->hasLogo() ) {
        return $renderer->render( $url );
    }

    // Match Sean's branded version selection while keeping the full QR matrix intact.
    $qr = new QRCode([
        'versionMin'       => 5,
        'eccLevel'         => EccLevel::H,
        'scale'            => (int) SEAN_QR_SCALE,
        'quietzoneSize'    => (int) SEAN_QR_MARGIN,
        'outputInterface'  => QRGdImagePNG::class,
        'outputBase64'     => false,
        'imageTransparent' => false,
    ]);

    if ( AlphaNum::validateString( $url ) ) {
        $qr->addAlphaNumSegment( $url );
    } else {
        $qr->addByteSegment( $url );
    }

    return $qr->render();
}
