/**
 * Finds the extensions: the folders with a readme.txt.
 */

const fs = require( 'fs' );
const path = require( 'path' );

const root = path.join( __dirname, '..' );

const extensions = fs
	.readdirSync( root )
	.filter( ( folder ) =>
		fs.existsSync( path.join( root, folder, 'readme.txt' ) )
	)
	.map( ( folder ) => ( { folder, slug: 'gaffr-' + folder } ) );

module.exports = { root, extensions };
