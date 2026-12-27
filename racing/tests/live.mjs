/**
 * Follows a race with an editor and a reader who have the page open at the same time.
 *
 * Needs a throwaway site with Gaffr and this plugin. It makes its own posts and deletes
 * them. See site.mjs for the settings.
 */

import { SHOTS, SITE, axe, browser, check, end, openEditor, problems, runPHP } from './site.mjs';

const RESULTS = 'gaffr-racing/results';
const LIVEBLOG = 'racing-live-test-1';

/**
 * Publish a post with a live blog that is live.
 *
 * @param {string}   title   Title.
 * @param {Object[]} results Attributes of the tables.
 * @return {{id: number, url: string}} Post.
 */
const makePost = ( title, results ) =>
	runPHP( `
	$content = get_comment_delimited_block_content( 'gaffr/liveblog', array( 'liveblogId' => '${ LIVEBLOG }', 'sport' => 'racing' ), '' );
	foreach ( json_decode( base64_decode( '${ Buffer.from( JSON.stringify( results ) ).toString( 'base64' ) }' ), true ) as $attributes ) {
		$content .= get_comment_delimited_block_content( '${ RESULTS }', $attributes, '' );
	}
	$content .= str_repeat( '<!-- wp:paragraph --><p>Some more about this race.</p><!-- /wp:paragraph -->', 40 );
	$id = wp_insert_post( wp_slash( array( 'post_title' => '${ title }', 'post_status' => 'publish', 'post_content' => $content ) ) );
	gaffr_update_state( $id, '${ LIVEBLOG }', array( 'status' => 'live' ) );
	$result = array( 'id' => $id, 'url' => get_permalink( $id ) );
` );

const publishElsewhere = ( id, entry ) =>
	runPHP(
		`$result = gaffr_save_entry( ${ id }, '${ LIVEBLOG }', json_decode( '${ JSON.stringify( entry ) }', true ) )['id'];`
	);

const updateElsewhere = ( id, names ) =>
	runPHP(
		`wp_set_current_user( get_users( array( 'role' => 'administrator' ) )[0]->ID ); $result = gaffr_update_follower( ${ id }, '${ LIVEBLOG }', '${ RESULTS }', array( 'rows' => array_map( static fn( $name ) => array( 'name' => $name ), json_decode( '${ JSON.stringify( names ) }' ) ) ) );`
	);

const getSaved = ( id ) =>
	runPHP( `$result = array( 'html' => wp_strip_all_tags( str_replace( '</td>', ' ', implode( preg_match( '#<figure.*?</figure>#s', get_post( ${ id } )->post_content, $found ) ? $found : array() ) ) ), 'rows' => gaffr_find_block_follower( get_post( ${ id } )->post_content, '${ LIVEBLOG }', '${ RESULTS }' )['rows'] );` );

async function openReader( url, options = {} ) {
	const context = await browser.newContext( {
		ignoreHTTPSErrors: true,
		viewport: { width: 390, height: 800 },
		...options,
	} );
	const page = await context.newPage();
	const isAnswer = ( response ) => response.url().includes( '/updates' );
	page.requests = 0;
	page.on( 'request', ( request ) => {
		if ( request.url().includes( '/updates' ) ) {
			page.requests++;
			page.lastRequest = Date.now();
		}
	} );
	// After the end there is none.
	const first = page.waitForResponse( isAnswer, { timeout: 4000 } ).catch( () => {} );
	await page.goto( url );
	await first;
	await page.waitForTimeout( 200 );
	// What an open page does when it is back online, which saves the wait of a minute.
	// A page asks at most once in five seconds.
	page.poll = async () => {
		await page.waitForTimeout(
			Math.max( 0, 5200 - ( Date.now() - page.lastRequest ) )
		);
		const answer = page.waitForResponse( isAnswer );
		await page.evaluate( () =>
			window.dispatchEvent( new window.Event( 'online' ) )
		);
		await answer;
		await page.waitForTimeout( 150 );
	};
	page.read = ( table = 0 ) =>
		page.evaluate(
			( index ) =>
				Array.from(
					document
						.querySelectorAll( '.gaffr-racing-results__table' )
						[ index ].querySelectorAll( '.gaffr-racing-results__row' ),
					( row ) =>
						( row.querySelector(
							'.gaffr-racing-results__position [aria-hidden]'
						) ?? row.querySelector( '.gaffr-racing-results__position' ) )
							.textContent +
						' ' +
						row
							.querySelector( '.gaffr-racing-results__main' )
							.textContent.split( ' ' )[ 0 ]
							.replace( ',', '' )
				).join( ', ' ),
			table
		);
	return page;
}

const editors = {};
async function open( id ) {
	const page = await openEditor( 'post.php?post=' + id + '&action=edit' );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	const form = canvas.locator( '.gaffr-liveblog__composer .gaffr-entry-form' );
	await form.waitFor();
	const choose = async ( target, type ) => {
		await target.getByRole( 'button', { name: 'Change type' } ).click();
		await page
			.getByRole( 'menuitemradio', { name: type, exact: true } )
			.click();
	};
	const publish = async ( type, driver, value ) => {
		await choose( form, type );
		if ( driver ) {
			await form.getByRole( 'combobox' ).fill( driver );
			await form
				.getByRole( 'option' )
				.first()
				.click( { timeout: 3000 } )
				.catch( () => {} );
		}
		if ( value ) {
			await form.locator( '.gaffr-entry-form__value input' ).fill( value );
		}
		const saved = page.waitForResponse(
			( response ) =>
				/entries/.test( response.url() ) &&
				response.request().method() === 'POST'
		);
		await form.getByRole( 'button', { name: 'Publish Entry' } ).click();
		await saved;
	};
	editors[ id ] = page;
	return { page, canvas, form, choose, publish };
}

