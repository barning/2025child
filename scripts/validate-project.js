#!/usr/bin/env node
/* eslint-disable no-console */
const fs = require( 'fs' );
const path = require( 'path' );

const root = path.resolve( __dirname, '..' );
const requireBuiltAssets = process.argv.includes( '--built' );
const errors = [];

function readJson( filePath ) {
	try {
		return JSON.parse( fs.readFileSync( filePath, 'utf8' ) );
	} catch ( error ) {
		errors.push(
			`${ path.relative( root, filePath ) }: ${ error.message }`
		);
		return null;
	}
}

function readThemeVersion() {
	const style = fs.readFileSync( path.join( root, 'style.css' ), 'utf8' );
	const match = style.match( /^[ \t]*Version:\s*(\S+)/m );
	return match ? match[ 1 ] : '';
}

const packageJson = readJson( path.join( root, 'package.json' ) );
const packageLock = readJson( path.join( root, 'package-lock.json' ) );
const themeVersion = readThemeVersion();

if ( ! themeVersion ) {
	errors.push( 'style.css: missing Version header' );
}

if ( packageJson && themeVersion !== packageJson.version ) {
	errors.push(
		`Version mismatch: style.css=${ themeVersion }, package.json=${ packageJson.version }`
	);
}

if (
	packageLock &&
	packageJson &&
	packageLock.version !== packageJson.version
) {
	errors.push(
		`Version mismatch: package-lock.json=${ packageLock.version }, package.json=${ packageJson.version }`
	);
}

const blocksRoot = path.join( root, 'blocks' );
const blockSlugs = fs
	.readdirSync( blocksRoot, { withFileTypes: true } )
	.filter(
		( entry ) =>
			entry.isDirectory() &&
			fs.existsSync( path.join( blocksRoot, entry.name, 'block.json' ) )
	)
	.map( ( entry ) => entry.name )
	.sort();

for ( const slug of blockSlugs ) {
	const sourceMetadataPath = path.join( blocksRoot, slug, 'block.json' );
	const sourceMetadata = readJson( sourceMetadataPath );

	if ( sourceMetadata && sourceMetadata.name !== `child/${ slug }` ) {
		errors.push(
			`${ path.relative(
				root,
				sourceMetadataPath
			) }: expected name child/${ slug }`
		);
	}

	if ( sourceMetadata && sourceMetadata.textdomain !== 'child' ) {
		errors.push(
			`${ path.relative(
				root,
				sourceMetadataPath
			) }: expected textdomain "child"`
		);
	}

	if ( requireBuiltAssets ) {
		const buildRoot = path.join( root, 'build', slug );
		for ( const filename of [
			'block.json',
			'index.js',
			'index.asset.php',
		] ) {
			if ( ! fs.existsSync( path.join( buildRoot, filename ) ) ) {
				errors.push( `Missing build/${ slug }/${ filename }` );
			}
		}

		for ( const metadataKey of [ 'editorStyle', 'style' ] ) {
			const assetReference = sourceMetadata?.[ metadataKey ];
			if (
				typeof assetReference === 'string' &&
				assetReference.startsWith( 'file:./' )
			) {
				const assetName = assetReference.slice( 'file:./'.length );
				if ( ! fs.existsSync( path.join( buildRoot, assetName ) ) ) {
					errors.push(
						`Missing build/${ slug }/${ assetName } referenced by ${ metadataKey }`
					);
				}
			}
		}
	}
}

// Every --wp--custom--* and theme shadow token used in CSS must exist in theme.json.
const themeJson = readJson( path.join( root, 'theme.json' ) );
if ( themeJson ) {
	const toKebab = ( key ) =>
		key.replace( /([a-z0-9])([A-Z])/g, '$1-$2' ).toLowerCase();
	const definedTokens = new Set();
	const collectCustom = ( node, prefix ) => {
		for ( const [ key, value ] of Object.entries( node ) ) {
			const name = `${ prefix }--${ toKebab( key ) }`;
			if ( value && typeof value === 'object' ) {
				collectCustom( value, name );
			} else {
				definedTokens.add( name );
			}
		}
	};
	collectCustom( themeJson.settings?.custom ?? {}, '--wp--custom' );
	for ( const preset of themeJson.settings?.shadow?.presets ?? [] ) {
		definedTokens.add( `--wp--preset--shadow--${ preset.slug }` );
	}
	// Core default shadow presets stay available alongside the theme's.
	for ( const slug of [ 'natural', 'deep', 'sharp', 'outlined', 'crisp' ] ) {
		definedTokens.add( `--wp--preset--shadow--${ slug }` );
	}

	const cssFiles = [ path.join( root, 'style.css' ) ];
	const collectCss = ( dir ) => {
		if ( ! fs.existsSync( dir ) ) {
			return;
		}
		for ( const entry of fs.readdirSync( dir, { withFileTypes: true } ) ) {
			const entryPath = path.join( dir, entry.name );
			if ( entry.isDirectory() ) {
				collectCss( entryPath );
			} else if ( entry.name.endsWith( '.css' ) ) {
				cssFiles.push( entryPath );
			}
		}
	};
	collectCss( path.join( root, 'assets' ) );
	collectCss( blocksRoot );

	for ( const cssFile of cssFiles ) {
		const css = fs.readFileSync( cssFile, 'utf8' );
		for ( const [ , token ] of css.matchAll(
			/var\(\s*(--wp--(?:custom--[\w-]+|preset--shadow--[\w-]+))/g
		) ) {
			if ( ! definedTokens.has( token ) ) {
				errors.push(
					`${ path.relative(
						root,
						cssFile
					) }: ${ token } is not defined in theme.json`
				);
			}
		}
	}
}

if ( errors.length ) {
	console.error( errors.join( '\n' ) );
	process.exit( 1 );
}

console.log(
	`Validated ${ blockSlugs.length } blocks and project version ${ themeVersion }.`
);
