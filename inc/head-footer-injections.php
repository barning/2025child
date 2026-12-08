<?php
/**
 * Fediverse creator meta integration.
 *
 * The handle is stored as a regular option and edited under
 * Settings > General. Older installs kept it as a Customizer theme mod;
 * that value is migrated once and still read as a fallback until then.
 *
 * @package TwentyTwentyFiveChild
 */

const CHILD_FEDIVERSE_OPTION    = 'child_fediverse_creator_handle';
const CHILD_FEDIVERSE_THEME_MOD = 'fediverse_creator_handle';

/**
 * Normalize a Fediverse handle to "@user@host", or return '' when invalid.
 *
 * Accepts "user@host", "@user@host" and surrounding whitespace.
 */
function child_normalize_fediverse_handle( mixed $value ): string {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$handle = ltrim( trim( sanitize_text_field( $value ) ), '@' );

	if ( 1 !== preg_match( '/^[A-Za-z0-9_.\-]+@[A-Za-z0-9\-]+(\.[A-Za-z0-9\-]+)+$/', $handle ) ) {
		return '';
	}

	return '@' . $handle;
}

/**
 * Sanitize callback for the settings field.
 *
 * An empty value clears the handle. An invalid value is rejected with an
 * admin notice and the previously saved handle is kept.
 */
function child_sanitize_fediverse_handle( mixed $value ): string {
	$raw = is_string( $value ) ? trim( $value ) : '';

	if ( '' === $raw ) {
		return '';
	}

	$handle = child_normalize_fediverse_handle( $raw );

	if ( '' === $handle ) {
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error(
				CHILD_FEDIVERSE_OPTION,
				'child_fediverse_invalid',
				__( 'Der Fediverse-Handle muss die Form @name@instanz.tld haben.', 'child' )
			);
		}

		return (string) get_option( CHILD_FEDIVERSE_OPTION, '' );
	}

	return $handle;
}

/**
 * Return the configured handle, falling back to the legacy theme mod.
 */
function child_get_fediverse_handle(): string {
	$handle = get_option( CHILD_FEDIVERSE_OPTION, null );

	if ( null === $handle ) {
		$handle = function_exists( 'get_theme_mod' ) ? get_theme_mod( CHILD_FEDIVERSE_THEME_MOD, '' ) : '';
		$handle = child_normalize_fediverse_handle( $handle );
	}

	return is_string( $handle ) ? $handle : '';
}

/**
 * Copy the legacy Customizer value into the option once, then drop it.
 */
function child_migrate_fediverse_theme_mod(): void {
	if ( null !== get_option( CHILD_FEDIVERSE_OPTION, null ) ) {
		return;
	}

	$legacy = get_theme_mod( CHILD_FEDIVERSE_THEME_MOD, '' );

	add_option( CHILD_FEDIVERSE_OPTION, child_normalize_fediverse_handle( $legacy ) );
	remove_theme_mod( CHILD_FEDIVERSE_THEME_MOD );
}
add_action( 'admin_init', 'child_migrate_fediverse_theme_mod' );

/**
 * Register the option and its field on Settings > General.
 */
function child_register_fediverse_setting(): void {
	register_setting(
		'general',
		CHILD_FEDIVERSE_OPTION,
		[
			'type'              => 'string',
			'description'       => __( 'Fediverse-Handle für das fediverse:creator-Meta-Tag.', 'child' ),
			'sanitize_callback' => 'child_sanitize_fediverse_handle',
			'show_in_rest'      => false,
			'default'           => '',
		]
	);

	add_settings_field(
		CHILD_FEDIVERSE_OPTION,
		__( 'Fediverse-Handle', 'child' ),
		'child_render_fediverse_setting_field',
		'general',
		'default',
		[ 'label_for' => CHILD_FEDIVERSE_OPTION ]
	);
}
add_action( 'admin_init', 'child_register_fediverse_setting' );

/**
 * Render the settings field input.
 */
function child_render_fediverse_setting_field(): void {
	printf(
		'<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text" placeholder="@deinname@mastodon.social" autocomplete="off" spellcheck="false" />',
		esc_attr( CHILD_FEDIVERSE_OPTION ),
		esc_attr( child_get_fediverse_handle() )
	);
	printf(
		'<p class="description">%s</p>',
		esc_html__( 'Wird als fediverse:creator-Meta-Tag ausgegeben, damit Mastodon geteilte Links dir zuordnet. Leer lassen, um das Tag zu entfernen.', 'child' )
	);
}

/**
 * Print Fediverse creator meta tag in <head> when configured.
 */
function child_output_fediverse_meta_tag(): void {
	$handle = child_get_fediverse_handle();

	if ( '' === $handle ) {
		return;
	}

	echo '<meta name="fediverse:creator" content="' . esc_attr( $handle ) . '" />' . "\n";
}
add_action( 'wp_head', 'child_output_fediverse_meta_tag' );
