<?php
/**
 * Plugin Name: Somethumb Login Identity
 * Description: Replaces the WordPress login logo with the custom logo selected under Site Identity.
 * Version: 1.0.2
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Somethumb Web Design & Development
 * Author URI: https://somethumb.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: somethumb-login-identity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version.
 */
define( 'SLI_VERSION', '1.0.2' );

/**
 * Add custom-logo support when the active theme does not provide it.
 */
function somethumb_login_identity_add_theme_support(): void {
	if ( current_theme_supports( 'custom-logo' ) ) {
		return;
	}

	add_theme_support(
		'custom-logo',
		array(
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action(
	'after_setup_theme',
	'somethumb_login_identity_add_theme_support',
	99
);

/**
 * Restore Appearance > Customize when WordPress does not add it.
 */
function somethumb_login_identity_add_customize_link(): void {
	global $submenu;

	$appearance_menu = isset( $submenu['themes.php'] )
		&& is_array( $submenu['themes.php'] )
		? $submenu['themes.php']
		: array();

	// Do not add another Customize link if one already exists.
	foreach ( $appearance_menu as $menu_item ) {
		if (
			isset( $menu_item[2] )
			&& 0 === strpos(
				(string) $menu_item[2],
				'customize.php'
			)
		) {
			return;
		}
	}

	$customize_url = add_query_arg(
		'return',
		admin_url( 'themes.php' ),
		'customize.php'
	);

	add_theme_page(
		__( 'Customize', 'somethumb-login-identity' ),
		__( 'Customize', 'somethumb-login-identity' ),
		'edit_theme_options',
		$customize_url
	);
}
add_action(
	'admin_menu',
	'somethumb_login_identity_add_customize_link',
	100
);

/**
 * Enqueue the custom login-logo styles.
 */
function somethumb_login_identity_enqueue_styles(): void {
	if ( ! has_custom_logo() ) {
		return;
	}

	$attachment_id = (int) get_theme_mod( 'custom_logo' );
	$url           = wp_get_attachment_url( $attachment_id );
	$meta          = wp_get_attachment_metadata( $attachment_id );

	if ( ! $url ) {
		return;
	}

	// Limit the displayed logo width to 320px.
	$width = ! empty( $meta['width'] )
		? min( 320, (int) $meta['width'] )
		: 320;

	// Calculate proportional height when image dimensions are available.
	// SVG files commonly do not have attachment dimension metadata.
	$height = null;

	if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		$height = (int) ceil(
			( $meta['height'] / $meta['width'] ) * $width
		);
	}

	$height_rule = null !== $height
		? sprintf( 'height: %dpx;', $height )
		: '';

	$css = sprintf(
		'#login h1 a {
			background-image: url("%1$s");
			background-position: center;
			background-repeat: no-repeat;
			background-size: contain;
			width: 100%%;
			max-width: %2$dpx;
			%3$s
		}

		#login h1 a:focus {
			box-shadow: none;
		}',
		esc_url_raw( $url ),
		$width,
		$height_rule
	);

	wp_enqueue_style( 'login' );
	wp_add_inline_style( 'login', $css );
}
add_action(
	'login_enqueue_scripts',
	'somethumb_login_identity_enqueue_styles',
	101
);

/**
 * Make the login logo link to the website homepage.
 *
 * @return string
 */
function somethumb_login_identity_header_url(): string {
	return home_url( '/' );
}
add_filter(
	'login_headerurl',
	'somethumb_login_identity_header_url'
);

/**
 * Use the website name as the login-logo link text.
 *
 * @return string
 */
function somethumb_login_identity_header_text(): string {
	return get_bloginfo( 'name', 'display' );
}
add_filter(
	'login_headertext',
	'somethumb_login_identity_header_text'
);