/**
 * Icons shared by the editor preview. render.php prints the same markup.
 */
export const MoonIcon = () => (
	<svg
		className="child-color-scheme-toggle__icon child-color-scheme-toggle__icon--moon"
		viewBox="0 0 24 24"
		width="24"
		height="24"
		aria-hidden="true"
		focusable="false"
	>
		<path
			d="M20.5 14.6A8.5 8.5 0 0 1 9.4 3.5a8.5 8.5 0 1 0 11.1 11.1Z"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.75"
			strokeLinejoin="round"
		/>
	</svg>
);

export const SunIcon = () => (
	<svg
		className="child-color-scheme-toggle__icon child-color-scheme-toggle__icon--sun"
		viewBox="0 0 24 24"
		width="24"
		height="24"
		aria-hidden="true"
		focusable="false"
	>
		<circle
			cx="12"
			cy="12"
			r="4"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.75"
		/>
		<path
			d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"
			stroke="currentColor"
			strokeWidth="1.75"
			strokeLinecap="round"
		/>
	</svg>
);
