#!/usr/bin/env node
/**
 * Writes a version into every extension, and its changes into the changelog in its
 * readme.txt. semantic-release calls this after it has written CHANGELOG.md.
 *
 * Usage: node bin/set-version.js <version>
 */

const fs = require( 'fs' );
const path = require( 'path' );
const { root, extensions } = require( './extensions' );

/**
 * Get the lines of one version in CHANGELOG.md that are about an extension: those with
 * its folder in the scope, and those without a scope.
 *
 * @param {string} changelog Contents of CHANGELOG.md.
 * @param {string} version   Version.
 * @param {string} folder    Folder of the extension.
 * @return {string[]} Lines for readme.txt.
 */
function getChanges( changelog, version, folder ) {
	const sections = changelog.split( /^##? /m );
	const section = sections.find( ( text ) =>
		text.replace( /^\[/, '' ).startsWith( version )
	);
	const lines = ( section ?? '' )
		.split( '\n' )
		.map( ( line ) => line.match( /^\* (?:\*\*([^*]+):\*\* )?(.+)$/ ) )
		.filter(
			( match ) =>
				match && ( ! match[ 1 ] || match[ 1 ].split( /, */ ).includes( folder ) )
		)
		.map( ( [ , , text ] ) => {
			const plain = text
				.replace( /,? \(\[[0-9a-f]{7,}\]\([^)]*\)\).*$/, '' )
				.replace( /\[([^\]]+)\]\([^)]*\)/g, '$1' );
			return '* ' + plain[ 0 ].toUpperCase() + plain.slice( 1 );
		} );
	// A breaking change without a note of its own is listed twice in CHANGELOG.md.
	return [ ...new Set( lines ) ];
}

function update( file, pattern, replacement ) {
	const before = fs.readFileSync( file, 'utf8' );
	if ( ! pattern.test( before ) ) {
		throw new Error( 'Nothing to replace in ' + file );
	}
	fs.writeFileSync( file, before.replace( pattern, replacement ) );
}

function main( version = '' ) {
	if ( ! /^\d+\.\d+\.\d+(-[\w.-]+)?$/.test( version ) ) {
		throw new Error( 'Usage: node bin/set-version.js <version>' );
	}
	for ( const { folder, slug } of extensions ) {
		const readme = path.join( root, folder, 'readme.txt' );
		update(
			path.join( root, folder, slug + '.php' ),
			/^( \* Version: +).+$/m,
			'$1' + version
		);
		// Only stable versions are in the readme.txt, and each of them once.
		const hasEntry = fs
			.readFileSync( readme, 'utf8' )
			.includes( '= ' + version + ' =' );
		if ( version.includes( '-' ) || hasEntry ) {
			continue;
		}
		const changes = getChanges(
			fs.readFileSync( path.join( root, 'CHANGELOG.md' ), 'utf8' ),
			version,
			folder
		);
		const entry = [
			'= ' + version + ' =',
			'',
			...( changes.length
				? changes
				: [ '* No changes in this extension.' ] ),
		].join( '\n' );
		update( readme, /^(Stable tag: ).+$/m, '$1' + version );
		update( readme, /^== Changelog ==$/m, () => '== Changelog ==\n\n' + entry );
	}
}

if ( require.main === module ) {
	main( process.argv[ 2 ] );
}

module.exports = { getChanges };
