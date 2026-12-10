import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { useBlockProps } from '@wordpress/block-editor';
import metadata from './block.json';
import { MoonIcon, SunIcon } from './icons';
import './style.css';

function Edit() {
	const blockProps = useBlockProps();

	return (
		<div { ...blockProps }>
			<button
				type="button"
				className="child-color-scheme-toggle__button"
				aria-pressed="false"
				title={ __( 'Dunkles Design', 'child' ) }
				disabled
			>
				<MoonIcon />
				<SunIcon />
				<span className="screen-reader-text">
					{ __( 'Dunkles Design', 'child' ) }
				</span>
			</button>
		</div>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
