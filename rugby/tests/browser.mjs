/**
 * Adds the blocks and patterns in the editor, and checks the pages of the demo.
 *
 * Needs a throwaway site with Gaffr, this plugin and the content of demo/seed.php.
 *
 * SITE_URL  Site address. Default: http://localhost:8888
 * WP_CLI    Command that runs WP-CLI on the site. Default: wp
 */

import { execSync } from 'node:child_process';
import { createRequire } from 'node:module';
import { chromium } from 'playwright';

const SITE = process.env.SITE_URL || 'http://localhost:8888';
const WP = process.env.WP_CLI || 'wp';
const axe = createRequire( import.meta.url ).resolve( 'axe-core/axe.min.js' );
const failures = [];

function check( label, ok, detail = '' ) {
	console.log( ( ok ? 'ok    ' : 'FAIL  ' ) + label, ok ? '' : detail );
	if ( ! ok ) {
		failures.push( label );
	}
}

const runPHP = ( code ) => {
	const output = execSync( WP + ' eval-file -', {
		input: '<?php ' + code + ' echo "@@" . wp_json_encode( $result );',
		encoding: 'utf8',
	} );
	return JSON.parse( output.slice( output.indexOf( '@@' ) + 2 ) );
};

const browser = await chromium.launch();
const editorContext = await browser.newContext( {
	ignoreHTTPSErrors: true,
	viewport: { width: 1280, height: 1000 },
} );
const cookies = runPHP( `
	$user    = get_users( array( 'role' => 'administrator' ) )[0]->ID;
	$expires = time() + 3600;
	$token   = WP_Session_Tokens::get_instance( $user )->create( $expires );
	$result  = array(
		array( AUTH_COOKIE, wp_generate_auth_cookie( $user, $expires, 'auth', $token ) ),
		array( SECURE_AUTH_COOKIE, wp_generate_auth_cookie( $user, $expires, 'secure_auth', $token ) ),
		array( LOGGED_IN_COOKIE, wp_generate_auth_cookie( $user, $expires, 'logged_in', $token ) ),
	);
` );
await editorContext.addCookies(
	cookies.map( ( [ name, value ] ) => ( {
		name,
		value: encodeURIComponent( value ),
		url: SITE,
	} ) )
);

const problems = [];
async function openEditor( address ) {
	const page = await editorContext.newPage();
	page.on( 'pageerror', ( error ) => problems.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( message.type() === 'error' ) {
			problems.push( message.text().slice( 0, 300 ) );
		}
	} );
	await page.goto( SITE + '/wp-admin/' + address );
	await page.waitForFunction( () =>
		window.wp?.data?.select( 'core/editor' )?.getCurrentPostId?.()
	);
	await page.evaluate( () =>
		window.wp.data
			.dispatch( 'core/preferences' )
			.set( 'core/edit-post', 'welcomeGuide', false )
	);
	await page.waitForSelector( 'iframe[name="editor-canvas"]' );
	return page;
}

const select = ( page, name ) =>
	page.evaluate( ( block ) => {
		const { getBlocksByName } = window.wp.data.select( 'core/block-editor' );
		window.wp.data
			.dispatch( 'core/block-editor' )
			.selectBlock( getBlocksByName( block )[ 0 ] );
	}, name );

const page = await openEditor( 'post-new.php' );
const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );

const items = await page.evaluate( () =>
	window.wp.data
		.select( 'core/block-editor' )
		.getInserterItems( '' )
		.map( ( { title } ) => title )
		.filter( ( title ) => title.startsWith( 'Rugby' ) )
);
check( 'The inserter has five rugby blocks', items.length === 5, items );

for ( const pattern of [ 'match-report', 'live-match-tabs', 'live-match' ] ) {
	const invalid = await page.evaluate( async ( slug ) => {
		const { parse, serialize } = window.wp.blocks;
		const patterns = await window.wp.data
			.resolveSelect( 'core' )
			.getBlockPatterns();
		const { content } = patterns.find(
			( { name } ) => name === 'gaffr-rugby/' + slug
		);
		const blocks = parse( content );
		window.wp.data.dispatch( 'core/block-editor' ).resetBlocks( blocks );
		return (
			blocks.filter( ( { isValid } ) => ! isValid ).length ||
			parse( serialize( blocks ) ).length !== blocks.length
		);
	}, pattern );
	check( 'The pattern is valid: ' + pattern, ! invalid );
}

const openMenu = async () => {
	await canvas
		.locator( '.gaffr-entry-form' )
		.first()
		.getByRole( 'button', { name: 'Change type' } )
		.click();
	const names = await page
		.locator( '[role="menuitemradio"]' )
		.allInnerTexts();
	return names;
};
await select( page, 'gaffr/liveblog' );
const offered = await openMenu();
check(
	'A new rugby live blog offers rugby, and shared kinds, but not soccer',
	[ 'Try', 'TMO review', 'Yellow card', 'Halftime' ].every( ( name ) =>
		offered.includes( name )
	) && ! offered.some( ( name ) => [ 'Goal', 'VAR review' ].includes( name ) ),
	offered
);
await page
	.getByRole( 'menuitemradio', { name: '20-minute red card' } )
	.click();
