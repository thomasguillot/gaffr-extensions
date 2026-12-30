/**
 * Pastes and types results in the editor, saves them, and checks the pages of the demo.
 *
 * Needs a throwaway site with Gaffr, this plugin and the content of demo/seed.php. See
 * site.mjs for the settings.
 */

import {
	SHOTS,
	SITE,
	axe,
	browser,
	check,
	end,
	openEditor,
	runPHP,
} from './site.mjs';

const RESULTS = 'gaffr-racing/results';
const getBlock = ( page ) =>
	page.evaluate( ( name ) => {
		const { getBlocksByName, getBlock: get } =
			window.wp.data.select( 'core/block-editor' );
		const { attributes, isValid } = get( getBlocksByName( name )[ 0 ] );
		return { ...attributes, isValid };
	}, RESULTS );

const page = await openEditor( 'post-new.php' );
const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
const cell = ( row, key ) =>
	canvas.locator( '[data-cell="' + row + '.' + key + '"]' );

const items = await page.evaluate( () =>
	window.wp.data
		.select( 'core/block-editor' )
		.getInserterItems( '' )
		.filter( ( { keywords } ) => keywords?.includes( 'racing' ) )
		.map( ( { title } ) => title )
);
check(
	'The inserter has racing blocks, each of them once',
	items.length === 7 && new Set( items ).size === 7,
	items
);

for ( const pattern of [ 'race', 'endurance', 'rally', 'championship' ] ) {
	const isValid = await page.evaluate( async ( slug ) => {
		const { parse, serialize } = window.wp.blocks;
		const patterns = await window.wp.data
			.resolveSelect( 'core' )
			.getBlockPatterns();
		const { content } = patterns.find(
			( { name } ) => name === 'gaffr-racing/' + slug
		);
		const blocks = parse( content );
		window.wp.data.dispatch( 'core/block-editor' ).resetBlocks( blocks );
		return (
			blocks.every( ( block ) => block.isValid ) &&
			parse( serialize( blocks ) ).length === blocks.length
		);
	}, pattern );
	check( 'The pattern is valid: ' + pattern, isValid );
}

await page.evaluate( async () => {
	const patterns = await window.wp.data
		.resolveSelect( 'core' )
		.getBlockPatterns();
	const { content } = patterns.find(
		( { name } ) => name === 'gaffr-racing/race'
	);
	window.wp.data
		.dispatch( 'core/block-editor' )
		.resetBlocks( window.wp.blocks.parse( content ) );
} );
await canvas
	.locator( '.gaffr-entry-form' )
	.first()
	.getByRole( 'button', { name: 'Change type' } )
	.click();
const kinds = await page.locator( '[role="menuitemradio"]' ).allInnerTexts();
check(
	'A racing live blog offers racing, and not soccer or rugby',
	[ 'Safety car', 'Pit stop', 'Finish' ].every( ( name ) =>
		kinds.includes( name )
	) && ! kinds.some( ( name ) => [ 'Goal', 'Try' ].includes( name ) ),
	kinds
);
// Until Gaffr reads "kinds" of a sport, it offers these in every sport.
if ( kinds.includes( 'Yellow card' ) ) {
	console.log( 'note  This Gaffr offers its cards and substitutions as well' );
}
await page.keyboard.press( 'Escape' );

const start = () =>
	page.evaluate( ( name ) => {
		const block = window.wp.blocks.createBlock( name );
		const { resetBlocks, selectBlock } =
			window.wp.data.dispatch( 'core/block-editor' );
		resetBlocks( [ block ] );
		selectBlock( block.clientId );
	}, RESULTS );
const paste = ( target, data ) =>
	target.evaluate( ( element, types ) => {
		const clipboardData = new DataTransfer();
		for ( const [ type, text ] of Object.entries( types ) ) {
			clipboardData.setData( type, text );
		}
		element.dispatchEvent(
			new ClipboardEvent( 'paste', {
				bubbles: true,
				cancelable: true,
				clipboardData,
			} )
		);
	}, data );

