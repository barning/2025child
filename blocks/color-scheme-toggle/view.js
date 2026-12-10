/**
 * Colour scheme toggle.
 *
 * window.childColorScheme comes from the inline head script in
 * inc/dark-mode.php, which also applies the stored choice before paint.
 */
const init = () => {
	const api = window.childColorScheme;
	if ( ! api ) {
		return;
	}

	document
		.querySelectorAll( '.wp-block-child-color-scheme-toggle button' )
		.forEach( ( button ) => {
			const sync = () =>
				button.setAttribute(
					'aria-pressed',
					api.get() === 'dark' ? 'true' : 'false'
				);

			sync();
			button.hidden = false;
			button.addEventListener( 'click', () =>
				api.set( api.get() === 'dark' ? 'light' : 'dark' )
			);
			document.documentElement.addEventListener(
				'childcolorscheme',
				sync
			);
		} );
};

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init, { once: true } );
} else {
	init();
}
