import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import './style.css';

function Placeholder( { label } ) {
	return (
		<div className="child-syndication-links is-placeholder">
			{ label && (
				<span className="child-syndication-links__label">
					{ label }
				</span>
			) }
			<ul className="child-syndication-links__list">
				<li>
					<span>Threads</span>
				</li>
				<li>
					<span>LinkedIn</span>
				</li>
				<li>
					<span>Bluesky</span>
				</li>
			</ul>
		</div>
	);
}

function Edit( { attributes, setAttributes, context } ) {
	const blockProps = useBlockProps();
	const { label } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Einstellungen', 'child' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Beschriftung', 'child' ) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ context.postId ? (
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						urlQueryArgs={ { post_id: context.postId } }
						EmptyResponsePlaceholder={ () => (
							<Placeholder label={ label } />
						) }
					/>
				) : (
					<Placeholder label={ label } />
				) }
			</div>
		</>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