const waitFor = async ( getValue, wanted ) => {
	for ( let tries = 0; tries < 60; tries++ ) {
		const value = await getValue();
		if ( value === wanted ) {
			return value;
		}
		await new Promise( ( resolve ) => setTimeout( resolve, 250 ) );
	}
	return getValue();
};
const setStatus = async ( page, status ) => {
	await page
		.frameLocator( 'iframe[name="editor-canvas"]' )
		.getByRole( 'button', { name: 'Change status' } )
		.first()
		.click();
	await page
		.getByRole( 'menuitemradio', { name: status, exact: true } )
		.click();
};
const save = ( page ) =>
	page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );
const isPostDirty = ( page ) =>
	page.evaluate( () =>
		window.wp.data.select( 'core/editor' ).isEditedPostDirty()
	);

const paste = ( target, text ) =>
	target.evaluate( ( element, plain ) => {
		const clipboardData = new DataTransfer();
		clipboardData.setData( 'text/plain', plain );
		element.dispatchEvent(
			new ClipboardEvent( 'paste', {
				bubbles: true,
				cancelable: true,
				clipboardData,
			} )
		);
	}, text );

// A circuit race, from the grid to the finish.
const circuit = makePost( 'Live test: circuit', [
	{
		caption: 'Race',
		columns: [ 'change', 'number', 'team', 'grid', 'gap', 'pits', 'best' ],
		rows: [ 'Ann', 'Bob', 'Cy', 'Dee' ].map( ( name, index ) => ( {
			name,
			number: String( index + 1 ),
			grid: String( index + 1 ),
			team: 'Quillgate',
		} ) ),
	},
	{ caption: 'Qualifying', rows: [ { name: 'Dee' }, { name: 'Ann' } ] },
] );
{
	const { page, canvas, form, choose, publish } = await open( circuit.id );
	const reader = await openReader( circuit.url );
	const table = canvas.locator( '.wp-block-gaffr-racing-results' ).first();
	const readEditor = () =>
		table
			.locator( '[data-cell$=".name"]' )
			.evaluateAll( ( cells ) =>
				cells.map( ( { value } ) => value ).join( ' ' )
			);

	check(
		'The editor says that the table follows the live blog, and only that one',
		( await canvas
			.getByText( 'These results follow the live blog.' )
			.count() ) === 1
	);
	await reader.evaluate( () => {
		document.querySelectorAll( '[data-gaffr-key]' ).forEach( ( row ) => {
			row.isOld = true;
		} );
		document.querySelector( '.gaffr-racing-results__scroll' ).focus();
		window.scrollTo( 0, 500 );
		window.messages = [];
		new MutationObserver( ( [ { target } ] ) => {
			if ( target.textContent ) {
				window.messages.push( target.textContent );
			}
		} ).observe( document.querySelector( '#gaffr-announcer' ), {
			childList: true,
		} );
	} );

	check(
		'The first field is for a lap',
		( await form
			.getByRole( 'textbox', { name: 'Lap or time' } )
			.getAttribute( 'placeholder' ) ) === 'Lap'
	);
	await form.getByRole( 'textbox', { name: 'Lap or time' } ).fill( '23' );
	await publish( 'Overtake', 'Cy', '1' );
	check(
		'A number alone is a lap in the editor',
		await canvas
			.locator( '[data-entry]' )
			.getByText( 'Lap 23', { exact: true } )
			.waitFor()
			.then( () => true )
	);
	await reader.poll();
	check(
		'An overtake reaches an open page',
		( await reader.read() ) === '1 Cy, 2 Ann, 3 Bob, 4 Dee',
		await reader.read()
	);
	check(
		'The other table stays as typed',
		( await reader.read( 1 ) ) === '1 Dee, 2 Ann'
	);
	const stays = await reader.evaluate( () => ( {
		rows: Array.from(
			document
				.querySelector( '.gaffr-racing-results__table' )
				.querySelectorAll( '[data-gaffr-key]' )
		).every( ( row ) => row.isOld ),
		focus: document.activeElement.className,
		scroll: window.scrollY,
		sliding: document.getAnimations().length,
	} ) );
	check(
		'The rows are the same elements, and the focus and the place on the page stay',
		stays.rows &&
			stays.focus === 'gaffr-racing-results__scroll' &&
			Math.abs( stays.scroll - 500 ) < 200,
		JSON.stringify( stays )
	);
	check( 'The rows slide to their places', stays.sliding >= 3, stays.sliding );
	const messages = await reader.evaluate( () => window.messages );
	check(
		'A screen reader hears one short message',
		messages.length === 1 && messages[ 0 ].length < 40,
		messages
	);
	// The open page can hold it back until the reader wants to see it.
	const arriving = await openReader( circuit.url );
	check(
		'And on the page',
		await arriving
			.locator( '.gaffr-liveblog__entry' )
			.getByText( 'Lap 23', { exact: true } )
			.first()
			.waitFor()
			.then( () => true )
	);
	check(
		'The table in the editor changes too, and the post does not',
		( await waitFor( readEditor, 'Cy Ann Bob Dee' ) ) === 'Cy Ann Bob Dee' &&
			! ( await isPostDirty( page ) )
	);

	const entry = canvas.locator( '[data-entry]' ).first();
	await entry.getByRole( 'button', { name: 'Options' } ).click();
	await page.getByRole( 'menuitem', { name: 'Edit' } ).click();
	const editing = canvas.locator( '.is-editing .gaffr-entry-form' );
	await editing.locator( '.gaffr-entry-form__value input' ).fill( '2' );
	await editing.getByRole( 'button', { name: 'Save Entry' } ).click();
	await editing.waitFor( { state: 'detached' } );
	await reader.poll();
	check(
		'A corrected entry corrects the table',
		( await reader.read() ) === '1 Ann, 2 Cy, 3 Bob, 4 Dee',
		await reader.read()
	);

	await publish( 'Overtake', 'Zoe', '1' );
	check(
		'The editor reads why an entry changes nothing',
		await canvas
			.getByText( 'Not in the results, which have nobody' )
			.first()
			.waitFor()
			.then( () => true )
	);
	await publish( 'Retirement', 'Ann', 'Gearbox' );
	await publish( 'Fastest lap', 'Bob', '1:21.500' );
	await publish( 'Pit stop', 'Dee' );
	await publish( 'Safety car' );
	await reader.poll();
	const row = ( name ) =>
		reader.locator( `[data-gaffr-key="${ name }"]` ).first();
	check(
		'A retirement, a fastest lap and a pit stop',
		( await reader.read() ) === '1 Cy, 2 Bob, 3 Dee, DNF Ann' &&
			( await row( 'ann' ).innerText() ).includes( 'Gearbox' ) &&
			( await row( 'bob' )
				.locator( '.gaffr-racing-results__fastest' )
				.count() ) === 1 &&
			( await row( 'dee' )
				.locator( '.gaffr-racing-results__pits' )
				.textContent() ) === '1',
		await reader.read()
	);
	if ( SHOTS ) {
		await page.screenshot( { path: SHOTS + '/live-editor.png' } );
	}

	await paste(
		table.locator( '[data-cell="0.name"]' ),
		'Pos\tDriver\tGap\n1\tDee\t\n2\tCy\t+0.8\n3\tBob\t+4.1\nDNF\tAnn\t'
	);
	await reader.poll();
	check(
		'A pasted order waits for Update Results',
		( await reader.read() ).startsWith( '1 Cy' ) &&
			! ( await isPostDirty( page ) )
	);
	if ( SHOTS ) {
		await page.screenshot( { path: SHOTS + '/live-editor-changes.png' } );
	}
	await table.getByRole( 'button', { name: 'Update Results' } ).click();
	await page.getByText( 'Results updated.' ).first().waitFor();
	await reader.poll();
	check(
		'It then reaches readers without saving the post',
		( await reader.read() ) === '1 Dee, 2 Cy, 3 Bob, DNF Ann' &&
			( await row( 'cy' ).innerText() ).includes( '+0.8' ) &&
			! ( await isPostDirty( page ) ),
		await reader.read()
	);
	await publish( 'Overtake', 'Bob', '2' );
	await reader.poll();
	check(
		'Only later entries change it',
		( await reader.read() ) === '1 Dee, 2 Bob, 3 Cy, DNF Ann',
		await reader.read()
	);

	await waitFor( readEditor, 'Dee Bob Cy Ann' );
	await table.locator( '[data-cell="2.gap"]' ).fill( '+9' );
	await table.locator( '[data-cell="1.gap"]' ).fill( '+5' );
	await page.keyboard.press( 'ControlOrMeta+z' );
	check(
		'Undo takes back a change that is not published',
		( await table.locator( '[data-cell="1.gap"]' ).inputValue() ) === '' &&
			( await table.locator( '[data-cell="2.gap"]' ).inputValue() ) === '+9'
	);
	await page.keyboard.press( 'ControlOrMeta+Shift+z' );
	check(
		'Redo brings it again',
		( await table.locator( '[data-cell="1.gap"]' ).inputValue() ) === '+5'
	);
	let hasAsked = false;
	page.once( 'dialog', ( dialog ) => {
		hasAsked = dialog.type() === 'beforeunload';
		dialog.accept();
	} );
	await page.reload();
	await form.waitFor();
	await table.getByRole( 'button', { name: 'Update Results' } ).waitFor();
	check(
		'The browser asks before a change is lost, and it is still there after that',
		hasAsked &&
			( await table.locator( '[data-cell="1.gap"]' ).inputValue() ) === '+5' &&
			( await table.locator( '[data-cell="2.gap"]' ).inputValue() ) === '+9'
	);

	publishElsewhere( circuit.id, {
		kind: 'racing-overtake',
		player: 'Cy',
		value: '1',
	} );
	await table
		.getByText( 'Entries that came in since you started' )
		.waitFor( { timeout: 15000 } );
	await table.getByRole( 'button', { name: 'Update Results' } ).click();
	await reader.poll();
	check(
		'An entry that came in meanwhile counts on top',
		( await reader.read() ) === '1 Cy, 2 Dee, 3 Bob, DNF Ann',
		await reader.read()
	);

	await waitFor( readEditor, 'Cy Dee Bob Ann' );
	await table.locator( '[data-cell="0.pits"]' ).fill( '3' );
	updateElsewhere( circuit.id, [ 'Bob', 'Dee', 'Cy', 'Ann' ] );
	await table
		.getByRole( 'button', { name: 'Keep Mine' } )
		.waitFor( { timeout: 15000 } );
	await publish( 'Overtake', 'Dee', '1' );
	await table.getByRole( 'button', { name: 'Keep Mine' } ).click();
	await reader.poll();
	check(
		'Keep Mine replaces the table of someone else, and no entry',
		( await reader.read() ) === '1 Dee, 2 Cy, 3 Bob, DNF Ann',
		await reader.read()
	);
	await waitFor( readEditor, 'Dee Cy Bob Ann' );
	await table.locator( '[data-cell="0.pits"]' ).fill( '4' );
	updateElsewhere( circuit.id, [ 'Dee', 'Bob', 'Cy', 'Ann' ] );
	await table
		.getByRole( 'button', { name: 'Use Theirs' } )
		.click( { timeout: 15000 } );
	check(
		'Use Theirs takes that of someone else',
		( await waitFor( readEditor, 'Dee Bob Cy Ann' ) ) === 'Dee Bob Cy Ann',
		await readEditor()
	);
	await publish( 'Overtake', 'Cy', '1' );

	const last = canvas.locator( '[data-entry]' ).first();
	await waitFor( () => last.innerText().then( ( text ) => text.includes( 'Cy' ) ), true );
	await last.getByRole( 'button', { name: 'Options' } ).click();
	await page.getByRole( 'menuitem', { name: 'Delete' } ).click();
	await page.getByText( 'Entry deleted.' ).first().waitFor();
	await reader.poll();
	const open_ = await reader.read();
	const context = await browser.newContext( {
		ignoreHTTPSErrors: true,
		javaScriptEnabled: false,
	} );
	const still = await context.newPage();
	await still.goto( circuit.url );
	const printed = await still
		.locator( '.gaffr-racing-results__table' )
		.first()
		.locator( '[data-gaffr-key]' )
		.evaluateAll( ( rows ) => rows.map( ( { dataset } ) => dataset.gaffrKey ).join( ' ' ) );
	check(
		'A deleted entry takes its change back, and a page without scripts has the same',
		open_ === '1 Dee, 2 Bob, 3 Cy, 4 Ann' && printed === 'dee bob cy ann',
		open_ + ' / ' + printed
	);

	const calm = await openReader( circuit.url, { reducedMotion: 'reduce' } );
	await publish( 'Overtake', 'Cy', '1' );
	await calm.poll();
	check(
		'Nothing slides for less motion',
		( await calm.read() ).startsWith( '1 Cy' ) &&
			( await calm.evaluate( () => document.getAnimations().length ) ) === 0
	);
	await calm.addScriptTag( { path: axe } );
	const found = await calm.evaluate( async () =>
		( await window.axe.run( { include: [ '.wp-block-gaffr-racing-results' ] } ) ).violations.map( ( { id } ) => id )
	);
	check( 'axe-core finds nothing after an update', ! found.length, found );

	await choose( canvas.locator( '.gaffr-liveblog__composer .gaffr-entry-form' ), 'Safety car' );
	check(
		'Only a Type that needs them has the fields',
		( await canvas
			.locator( '.gaffr-liveblog__composer .gaffr-entry-form' )
			.getByRole( 'combobox' )
			.count() ) === 0
	);

	await page.keyboard.press( 'Escape' );
	await setStatus( page, 'Ended' );
	await table
		.getByText( 'Save the post to keep these results in it.' )
		.waitFor();
	check(
		'After the end the results are in the block, and the post can be saved',
		await isPostDirty( page )
	);
	await save( page );
	await table.getByText( 'the post has these results' ).waitFor( { timeout: 15000 } );
	const final = getSaved( circuit.id );
	check(
		'Saving keeps them in the post, with the plain table for a site without this plugin',
		/1\s+Cy.*2\s+Dee.*3\s+Bob.*4\s+Ann/s.test( final.html ) &&
			final.rows.map( ( { name } ) => name ).join() === 'Cy,Dee,Bob,Ann' &&
			! ( await isPostDirty( page ) ),
		JSON.stringify( final )
	);
	if ( SHOTS ) {
		await table.evaluate( ( element ) =>
			element.scrollIntoView( { block: 'center' } )
		);
		await page.screenshot( { path: SHOTS + '/live-editor-ended.png' } );
	}
	await reader.poll();
	const { requests } = reader;
	await reader.evaluate( () => window.dispatchEvent( new window.Event( 'online' ) ) );
	await reader.waitForTimeout( 3500 );
	check( 'After the end nobody asks', reader.requests === requests );

	await publish( 'Disqualified', 'Cy', 'Ride height' );
	await table
		.getByText( 'Save the post to keep these results in it.' )
		.waitFor( { timeout: 15000 } );
	await save( page );
	await table.getByText( 'the post has these results' ).waitFor( { timeout: 15000 } );
	await publish( 'Pit stop', 'Dee' );
	await setStatus( page, 'Live' );
	await publish( 'Pit stop', 'Dee' );
	const later = await openReader( circuit.url );
	check(
		'A later entry counts, and none counts twice when the live blog goes on',
		( await later.read() ) === '1 Dee, 2 Bob, 3 Ann, DSQ Cy' &&
			( await later
				.locator( '[data-gaffr-key="dee"] .gaffr-racing-results__pits' )
				.first()
				.textContent() ) === '2' &&
			/1\s+Dee.*DSQ\s+Cy/s.test( getSaved( circuit.id ).html ),
		( await later.read() ) + JSON.stringify( getSaved( circuit.id ) )
	);
}

