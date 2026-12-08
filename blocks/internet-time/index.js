import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { useEffect, useState } from '@wordpress/element';
import metadata from './block.json';
import { formatBeats, msUntilNextTick } from './beats';
import './style.css';

/**
 * Current time, re-rendered whenever the shown Internet Time changes.
 *
 * @param {boolean} enabled        Whether to tick.
 * @param {boolean} showCentibeats Tick every centibeat instead of every beat.
 * @return {number} Unix time in milliseconds.
 */
function useNow( enabled, showCentibeats ) {
	const [ now, setNow ] = useState( () => Date.now() );

	useEffect( () => {
		if ( ! enabled ) {
			return undefined;
		}

		let timer;
		const schedule = () => {
			timer = setTimeout(
				() => {
					setNow( Date.now() );
					schedule();
				},
				msUntilNextTick( Date.now(), showCentibeats ) + 5
			);
		};

		setNow( Date.now() );
		schedule();
		return () => clearTimeout( timer );
	}, [ enabled, showCentibeats ] );

	return now;
}

/**
 * Parse a REST `date_gmt` value (no timezone suffix) as UTC.
 *
 * @param {string|null|undefined} value REST date string.
 * @return {number|null} Unix time in milliseconds.
 */
function parseGmt( value ) {
	if ( ! value ) {
		return null;
	}

	const parsed = Date.parse(
		/[zZ]|[+-]\d\d:?\d\d$/.test( value ) ? value : `${ value }Z`
	);
	return Number.isNaN( parsed ) ? null : parsed;
}

function Edit( { attributes, setAttributes, context } ) {
	const { mode, showCentibeats, label } = attributes;
	const { postId, postType } = context;
	const isLive = mode === 'live';

	const publishedAt = useSelect(
		( select ) => {
			if ( isLive || ! postId || ! postType ) {
				return null;
			}

			const record = select( coreStore ).getEditedEntityRecord(
				'postType',
				postType,
				postId
			);
			return parseGmt( record?.date_gmt );
		},
		[ isLive, postId, postType ]
	);

	const now = useNow( isLive || ! publishedAt, showCentibeats );
	const timestamp = isLive || ! publishedAt ? now : publishedAt;
	const labelText = typeof label === 'string' ? label.trim() : '';
	const blockProps = useBlockProps();

	let help = '';
	if ( ! isLive && ! postId ) {
		help = __(
			'Vorschau mit der aktuellen Zeit. Im Beitrag oder in einer Abfrageschleife erscheint der Veröffentlichungszeitpunkt.',
			'child'
		);
	} else if ( ! isLive && ! publishedAt ) {
		help = __(
			'Der Beitrag ist noch nicht veröffentlicht. Die Vorschau zeigt die aktuelle Zeit.',
			'child'
		);
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Einstellungen', 'child' ) }>
					{ help && <p>{ help }</p> }
					<SelectControl
						label={ __( 'Anzeige', 'child' ) }
						value={ mode }
						options={ [
							{
								label: __( 'Veröffentlichungszeit', 'child' ),
								value: 'post',
							},
							{
								label: __( 'Aktuelle Zeit (live)', 'child' ),
								value: 'live',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { mode: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Centibeats anzeigen', 'child' ) }
						help={ __(
							'Zum Beispiel @512.37 statt @512.',
							'child'
						) }
						checked={ showCentibeats }
						onChange={ ( value ) =>
							setAttributes( { showCentibeats: value } )
						}
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Beschriftung', 'child' ) }
						help={ __(
							'Optionaler Text vor der Zeit, z. B. „Veröffentlicht um“.',
							'child'
						) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ labelText !== '' && (
					<span className="child-internet-time__label">
						{ labelText }
					</span>
				) }
				<time className="child-internet-time__value">
					{ formatBeats( timestamp, showCentibeats ) }
				</time>
			</div>
		</>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