check(
	'A 20-minute red card is a key event, for the timeline',
	( await canvas
		.locator( '.gaffr-entry-form' )
		.first()
		.getByRole( 'button', { name: 'Mark as key event' } )
		.getAttribute( 'aria-pressed' ) ) === 'true'
);

await select( page, 'gaffr/lineup' );
const lineup = canvas.locator( '.wp-block-gaffr-lineup' ).first();
check(
	'A lineup has fifteen places',
	( await lineup.locator( '.gaffr-lineup__player' ).count() ) === 15
);
await page.getByRole( 'button', { name: 'Change formation' } ).click();
await page.getByRole( 'menuitemradio', { name: 'Sevens' } ).click();
check(
	'It can be a seven',
	( await lineup.locator( '.gaffr-lineup__player' ).count() ) === 7
);

await page.evaluate( () => {
	const { createBlock } = window.wp.blocks;
	window.wp.data
		.dispatch( 'core/block-editor' )
		.resetBlocks( [
			createBlock( 'gaffr/lineup', {
				sport: 'rugby',
				source: 'manual',
				players: [ { name: 'Tolliver' } ],
			} ),
		] );
} );
await canvas.locator( '.gaffr-lineup__name' ).first().click();
await page
	.getByRole( 'button', { name: 'Cards and substitutions' } )
	.click();
await page.getByRole( 'combobox', { name: 'Card' } ).selectOption( 'yellow' );
check(
	'A card can be entered by hand, and a goal cannot',
	( await canvas.locator( '.gaffr-lineup__mark--yellow-card' ).count() ) ===
		1 &&
		! ( await page.getByRole( 'spinbutton', { name: 'Goals' } ).count() )
);

const soccer = await openEditor( 'post-new.php' );
await soccer.evaluate( () =>
	window.wp.data
		.dispatch( 'core/block-editor' )
		.resetBlocks( [ window.wp.blocks.createBlock( 'gaffr/liveblog' ) ] )
);
await soccer
	.frameLocator( 'iframe[name="editor-canvas"]' )
	.locator( '.gaffr-entry-form' )
	.first()
	.getByRole( 'button', { name: 'Change type' } )
	.click();
const soccerKinds = await soccer
	.locator( '[role="menuitemradio"]' )
	.allInnerTexts();
check(
	'A soccer live blog does not offer a try',
	soccerKinds.includes( 'Goal' ) && ! soccerKinds.includes( 'Try' ),
	soccerKinds
);
check( 'No errors in the console', ! problems.length, problems );

// Played, the difference and the points are there first. The bonus points come next, before
// wins, draws and losses.
const phone = await browser.newPage( {
	ignoreHTTPSErrors: true,
	viewport: { width: 390, height: 900 },
} );
await phone.goto( SITE + '/seven-tides-table/' );
const shown = [];
for ( let width = 390; width <= 900; width += 10 ) {
	await phone.setViewportSize( { width, height: 900 } );
	const headings = await phone
		.locator( '.gaffr-standings__table thead th' )
		.evaluateAll( ( cells ) =>
			cells
				.filter(
					( cell ) =>
						window.getComputedStyle( cell ).visibility === 'visible'
				)
				.map(
					( { firstElementChild: short } ) => short?.textContent
				)
				.slice( 2 )
				.join( ' ' )
		);
	if ( shown.at( -1 )?.headings !== headings ) {
		shown.push( { width, headings } );
	}
}
check(
	'A table on a phone has the most telling columns, and the bonus points next',
	shown
		.map( ( { headings } ) => headings )
		.join()
		.startsWith( 'P PD Pts,P PD BP Pts,' ),
	JSON.stringify( shown )
);
await phone.close();

for ( const width of [ 320, 1280 ] ) {
	for ( const colorScheme of [ 'light', 'dark' ] ) {
		const reader = await browser.newPage( {
			colorScheme,
			ignoreHTTPSErrors: true,
			viewport: { width, height: 900 },
		} );
		for ( const path of [
			'brackenholt-saltmarrow',
			'seven-tides-table',
			'saltmarrow-sevens',
		] ) {
			await reader.goto( SITE + '/' + path + '/' );
			await reader.addScriptTag( { path: axe } );
			const { violations } = await reader.evaluate( () =>
				window.axe.run( {
					include: [ [ '[class*="wp-block-gaffr-"]' ] ],
				} )
			);
			const isWide = await reader.evaluate(
				() =>
					document.documentElement.scrollWidth >
					document.documentElement.clientWidth
			);
			check(
				[ 'Accessible and not too wide', path, width, colorScheme ].join( ' ' ),
				! violations.length && ! isWide,
				violations.map( ( { id, nodes } ) => id + ' ' + nodes[ 0 ].html )
			);
		}
		await reader.close();
	}
}

await browser.close();
console.log( failures.length ? failures.length + ' failed' : 'All passed' );
process.exitCode = failures.length ? 1 : 0;