// An endurance race: two cars with one name, crews, and a ranking for each class.
const endurance = makePost( 'Live test: endurance', [
	{
		columns: [ 'number', 'crew', 'class', 'laps' ],
		groupByClass: true,
		rows: [
			{ class: 'Prototype', number: '8', name: 'Quillgate', crew: 'Varnholt / Solvane' },
			{ class: 'Prototype', number: '7', name: 'Quillgate', crew: 'Immerling / Ashgrove' },
			{ class: 'Grand touring', number: '63', name: 'Pellworth', crew: 'Marrable' },
			{ class: 'Grand touring', number: '92', name: 'Brindlecott', crew: 'Osterby' },
		],
	},
] );
{
	const { page, canvas, form, choose, publish } = await open( endurance.id );
	const reader = await openReader( endurance.url );
	await choose( form, 'Overtake' );
	await form.getByRole( 'combobox' ).fill( 'quill' );
	await form.getByRole( 'option' ).first().waitFor();
	const options = await form.getByRole( 'option' ).allInnerTexts();
	check(
		'Two cars with one name are told apart',
		options.length === 2 &&
			options[ 0 ].startsWith( '8 Quillgate' ) &&
			options[ 1 ].includes( 'Ashgrove' ),
		options
	);
	if ( SHOTS ) {
		await page.screenshot( { path: SHOTS + '/live-editor-driver.png' } );
	}
	await publish( 'Overtake', '7 Quill', '1' );
	await publish( 'Overtake', 'Brind', '1' );
	await reader.poll();
	const order = await reader
		.locator( '.gaffr-racing-results__number' )
		.allInnerTexts();
	check(
		'Each class has its own places',
		order.join( ' ' ) === 'No. 7 8 92 63' ||
			( await reader
				.locator( '[data-gaffr-key]' )
				.evaluateAll( ( rows ) =>
					rows.map( ( { dataset } ) => dataset.gaffrKey ).join( ', ' )
				) ) === '7 quillgate, quillgate, brindlecott, pellworth',
		order
	);
	const table = canvas.locator( '.wp-block-gaffr-racing-results' ).first();
	await paste(
		table.locator( '[data-cell="0.name"]' ),
		'Pos\tNo\tDriver\tGap\n1\t8\tVarnholt\t\n2\t7\tImmerling\t+12.1\n3\t63\tMarrable\t+2 laps'
	);
	await table
		.getByText( 'Not in what you pasted, and still in the table: Brindlecott.' )
		.waitFor();
	if ( SHOTS ) {
		await page.screenshot( { path: SHOTS + '/live-editor-paste.png' } );
	}
	await table.getByRole( 'button', { name: 'Update Results' } ).click();
	await reader.poll();
	const pasted = await reader.locator( '.gaffr-racing-results__table' ).innerText();
	check(
		'A paste without some cars and columns loses none of them',
		[ 'Osterby', '92', 'Quillgate', 'Ashgrove', '+12.1', 'Prototype', 'Grand touring' ].every(
			( text ) => pasted.toLowerCase().includes( text.toLowerCase() )
		),
		pasted
	);
	await paste(
		table.locator( '[data-cell="0.name"]' ),
		'Pos\tNo\tDriver\n1\t7\tQuillgate\n2\t8\tQuillgate\n3\t92\tBrindlecott\n4\t63\tPellworth'
	);
	await table.getByRole( 'button', { name: 'Update Results' } ).click();
	await reader.poll();
	await publish( 'Retirement', 'Pellworth', 'Fire' );
	await reader.poll();
	check(
		'A car that is out stays in its class',
		( await reader.read() ) === '1 Quillgate, 2 Quillgate, 1 Brindlecott, DNF Pellworth',
		await reader.read()
	);
}