await start();
const wrapper = canvas.locator( '.wp-block-gaffr-racing-results' );
if ( SHOTS ) {
	await page.screenshot( { path: SHOTS + '/editor-new.png' } );
}
await paste( wrapper, { 'text/plain': '1\tA\t58.1\n2\tB\t58.4' } );
check(
	'A table without headings asks for them',
	await page
		.getByText( 'It is not clear what the columns are' )
		.first()
		.isVisible() &&
		( await getBlock( page ) ).rows.length === 0
);

await paste( wrapper, {
	'text/html':
		'<table><tr><th>Pos</th><th>Driver<br>Co-driver</th><th>Time</th><th>Speed</th></tr><tr><td>1<sup>st</sup></td><td>Mika Solvane<br>Edda Rourke</td><td>9:48.2</td><td>90</td></tr><tr><td>Ret</td><td>Osk Fenwarren<br>Pell Drummore</td><td>Suspension</td><td></td></tr></table>',
	'text/plain': 'x',
} );
const rally = await getBlock( page );
check(
	'A table from a web page is read',
	rally.rows.length === 2 &&
		rally.rows[ 0 ].crew === 'Edda Rourke' &&
		rally.rows[ 1 ].state === 'dnf',
	JSON.stringify( rally )
);
check(
	'The editor says what it left out',
	await page.getByText( 'Left out: Speed.' ).first().isVisible()
);

await start();
await paste( canvas.getByLabel( 'Paste results here' ), {
	'text/plain':
		'Pos\tNo\tDriver\tTeam\tGrid\tLaps\tTime\tBest lap\tPts\n1\t27\tIlse Varnholt\tQuillgate\t3\t52\t1:31:07.482\t1:22.904\t26\n2\t8\tTobin Achterra\tBrindlecott\t1\t52\t+2.114\t1:23.118\t18\n3\t14\tPriya Caldesh\tPellworth\t2\t52\t+9.870\t1:23.342\t15\n4\t5\tJoren Veik\tPellworth\t9\t52\t+24.006\t1:23.977\t12\nDNF\t77\tAnneke Torvill\tSunderly\t6\t23\tCollision\t1:24.733\t',
} );
check(
	'A table from a spreadsheet is read',
	( await getBlock( page ) ).rows.length === 5
);

await cell( 0, 'time' ).click();
await paste( cell( 1, 'time' ), { 'text/plain': '+2.200\t1:23.000\n+9.900\t1:23.100' } );
const filled = ( await getBlock( page ) ).rows;
check(
	'Cells without headings go where they are pasted',
	filled[ 1 ].time === '+2.200' &&
		filled[ 2 ].best === '1:23.100' &&
		filled[ 2 ].name === 'Priya Caldesh',
	JSON.stringify( filled )
);

const undo = async () => {
	await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).undo() );
	return ( await getBlock( page ) ).rows;
};
await cell( 0, 'points' ).click();
await paste( cell( 0, 'points' ), { 'text/plain': '25\n\n16\n' } );
const points = ( await getBlock( page ) ).rows.map( ( row ) => row.points );
check(
	'One column fills one column, with its gaps',
	points.slice( 0, 4 ).join() === '25,,16,12',
	points
);
check(
	'Undo takes back only what was pasted',
	( await undo() )[ 0 ].points === '26' &&
		( await getBlock( page ) ).rows[ 1 ].time === '+2.200'
);

await cell( 0, 'laps' ).click();
await page.keyboard.press( 'ControlOrMeta+a' );
await page.keyboard.type( '9' );
await cell( 1, 'laps' ).click();
await page.keyboard.press( 'ControlOrMeta+a' );
await page.keyboard.type( '8' );
await page.mouse.move( 300, 300 );
await page.mouse.move( 340, 340 );
await page.getByRole( 'button', { name: 'Edit table' } ).click();
await page.getByRole( 'menuitem', { name: 'Delete row' } ).click();
const steps = [ await undo(), await undo(), await undo() ].map( ( rows ) =>
	[ rows.length, rows[ 0 ].laps, rows[ 1 ].laps ].join()
);
check(
	'Each cell and each change of the rows is a step of undo',
	steps.join( ' ' ) === '5,9,8 5,9,52 5,52,52',
	steps
);

