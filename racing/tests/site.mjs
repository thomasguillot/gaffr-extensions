/**
 * What the browser tests share: a site, its editor and a list of failures.
 *
 * SITE_URL  Site address. Default: http://localhost:8888
 * WP_CLI    Command that runs WP-CLI on the site. Default: wp
 * SHOTS     Folder for pictures. Default: none.
 */

import { execSync } from 'node:child_process';
import { createRequire } from 'node:module';
import { chromium } from 'playwright';

export const SITE = process.env.SITE_URL || 'http://localhost:8888';
const WP = process.env.WP_CLI || 'wp';
export const axe = createRequire( import.meta.url ).resolve( 'axe-core/axe.min.js' );
export const { SHOTS } = process.env;
const failures = [];

export function check( label, ok, detail = '' ) {
	console.log( ( ok ? 'ok    ' : 'FAIL  ' ) + label, ok ? '' : detail );
	if ( ! ok ) {
		failures.push( label );
	}
}

export const runPHP = ( code ) => {
	const output = execSync( WP + ' eval-file -', {
		input: '<?php ' + code + ' echo "@@" . wp_json_encode( $result );',
		encoding: 'utf8',
	} );
	return JSON.parse( output.slice( output.indexOf( '@@' ) + 2 ) );
};

export const browser = await chromium.launch();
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

export const problems = [];
export async function openEditor( address ) {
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

export async function end() {
	check( 'The editor has no errors', problems.length === 0, problems );
	await browser.close();
	console.log( failures.length ? failures.length + ' failed' : 'All passed' );
	process.exit( failures.length ? 1 : 0 );
}
