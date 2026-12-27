#!/usr/bin/env node
/**
 * Zips each extension to release/<slug>.zip, without what is for development only.
 *
 * Usage: node bin/build-archive.js
 */

const fs = require( 'fs' );
const path = require( 'path' );
const { execFileSync } = require( 'child_process' );
const { root, extensions } = require( './extensions' );

const LEFT_OUT = [
	'AGENTS.md',
	'CLAUDE.md',
	'README.md',
	'demo',
	'phpcs.xml.dist',
	'phpunit.xml.dist',
	'tests',
];

const releaseDir = path.join( root, 'release' );
fs.rmSync( releaseDir, { recursive: true, force: true } );

for ( const { folder, slug } of extensions ) {
	const source = path.join( root, folder );
	if ( ! fs.existsSync( path.join( source, slug + '.php' ) ) ) {
		throw new Error( folder + '/ has no ' + slug + '.php.' );
	}
	fs.cpSync( source, path.join( releaseDir, slug ), {
		recursive: true,
		filter: ( file ) => {
			const name = path.relative( source, file );
			return ! LEFT_OUT.includes( name ) && ! /(^|\/)\./.test( name );
		},
	} );
	execFileSync( 'zip', [ '-rqX', slug + '.zip', slug ], {
		cwd: releaseDir,
		stdio: 'inherit',
	} );
	console.log( 'Wrote release/' + slug + '.zip' );
}
