/**
 * Swap an Avatar-style video to its dark variant while the page is dark.
 *
 * The server adds data-light-src / data-dark-src only when a dark variant
 * exists (see inc/dark-mode.php). window.childColorScheme comes from the
 * inline head script.
 */
( function () {
	const api = window.childColorScheme;
	if ( ! api ) {
		return;
	}

	const videos = document.querySelectorAll(
		'.wp-block-video.is-style-avatar video[data-dark-src]'
	);

	const sync = () => {
		const isDark = api.get() === 'dark';

		videos.forEach( ( video ) => {
			const src = isDark ? video.dataset.darkSrc : video.dataset.lightSrc;
			const figure = video.closest( '.wp-block-video' );

			if ( figure ) {
				figure.classList.toggle( 'is-dark-variant-active', isDark );
			}

			if ( video.getAttribute( 'src' ) === src ) {
				return;
			}

			const wasPlaying = ! video.paused || video.autoplay;
			video.setAttribute( 'src', src );
			video.load();
			if ( wasPlaying ) {
				const playing = video.play();
				if ( playing && playing.catch ) {
					playing.catch( () => {} );
				}
			}
		} );
	};

	sync();
	document.documentElement.addEventListener( 'childcolorscheme', sync );
} )();