// A rally: the overall table is pasted after each stage.
const rally = makePost( 'Live test: rally', [
	{
		caption: 'Overall',
		columns: [ 'change', 'crew', 'time', 'gap' ],
		rows: [
			{ name: 'Solvane', crew: 'Rourke', time: '1:21:32.9' },
			{ name: 'Ondaro', crew: 'Brandvane', time: '1:21:33.3', gap: '+0.4' },
		],
	},
	{ caption: 'Stage 9', source: 'manual', columns: [ 'time' ], rows: [ { name: 'Ondaro', time: '9:51.6' } ] },
] );
{
	const { page, canvas, publish } = await open( rally.id );
	const reader = await openReader( rally.url );
	const table = canvas.locator( '.wp-block-gaffr-racing-results' ).first();
	await publish( 'Stage finish' );
	await paste(
		table.locator( '[data-cell="0.name"]' ),
		'Pos\t+/-\tDriver / Co-driver\tTotal time\tDiff 1st\n1\t+1\tOndaro / Brandvane\t1:31:24.9\t\n2\t-1\tSolvane / Rourke\t1:31:27.0\t+2.1'
	);
	await page.keyboard.press( 'Escape' );
	await table.locator( '[data-cell="0.name"]' ).focus();
	await page.keyboard.press( 'ControlOrMeta+Enter' );
	await page.getByText( 'Results updated.' ).first().waitFor();
	await reader.poll();
	check(
		'A new overall table, published with the keyboard',
		( await reader.read() ) === '1 Ondaro, 2 Solvane' &&
			( await reader.read( 1 ) ) === '1 Ondaro',
		await reader.read()
	);
	await publish( 'Retirement', 'Rourke', 'Suspension' );
	await reader.poll();
	check(
		'A co-driver is enough to find the car',
		( await reader.read() ) === '1 Ondaro, DNF Solvane',
		await reader.read()
	);

	await paste(
		table.locator( '[data-cell="0.name"]' ),
		'Pos\tDriver\n1\tVeik\n2\tMerrick'
	);
	check(
		'A paste about other cars says that it replaced the table',
		await table
			.getByText( 'Most of these drivers were not in the table' )
			.waitFor()
			.then( () => true )
	);
	await table.getByRole( 'button', { name: 'Discard Changes' } ).click();
	await publish( 'Penalty', 'Ondaro' );
	runPHP(
		`$result = gaffr_update_state( ${ rally.id }, '${ LIVEBLOG }', array( 'status' => 'ended' ) );`
	);
	const returning = await open( rally.id );
	const theirs = returning.canvas
		.locator( '.wp-block-gaffr-racing-results' )
		.first();
	const keep = theirs.getByRole( 'button', { name: 'Keep in Post' } );
	await keep.waitFor();
	const wasClean = ! ( await isPostDirty( returning.page ) );
	await keep.click();
	await theirs.getByText( 'Save the post to keep these results' ).waitFor();
	check(
		'Who opens the post after the end has a button for the results',
		wasClean && ( await isPostDirty( returning.page ) )
	);
	await returning.page.close();
	runPHP(
		`$result = gaffr_update_state( ${ rally.id }, '${ LIVEBLOG }', array( 'status' => 'live' ) );`
	);

	await table.locator( '[data-cell="0.name"]' ).click();
	await page.mouse.move( 300, 300 );
	await page.mouse.move( 340, 340 );
	await page.getByRole( 'button', { name: 'Change source' } ).click();
	await page.getByRole( 'menuitemradio', { name: 'Entered manually' } ).click();
	const typed = await page.evaluate( ( name ) => {
		const { getBlock, getBlocksByName } = window.wp.data.select( 'core/block-editor' );
		return getBlock( getBlocksByName( name )[ 0 ] ).attributes;
	}, RESULTS );
	check(
		'Entered manually keeps the table as it is now, in the post',
		typed.source === 'manual' &&
			typed.rows[ 0 ].name === 'Ondaro' &&
			typed.rows[ 1 ].state === 'dnf',
		JSON.stringify( typed )
	);
	await table.locator( '[data-cell="0.name"]' ).fill( 'Ondaro-Bell' );
	await save( page );
	await page.getByRole( 'button', { name: 'Change source' } ).click();
	await page.getByRole( 'menuitemradio', { name: 'Live blog' } ).click();
	await save( page );
	await publish( 'Penalty', 'Ondaro-Bell' );
	const after = await openReader( rally.url );
	check(
		'Going back to the live blog keeps what was typed, over an older update',
		( await after.read() ) === '1 Ondaro-Bell, DNF Solvane',
		await after.read()
	);
}