await cell( 3, 'position' ).fill( 'DNF' );
await cell( 0, 'name' ).click();
const typed = ( await getBlock( page ) ).rows[ 3 ];
check(
	'A state typed as a position becomes the status',
	typed.state === 'dnf' && ! typed.position,
	JSON.stringify( typed )
);
await undo();

await cell( 4, 'name' ).click();
await page.keyboard.press( 'Tab' );
check(
	'Tab goes to the next cell',
	await cell( 4, 'team' ).evaluate(
		( element ) => element === element.ownerDocument.activeElement
	)
);
await cell( 4, 'name' ).click();
await page.keyboard.press( 'Enter' );
await page.keyboard.type( 'Wren Ashgrove' );
check(
	'Enter in the last row adds one',
	( await getBlock( page ) ).rows[ 5 ]?.name === 'Wren Ashgrove',
	JSON.stringify( ( await getBlock( page ) ).rows[ 5 ] )
);
// The toolbar hides while somebody types, until the mouse moves.
await page.mouse.move( 300, 300 );
await page.mouse.move( 340, 340 );
await page.getByRole( 'button', { name: 'Change status' } ).click();
if ( SHOTS ) {
	await page.screenshot( { path: SHOTS + '/editor-status.png' } );
}
await page.getByRole( 'menuitemradio', { name: 'Did not start' } ).click();
check(
	'The toolbar sets the status of the row',
	( await getBlock( page ) ).rows[ 5 ].state === 'dns'
);
await canvas.getByLabel( 'Title', { exact: true } ).fill( 'Thornmere <200>' );
await canvas.getByLabel( 'Note' ).fill( 'After lap 30' );
if ( SHOTS ) {
	await page.screenshot( { path: SHOTS + '/editor.png' } );
}

await page.getByRole( 'button', { name: 'Preview', exact: true } ).click();
await canvas.locator( '.gaffr-racing-results__moved--up' ).first().waitFor();
check(
	'The preview is what the page shows',
	( await canvas.locator( '.gaffr-racing-results__row' ).count() ) === 6
);
if ( SHOTS ) {
	await page.screenshot( { path: SHOTS + '/editor-preview.png' } );
}
await page.getByRole( 'button', { name: 'Preview', exact: true } ).click();

const saved = await page.evaluate( async () => {
	const { dispatch, select: from } = window.wp.data;
	dispatch( 'core/editor' ).editPost( { title: 'Results of a test' } );
	await dispatch( 'core/editor' ).savePost();
	return {
		id: from( 'core/editor' ).getCurrentPostId(),
		content: from( 'core/editor' ).getEditedPostContent(),
	};
} );
check(
	'A plain table is saved for a site without the plugin',
	/<figure class="wp-block-gaffr-racing-results">.*<td>Tobin Achterra<\/td>/s.test(
		saved.content
	) && saved.content.includes( 'Thornmere &lt;200>' ),
	saved.content
);
await page.evaluate( ( name ) => {
	const { getBlocksByName } = window.wp.data.select( 'core/block-editor' );
	window.wp.data
		.dispatch( 'core/block-editor' )
		.selectBlock( getBlocksByName( name )[ 0 ] );
}, RESULTS );
const getId = () =>
	page.evaluate(
		( name ) =>
			window.wp.data
				.select( 'core/block-editor' )
				.getBlocksByName( name )[ 0 ],
		RESULTS
	);
const copied = await getId();
await wrapper.focus();
await page.keyboard.press( 'ControlOrMeta+c' );
await page.keyboard.press( 'ControlOrMeta+v' );
await page.waitForTimeout( 500 );
check(
	'A copied block is pasted by the editor, which puts it in place of the selected one',
	( await getId() ) !== copied &&
		( await getBlock( page ) ).caption === 'Thornmere <200>'
);
await page.close();

