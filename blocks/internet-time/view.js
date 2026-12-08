import { formatBeats, msUntilNextTick } from './beats';

const SELECTOR = '.wp-block-child-internet-time[data-mode="live"]';

const startClock = ( block ) => {
	const output = block.querySelector( '.child-internet-time__value' );
	if ( ! output || block.dataset.internetTimeReady === '1' ) {
		return;
	}

	block.dataset.internetTimeReady = '1';
	const showCentibeats = block.dataset.centibeats === '1';
	let timer = 0;

	const tick = () => {
		const now = Date.now();
		output.textContent = formatBeats( now, showCentibeats );
		output.setAttribute( 'datetime', new Date( now ).toISOString() );
		window.clearTimeout( timer );
		timer = window.setTimeout(
			tick,
			msUntilNextTick( now, showCentibeats ) + 5
		);
	};

	tick();
	// Timers are throttled in background tabs; resync when the tab returns.
	document.addEventListener( 'visibilitychange', () => {
		if ( document.visibilityState === 'visible' ) {
			tick();
		}
	} );
};

const init = () => document.querySelectorAll( SELECTOR ).forEach( startClock );

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init, { once: true } );
} else {
	init();
}
