/* eslint-disable jsdoc/require-param-type */
import { __ } from '@wordpress/i18n';
import {
	getPlatformInfo,
	formatReleaseDate,
	normalizeGameCover,
} from '../utils';

/**
 * GamePreview Component
 * Displays a game card with cover image, platforms, title, and metadata
 * @param root0
 * @param root0.gameTitle
 * @param root0.coverUrl
 * @param root0.coverFormat
 * @param root0.releaseDate
 * @param root0.platforms
 * @param root0.genres
 * @param root0.shopUrl
 */
export const GamePreview = ( {
	gameTitle,
	coverUrl,
	coverFormat = 'landscape',
	releaseDate,
	platforms,
	genres,
	shopUrl,
} ) => {
	if ( ! gameTitle?.trim() ) {
		return (
			<div className="game-preview--empty">
				{ __(
					'Bitte wähle ein Videospiel aus der Suche aus.',
					'child'
				) }
			</div>
		);
	}

	const formattedDate = formatReleaseDate( releaseDate );
	const coverLink = shopUrl?.trim();
	const cover = normalizeGameCover( coverUrl, coverFormat );
	const coverWidth = cover.format === 'landscape' ? 1600 : 600;
	const mediaClassName = `child-game-card__media child-game-card__media--${ cover.format }`;
	const cardClassName = `child-game-card child-game-card--${ cover.format }`;
	const coverImage = cover.url ? (
		<img
			className="child-game-card__cover"
			src={ cover.url }
			alt={ gameTitle }
			loading="lazy"
			width={ coverWidth }
			height="900"
		/>
	) : null;
	const coverElement = coverLink ? (
		<a
			className="child-game-card__cover-link"
			href={ coverLink }
			target="_blank"
			rel="noopener noreferrer"
		>
			{ coverImage }
		</a>
	) : (
		coverImage
	);

	return (
		<div
			className={ cardClassName }
			role="group"
			aria-label={ __( 'Videospiel', 'child' ) }
		>
			<div className={ mediaClassName }>
				{ cover.url ? (
					coverElement
				) : (
					<div
						className="child-game-card__placeholder"
						aria-hidden="true"
					/>
				) }
			</div>

			<div className="child-game-card__meta">
				{ platforms && platforms.length > 0 && (
					<PlatformChips platforms={ platforms } />
				) }

				<p className="child-game-card__title">{ gameTitle }</p>

				{ formattedDate && (
					<InfoRow
						label={ __( 'Release date:', 'child' ) }
						value={ formattedDate }
					/>
				) }

				{ genres && genres.length > 0 && (
					<InfoRow
						label={ __( 'Genres:', 'child' ) }
						value={ genres.slice( 0, 3 ).join( ', ' ) }
					/>
				) }
			</div>
		</div>
	);
};

/**
 * PlatformChips Component
 * Displays platform badges with brand colors
 * @param root0
 * @param root0.platforms
 */
const PlatformChips = ( { platforms } ) => (
	<div
		className="child-game-card__platforms"
		aria-label={ __( 'Plattformen', 'child' ) }
	>
		{ platforms.slice( 0, 5 ).map( ( platform, index ) => {
			const platformInfo = getPlatformInfo( platform );
			return (
				<span
					key={ index }
					className={ `child-game-card__platform-chip child-game-card__platform-chip--${
						platformInfo.key || 'default'
					}` }
					title={ platform }
				>
					{ platformInfo.name }
				</span>
			);
		} ) }
	</div>
);

/**
 * InfoRow Component
 * Displays a metadata row with label and value
 * @param root0
 * @param root0.label
 * @param root0.value
 */
const InfoRow = ( { label, value } ) => (
	<div className="child-game-card__info-row">
		<span className="child-game-card__label">{ label }</span>
		<span className="child-game-card__value">{ value }</span>
	</div>
);