const again = await openEditor( 'post.php?post=' + saved.id + '&action=edit' );
await again.waitForFunction(
	( name ) =>
		window.wp.data.select( 'core/block-editor' ).getBlocksByName( name )
			.length,
	RESULTS
);
check( 'A saved post opens again', ( await getBlock( again ) ).isValid );
await again.close();

const seeded = runPHP(
	"$result = get_page_by_path( 'racing-circuit', OBJECT, 'post' )->ID;"
);
const demo = await openEditor( 'post.php?post=' + seeded + '&action=edit' );
await demo.waitForFunction(
	( name ) =>
		window.wp.data.select( 'core/block-editor' ).getBlocksByName( name )
			.length,
	RESULTS
);
check(
	'A post from a script, without the plain table, opens too',
	( await getBlock( demo ) ).isValid &&
		( await getBlock( demo ) ).labels.team === 'Team',
	JSON.stringify( ( await getBlock( demo ) ).labels )
);
await demo.close();
runPHP( 'wp_delete_post( ' + saved.id + ', true ); $result = true;' );

for ( const width of [ 320, 390, 1440 ] ) {
	for ( const scheme of [ 'light', 'dark', 'on black', 'rtl' ] ) {
		const context = await browser.newContext( {
			colorScheme: scheme === 'dark' ? 'dark' : 'light',
			ignoreHTTPSErrors: true,
			viewport: { width, height: 900 },
		} );
		for ( const slug of [
			'circuit',
			'report',
			'endurance',
			'rally',
			'championship',
		] ) {
			const reader = await context.newPage();
			await reader.goto( SITE + '/racing-' + slug + '/' );
			if ( scheme === 'on black' ) {
				await reader.addStyleTag( {
					content:
						'body, .wp-site-blocks, main { background: #111 !important; color: #eee !important; } [class*="wp-block-gaffr"] { --gaffr-muted: currentColor !important; }',
				} );
			}
			if ( scheme === 'rtl' ) {
				await reader.evaluate( () => {
					document.documentElement.dir = 'rtl';
				} );
			}
			await reader.waitForTimeout( 300 );
			const name = [ slug, width, scheme ].join( ', ' );
			const isWide = await reader.evaluate( () =>
				[
					...document.querySelectorAll( '.gaffr-racing-results__scroll' ),
				].some(
					( element ) => element.scrollWidth > element.clientWidth + 1
				)
			);
			check( 'The tables fit: ' + name, ! isWide );
			const isOnOneLine = await reader.evaluate( () =>
				[ ...document.querySelectorAll( '.gaffr-racing-results__row' ) ]
					.filter( ( row ) => ! row.className.includes( ' is-' ) )
					.every( ( row ) =>
						[ ...row.children ]
							.filter(
								( element ) =>
									element.offsetParent &&
									element.localName === 'td'
							)
							.every( ( element ) => {
								const range = document.createRange();
								range.selectNodeContents( element );
								return (
									range.getBoundingClientRect().height <
									1.9 *
										parseFloat(
											getComputedStyle( element ).lineHeight
										)
								);
							} )
					)
			);
			check( 'Numbers stay on one line: ' + name, isOnOneLine );
			const isAligned = await reader.evaluate( () =>
				[ ...document.querySelectorAll( '.gaffr-racing-results__table' ) ].every(
					( table ) => {
						const names = [
							...table.querySelectorAll( '.gaffr-racing-results__name' ),
						].map( ( element ) => element.clientWidth );
						const [ head, row ] = [
							...table.querySelectorAll(
								'thead tr, .gaffr-racing-results__row'
							),
						];
						return (
							Math.min( ...names ) > 80 &&
							[ ...row.children ].every(
								( element, index ) =>
									getComputedStyle( element ).textAlign ===
									getComputedStyle( head.children[ index ] ).textAlign
							)
						);
					}
				)
			);
			check(
				'Names have room, and columns line up with their headings: ' + name,
				isAligned
			);
			await reader.addScriptTag( { path: axe } );
			const found = await reader.evaluate( async () => {
				const { violations } = await window.axe.run( {
					include: [
						'.wp-block-gaffr-racing-results, .wp-block-gaffr-standings',
					],
				} );
				return violations.map(
					( { id, nodes } ) => id + ': ' + nodes[ 0 ].html.slice( 0, 160 )
				);
			} );
			check( 'axe-core finds nothing: ' + name, ! found.length, found );
			await reader.close();
		}
		await context.close();
	}
}

