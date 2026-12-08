import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { useState } from '@wordpress/element';
import metadata from './block.json';
import { formatBeats } from './beats';
import './style.css';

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
	const { showCentibeats, label } = attributes;
	const { postId, postType } = context;

	const publishedAt = useSelect(
		( select ) => {
			if ( ! postId || ! postType ) {
				return null;
			}

			const record = select( coreStore ).getEditedEntityRecord(
				'postType',
				postType,
				postId
			);
			return parseGmt( record?.date_gmt );
		},
		[ postId, postType ]
	);

	// Preview fallback for templates and unpublished drafts.
	const [ now ] = useState( () => Date.now() );
	const timestamp = publishedAt ?? now;
	const labelText = typeof label === 'string' ? label.trim() : '';
	const blockProps = useBlockProps();

	let help = '';
	if ( ! postId ) {
		help = __(
			'Vorschau mit der aktuellen Zeit. Im Beitrag oder in einer Abfrageschleife erscheint der Veröffentlichungszeitpunkt.',
			'child'
		);
	} else if ( ! publishedAt ) {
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