// Quiet laps, points, and corrections after the end.
const quiet = makePost( 'Live test: quiet laps', [
	{
		total: '52',
		labels: { name: 'Team' },
		columns: [ 'number', 'gap', 'points' ],
		rows: [ 'Ann', 'Bob', 'Cy', 'Dee' ].map( ( name, index ) => ( {
			name,
			number: String( index + 1 ),
			points: String( 25 - index * 5 ),
		} ) ),
	},
] );
{
	const { page, canvas, form, publish } = await open( quiet.id );
	const reader = await openReader( quiet.url );
	const table = canvas.locator( '.wp-block-gaffr-racing-results' ).first();
	const counter = canvas.getByRole( 'group', { name: 'Lap', exact: true } );
	const field = counter.getByRole( 'textbox' );
	const lap = form.getByRole( 'textbox', { name: 'Lap or time' } );
	const plus = counter.getByRole( 'button', { name: 'Lap: one more' } );
	const minus = counter.getByRole( 'button', { name: 'Lap: one less' } );
	const readLine = async () => {
		await reader.poll();
		return reader.locator( '.gaffr-racing-results__progress' ).textContent();
	};
	let sent = 0;
	page.on( 'request', ( request ) => {
		sent += request.postData()?.includes( '"count":{' ) ? 1 : 0;
	} );
	const isPublished = () => counter.getByText( 'Published', { exact: true } ).waitFor();

	await lap.fill( '40' );
	await publish( 'Overtake', 'Ann', '1' );
	await waitFor( () => field.inputValue(), '40' );
	check( 'The line has the lap of the entry', ( await readLine() ) === 'Lap 40 of 52' );
	check( 'The next entry starts with it', ( await lap.inputValue() ) === '40' );
	await lap.press( 'ArrowUp' );
	await lap.press( 'ArrowUp' );
	await lap.press( 'ArrowDown' );
	check( 'The arrow keys count', ( await lap.inputValue() ) === '41' );
	await lap.fill( '' );

	await plus.click();
	await plus.click();
	await plus.click();
	const isWaiting = await counter.getByText( 'Not published yet' ).isVisible();
	await minus.click();
	await isPublished();
	check(
		'Clicks are published once, after the last one',
		isWaiting && sent === 1 && ( await readLine() ) === 'Lap 42 of 52',
		sent + ' ' + ( await readLine() )
	);
	await plus.click();
	await minus.click();
	await page.waitForTimeout( 1500 );
	check( 'A click that is taken back is not sent', sent === 1, sent );
	const sizes = [ await plus.boundingBox(), await minus.boundingBox() ];
	check(
		'The buttons are large enough to tap',
		sizes.every( ( { width, height } ) => width >= 40 && height >= 40 ),
		JSON.stringify( sizes )
	);
	await field.fill( '39' );
	await field.press( 'Enter' );
	await isPublished();
	check( 'A typed number can go back', ( await readLine() ) === 'Lap 39 of 52' );
	await field.fill( '61' );
	await field.press( 'Enter' );
	await table.getByText( 'The live blog is at 61.' ).waitFor( { timeout: 15000 } );
	check( 'A lap above the total has no total for readers', ( await readLine() ) === 'Lap 61' );
	await field.focus();
	await field.press( 'ArrowDown' );
	await field.fill( '43' );
	await field.press( 'Tab' );
	await isPublished();
	check( 'It works with the keyboard', ( await readLine() ) === 'Lap 43 of 52' );
	const messages = await reader
		.locator( '#gaffr-announcer' )
		.textContent();
	check( 'A screen reader hears no laps', ! /lap/i.test( messages ), messages );
	runPHP(
		`$count = array( array( 43, time() - 105, 0 ) ); foreach ( gaffr_get_entries( ${ quiet.id }, '${ LIVEBLOG }' ) as $entry ) { gaffr_save_entry( ${ quiet.id }, '${ LIVEBLOG }', array( 'date' => time() - 300 ), $entry['id'] ); } update_post_meta( ${ quiet.id }, '_gaffr_liveblog_count_${ LIVEBLOG }', $count ); $result = true;`
	);
	const before = await readLine();
	const { requests } = reader;
	const isLate = await reader
		.locator( '.gaffr-racing-results__progress' )
		.getByText( 'Live', { exact: true } )
		.waitFor( { timeout: 40000 } )
		.then( () => true );
	check(
		'An old lap goes by itself, without a request',
		before === 'Lap 43 of 52' && isLate && reader.requests === requests,
		before + ' ' + ( reader.requests - requests )
	);

	// Whatever the text beside the buttons says, nothing moves under the pointer.
	const measure = () =>
		canvas.locator( 'body' ).evaluate( ( body ) =>
			[
				'.gaffr-counter button:first-of-type',
				'.gaffr-counter input',
				'.gaffr-counter button:last-of-type',
				'.gaffr-entry-form',
				'.gaffr-racing-results__table',
			].map( ( selector ) => {
				const { left, top, width } = body
					.querySelector( selector )
					.getBoundingClientRect();
				const from = body
					.querySelector( '.gaffr-liveblog__header' )
					.getBoundingClientRect();
				return [ left - from.left, top - from.top, width ].join();
			} )
		);
	const count = async ( number ) => {
		await field.fill( String( number ) );
		await field.press( 'Enter' );
		await isPublished();
	};
	const address = '**/gaffr/v1/liveblogs/*/' + LIVEBLOG + '?*';
	const goThroughStates = async () => {
		const seen = {};
		const look = async ( state ) => {
			await counter.getByText( state, { exact: true } ).waitFor();
			seen[ state ] = await measure();
		};
		await count( 9 );
		await look( 'Published' );
		await plus.click();
		await look( 'Not published yet' );
		await isPublished();
		seen[ '10' ] = await measure();
		await count( 99 );
		await plus.click();
		await isPublished();
		seen[ '100, above the total' ] = await measure();
		let isFailing = false;
		await page.route( address, async ( route ) => {
			if ( ! route.request().postData()?.includes( '"count":{' ) ) {
				return route.fallback();
			}
			if ( isFailing ) {
				return route.abort();
			}
			await new Promise( ( resolve ) => setTimeout( resolve, 1200 ) );
			return route.fallback();
		} );
		await plus.click();
		await look( 'Publishing…' );
		await isPublished();
		isFailing = true;
		await plus.click();
		await look( 'Could not be published' );
		await page.unroute( address );
		// The request that was stopped on purpose.
		problems.splice(
			0,
			problems.length,
			...problems.filter( ( problem ) => ! problem.includes( 'ERR_FAILED' ) )
		);
		await field.press( 'Enter' );
		await isPublished();
		const places = Object.values( seen ).map( ( place ) => place.join( ' ' ) );
		return places.every( ( place ) => place === places[ 0 ] )
			? ''
			: JSON.stringify( seen, null, 1 );
	};
	const setDirection = ( dir ) =>
		canvas.locator( 'body' ).evaluate( ( body, direction ) => {
			body.ownerDocument.documentElement.dir = direction;
		}, dir );
	const moved = [];
	for ( const [ width, dir ] of [
		[ 1280, 'ltr' ],
		[ 390, 'ltr' ],
		[ 320, 'rtl' ],
	] ) {
		await page.setViewportSize( { width, height: 1000 } );
		await setDirection( dir );
		await page.waitForTimeout( 400 );
		moved.push( await goThroughStates() );
		if ( SHOTS ) {
			await counter.scrollIntoViewIfNeeded();
			await page.screenshot( { path: SHOTS + '/live-editor-counter-' + width + '.png' } );
		}
	}
	check( 'The buttons and the number never move', ! moved.join( '' ), moved.join( '' ) );
	await page.setViewportSize( { width: 1280, height: 1000 } );
	await setDirection( 'ltr' );
	const wide = await counter.evaluate( ( element ) => {
		const states = element.querySelector( '.gaffr-counter__states' );
		const before = states.getBoundingClientRect().width;
		const longest = states.children[ 2 ];
		const { textContent } = longest;
		longest.textContent = 'Konnte leider noch nicht veröffentlicht werden';
		const after = states.getBoundingClientRect().width;
		longest.textContent = textContent;
		return after > before;
	} );
	check( 'A hidden text holds the room, however long it is', wide );
	await count( 43 );

	const cell = table.locator( '[data-cell="1.gap"]' );
	await page.waitForTimeout( 300 );
	const still = await cell.boundingBox();
	await cell.fill( '+1' );
	await table.getByText( 'Readers do not see your changes yet. You do not' ).waitFor();
	const typedAt = await cell.boundingBox();
	await table.getByRole( 'button', { name: 'Discard Changes' } ).click();
	check(
		'The table stays where it is when somebody types in it',
		still.y === typedAt.y && still.x === typedAt.x,
		JSON.stringify( [ still, typedAt ] )
	);

	const points = reader.locator( '.gaffr-racing-results__points' );
	const had = await points.count();
	await publish( 'Overtake', 'Dee', '1' );
	await table.getByText( 'Readers do not see the points' ).waitFor( { timeout: 15000 } );
	await reader.poll();
	check(
		'Points that are no longer right are hidden, all of them',
		had === 5 && ( await points.count() ) === 0,
		had + ' ' + ( await points.count() )
	);
	for ( const [ index, value ] of [ '25', '18' ].entries() ) {
		await table.locator( `[data-cell="${ index }.points"]` ).fill( value );
	}
	await table.getByRole( 'button', { name: 'Update Results' } ).click();
	await reader.poll();
	check(
		'They stay hidden while only some are typed',
		( await points.count() ) === 0 &&
			( await table.getByText( 'type them for 4 cars' ).isVisible() )
	);
	await waitFor( () => table.locator( '[data-cell="1.points"]' ).inputValue(), '18' );
	await paste(
		table.locator( '[data-cell="0.name"]' ),
		'Pos\tNo\tDriver\tPts\n1\t4\tDee\t25\n2\t1\tAnn\t18\n3\t2\tBob\t15\n4\t3\tCy\t12'
	);
	await table.getByRole( 'button', { name: 'Update Results' } ).click();
	await reader.poll();
	check(
		'A pasted order with points brings them back, and keeps the headings',
		( await points.count() ) === 5 &&
			( await reader
				.locator( 'th.gaffr-racing-results__name' )
				.first()
				.textContent() ) === 'Team'
	);

	await waitFor( () => table.locator( '[data-cell="0.name"]' ).inputValue(), 'Dee' );
	await publish( 'Retirement', 'Cy', 'Gearbox' );
	await waitFor( () => table.locator( '[data-cell="3.gap"]' ).count().then( String ), '1' );
	await reader.poll();
	await paste(
		table.locator( '[data-cell="0.name"]' ),
		'Pos\tDriver\tGap\n1\tDee\t\n2\tAnn\t+3\n3\tBob\t+4\n4\tCy\t+90'
	);
	await table.getByText( 'Still out, as before you pasted: Cy.' ).waitFor();
	await table.getByRole( 'button', { name: 'Back in the Race' } ).click();
	await table.getByRole( 'button', { name: 'Update Results' } ).click();
	await reader.poll();
	check(
		'A car that is back is named, and one click lets it run',
		( await reader.read() ) === '1 Dee, 2 Ann, 3 Bob, 4 Cy',
		await reader.read()
	);

	// Ended by mistake, and then for real.
	await page.waitForTimeout( 1200 );
	await publish( 'Overtake', 'Cy', '1' );
	await publish( 'Overtake', 'Ann', '1' );
	const remove = async () => {
		const last = canvas.locator( '[data-entry]' ).first();
		await last.getByRole( 'button', { name: 'Options' } ).click();
		await page.getByRole( 'menuitem', { name: 'Delete' } ).click();
		await page.getByText( 'Entry deleted.' ).first().waitFor();
	};
	await setStatus( page, 'Ended' );
	await table.getByText( 'Save the post to keep these results' ).waitFor();
	await setStatus( page, 'Live' );
	await remove();
	await save( page );
	const again = await openReader( quiet.url );
	check(
		'Ended by mistake: a correction stays after the post is saved',
		( await again.read() ) === '1 Cy, 2 Dee, 3 Ann, 4 Bob',
		await again.read()
	);
	await publish( 'Disqualified', 'Cy', 'Fuel' );
	await setStatus( page, 'Ended' );
	await table.getByText( 'Save the post to keep these results' ).waitFor();
	await save( page );
	await table.getByText( 'the post has these results' ).waitFor( { timeout: 15000 } );
	await remove();
	await table.getByText( 'This changes the final results. Update them?' ).waitFor( { timeout: 15000 } );
	const unasked = await openReader( quiet.url );
	const isSame = ( await unasked.read() ) === '1 Dee, 2 Ann, 3 Bob, DSQ Cy';
	if ( SHOTS ) {
		await page.evaluate( () =>
			window.wp.data.dispatch( 'core/block-editor' ).clearSelectedBlock()
		);
		await table.evaluate( ( element ) => element.scrollIntoView( { block: 'center' } ) );
		await page.screenshot( { path: SHOTS + '/live-editor-correction.png' } );
	}
	await table.getByRole( 'button', { name: 'Update Results' } ).click();
	await table.getByText( 'Save the post to keep these results' ).waitFor();
	await save( page );
	await table.getByText( 'the post has these results' ).waitFor( { timeout: 15000 } );
	const answered = await openReader( quiet.url );
	check(
		'A wrong disqualification that is deleted after the end asks first',
		isSame && ( await answered.read() ) === '1 Cy, 2 Dee, 3 Ann, 4 Bob',
		isSame + ' ' + ( await answered.read() )
	);
}

for ( const page of Object.values( editors ) ) {
	await page.close();
}
runPHP(
	`foreach ( array( ${ [ circuit.id, endurance.id, rally.id, quiet.id ].join() } ) as $id ) { wp_delete_post( $id, true ); } $result = true;`
);
await end();