// A Row and a Stack give their children the width of the content, and results have none of their own.
const layouts = runPHP( `
	$demo    = get_page_by_path( 'racing-circuit', OBJECT, 'post' );
	$find    = static function ( $blocks ) use ( &$find ) {
		foreach ( $blocks as $block ) {
			$found = 'gaffr-racing/results' === $block['blockName'] ? $block : $find( $block['innerBlocks'] );
			if ( $found ) {
				return $found;
			}
		}
		return null;
	};
	$results = serialize_block( $find( parse_blocks( $demo->post_content ) ) );
	$group   = static function ( $content, $layout, $name = '' ) {
		return get_comment_delimited_block_content( 'core/group', array( 'className' => $name, 'layout' => $layout ), '<div class="wp-block-group ' . $name . '">' . $content . '</div>' );
	};
	$row     = array( 'type' => 'flex', 'flexWrap' => 'nowrap' );
	$stack   = array( 'type' => 'flex', 'orientation' => 'vertical' );
	$plain   = array( 'type' => 'constrained' );
	$part    = wp_insert_post( array( 'post_type' => 'wp_template_part', 'post_status' => 'publish', 'post_name' => 'racing-menu', 'post_title' => 'Racing menu', 'post_content' => wp_slash( $results ) ) );
	wp_set_object_terms( $part, get_stylesheet(), 'wp_theme' );
	wp_set_object_terms( $part, 'navigation-overlay', 'wp_template_part_area' );
	$menu    = '<!-- wp:navigation {"overlayMenu":"always","overlay":"racing-menu"} --><!-- wp:home-link /--><!-- /wp:navigation -->';
	$posts   = array(
		'Stack'            => $group( $results, $stack ),
		'Group in a Stack' => $group( $group( $results, $plain ), $stack ),
		'Group in a Row'   => $group( $group( $results, $plain ), $row ),
		'menu'             => $group( $group( $menu, array( 'type' => 'flex' ), 'racing-tools' ), $row ),
	);
	$result  = array( 'part' => $part, 'posts' => array() );
	foreach ( $posts as $name => $content ) {
		$id                       = wp_insert_post( array( 'post_title' => $name, 'post_status' => 'publish', 'post_content' => wp_slash( $content ) ) );
		$result['posts'][ $name ] = array( $id, get_permalink( $id ) );
	}
` );
const layoutContext = await browser.newContext( { ignoreHTTPSErrors: true } );
const layoutReader = await layoutContext.newPage();
const getWidth = async ( locator ) =>
	Math.round( ( await locator.boundingBox() )?.width ?? 0 );
for ( const [ name, [ id, url ] ] of Object.entries( layouts.posts ) ) {
	await layoutReader.goto( url );
	if ( name === 'menu' ) {
		const width = await getWidth( layoutReader.locator( '.racing-tools' ) );
		check(
			'A group around the menu button stays as wide as the button',
			width > 0 && width < 120,
			width
		);
		continue;
	}
	const shown = await getWidth(
		layoutReader.locator( '.wp-block-gaffr-racing-results' )
	);
	const editor = await openEditor( 'post.php?post=' + id + '&action=edit' );
	const block = editor
		.frameLocator( 'iframe[name="editor-canvas"]' )
		.locator( '.wp-block-gaffr-racing-results' );
	await block.waitFor( { state: 'attached' } );
	const edited = await getWidth( block );
	check(
		'The results have a width in: ' + name,
		shown >= 120 && edited >= 120,
		'editor ' + edited + ', reader ' + shown
	);
	await editor.close();
}
await layoutContext.close();
runPHP(
	'foreach ( ' +
		JSON.stringify( [
			layouts.part,
			...Object.values( layouts.posts ).map( ( [ id ] ) => id ),
		] ) +
		' as $id ) { wp_delete_post( $id, true ); } $result = true;'
);

await end();
