# Instructions for contributors and their tools

Read this before you change an extension, also when a coding agent does the work. The [README](README.md) says what the repository is, and the READMEs of [Racing](racing/README.md) and [Rugby](rugby/README.md) how each one is built and why.

## What it is

Each folder with a `readme.txt` is a small WordPress plugin that adds a sport to the blocks of [Gaffr](https://github.com/thomasguillot/gaffr).

| Word on the screen | In code | What it is |
| --- | --- | --- |
| Gaffr Racing, Gaffr Rugby | `gaffr-racing`, `gaffr-rugby` | A plugin: the slug, the main file and the text domain |
| Type | kind, `racing-pit-stop` | What an entry of a live blog is about |
| Race Results | `gaffr-racing/results` | The one block of Racing |

- Say type to people who write, and kind only for developers.
- Say extension in docs, and the full name for one of them.
- An extension has nothing in common with another one. Each folder is complete.

## Where things live

| Path | What it holds |
| --- | --- |
| `<sport>/gaffr-<sport>.php`, `<sport>/includes/` | The plugin |
| `racing/assets/`, `racing/block.json` | The block. Plain JavaScript and CSS that a browser reads as it is |
| `<sport>/demo/` | Demo content, not in the zip |
| `<sport>/tests/` | Tests, not in the zip |
| `<sport>/README.md` | For developers, not in the zip. `readme.txt` is for the people who use it, and ships |
| `bin/` | Tools for all extensions. They find each one by its `readme.txt` |

- There is no build step. Write `wp.element.createElement` in place of JSX.
- **`<sport>/languages/*.pot` is written by a command**, never by hand. See [below](#what-changes-together).
- `LEFT_OUT` in `bin/build-archive.js` lists what stays out of the zips, for every folder. What is outside the folders never ships.

## Install and check

Needs Node 22.22 or later (CI has the version in `.nvmrc`), PHP 8.3 or later with Composer, WP-CLI and zip.

```sh
npm ci && composer install
```

| Command | What it does |
| --- | --- |
| `npm test` | The tests of the scripts and of JavaScript without WordPress |
| `composer lint` | The PHP of every extension. `composer lint:fix` corrects what it can, and ends with an error when it has corrected something |
| `npm run release:archive` | A zip of every extension in `release/` |
| `node racing/tests/paste.mjs` | Reads tables from the clipboard of spreadsheets. Needs `npx playwright install chromium` |

These need WordPress and a built copy of Gaffr:

```sh
git clone https://github.com/thomasguillot/gaffr.git ../gaffr
npm --prefix ../gaffr ci && npm --prefix ../gaffr run build

WP_TESTS_DIR=/path/to/wordpress-develop/tests/phpunit GAFFR_DIR=../gaffr composer test

export SITE_URL=http://localhost:8888 WP_CLI="wp --path=/path/to/site"
node rugby/tests/browser.mjs
node racing/tests/browser.mjs
node racing/tests/live.mjs
```

- [ci.yml](.github/workflows/ci.yml) has every step to make the site and its database. Use a throwaway site: the tests delete what is in it.
- The browser tests need Gaffr and the extension active, and the demo content of the extension.

A site to look at, with your checkout. In the folder `racing`:

```sh
npx @wp-playground/cli@latest server --port=9485 --blueprint=demo/blueprint-local.json --mount=../../gaffr:/wordpress/wp-content/plugins/gaffr --mount=.:/wordpress/wp-content/plugins/gaffr-racing
```

Rugby has no blueprint. Copy the one of Racing, put `gaffr-rugby` in place of `gaffr-racing`, and do not commit it.

## Rules for a change

- **Versions.** WordPress 7.2, PHP 8.3 and the latest release of Gaffr are the lowest. CI tests with that release. When you need something new from Gaffr, it comes out there first.
- **Only what is public.** Use the filters, actions, classes and properties in the [reference of Gaffr](https://github.com/thomasguillot/gaffr/blob/main/docs/reference.md). Call none of its functions.
- **Without Gaffr** the plugin does nothing but say so.
- **Soccer does not change.** Every kind has its `sport`, so nothing of yours is offered in another post.
- **Nothing is guessed.** When an entry can mean two things, change nothing, and say why in the editor.
- **Security.** Clean what comes in, and escape what goes out. An icon is markup of your own, never text of an editor.
- **Accessibility.** WCAG 2.2 AA, the same as Gaffr. The browser tests run axe-core.
- **Text.** Every text can be translated, with the slug of the plugin as text domain.
- **Names.** Functions start with `gaffr_<sport>_`, and slugs with `<sport>-`.
- **Comments.** Only where a line needs a reason that the code does not show.

These names are saved in posts. Add new ones, and never rename or remove an old one:

- the slugs of sports, kinds, icons and columns
- the block `gaffr-racing/results`, its attributes, and the keys and states in its rows. [What is saved](racing/README.md#what-is-saved) lists them
- the names of patterns and variations

When `save()` in `racing/assets/editor.js` changes, add the old one to `deprecated`, or the editor calls old posts invalid.

## What changes together

In one pull request:

| When you change | Also change |
| --- | --- |
| What people see or do | The `readme.txt` of the extension, above its changelog |
| How it works, or why | Its `README.md` |
| A text | Its `.pot` file, with the command below |
| A kind, a column or a pattern | The tests and the demo |
| Something in Rugby | The steps under [Make your own](rugby/README.md#make-your-own), because people copy that folder |
| A new extension | The table in `README.md`, and everything in [Propose one](README.md#propose-one) |
| A tool or a command | `README.md`, and this file |

```sh
wp i18n make-pot rugby rugby/languages/gaffr-rugby.pot --slug=gaffr-rugby --exclude=demo,tests --headers='{"Report-Msgid-Bugs-To":"https://github.com/thomasguillot/gaffr-extensions/issues"}'
```

- For Racing, put `racing` in place of `rugby` everywhere.
- Texts are in US English, short and plain. No em dashes and no praise.
- The [page about the extensions](https://gaffr.space.fast/extensions/) is on the website of Gaffr, which the maintainers keep in a repository of its own. Say in the pull request what has to change there. It follows after a release.

## Pictures

This repository has no pictures. The website shows one for each extension, `racing.png` and `rugby.png`, and the docs of Gaffr show the one of Rugby. When your change makes one untrue, attach a new one to the pull request.

### Rules for every picture

These are the same for Gunnr, Gaffr and its extensions, Base Layr, Plastc and Simple Logo Gallery.

- Show the product as it is on your branch, in WordPress 7.2, in US English.
- Use light mode and the default style, unless the page is about another one.
- One size for all: a window of 1280 x 900, and 390 x 844 for a phone, both at density 2. When something is higher than the window, make the window higher, never wider. When something is small, crop closer.
- PNG for the editor and WP Admin. JPEG, quality 86, for public pages with photos or drawings, and PNG for the others.
- Many pictures are older than these two rules. When you retake one, use the size and format above, whatever it had.
- Take public pages signed out. Take the editor and WP Admin signed in, without the admin bar.
- When the admin bar has to show, the user is James Smith, with a plain blue dot (`#003da5`) as avatar. Only the listing on WordPress.org shows it, because those pictures are of a whole window.
- When an author shows, it is one of the demo. Never your own name or face.
- Show no address of a local site. Use `https://example.com` for a link that somebody types, and a name under `yourgroovydomain.com` for the address of the site.
- Use only names from the demo. A new one is made up, and you have searched the web for it first.
- Crop to what the step is about. Leave 24 pixels around a block with its toolbar and menus. Take a window, a panel or a part of a public page to its own edges. Pixels are those of the page, before the density.
- Cut no word, button or field at an edge. A page may run on at the bottom.
- Point something out with WordPress itself: select the block, open the menu or hover over the choice. Draw no arrow, circle, number or highlight, and blur nothing.
- Leave out the browser window, the cursor, notices, welcome guides, plugin offers and the messages at the bottom of the editor. A message shows only when the page is about it.
- Add no border, shadow, background or rounded corner. The website adds its own frame.
- Do not scale a picture after you took it.
- Wait for typefaces and images, and ask for reduced motion.
- Retake only the pictures that your change makes untrue.
- The page has to make sense without the picture. A picture shows no fact that the text leaves out.

Alternative text:

- Say in one sentence what the picture shows, with labels as they are on the screen.
- Do not start with "Screenshot of" or "Image of". The name of a pattern or block alone is not enough: say what is in it.
- When you retake a picture, read its alternative text again.
- US English, no double quotes inside it.

### Pictures of the extensions

- **Site:** the demo of the extension, on a throwaway site with Gaffr. `demo/seed.php` makes it.
- **Theme:** Ipsum. Never Gunnr, because a picture shows what everybody gets.
- **Racing:** a round of the Corvane Series with its drivers, while the race is on: results, the live blog and the championship. Take it within two minutes after the seed, because after that the line at the top says Live and no longer the lap.
- **Rugby:** Brackenholt v Saltmarrow: the scoreboard, the start of the timeline and the table.
- **Window:** 1280 x 900, signed out.
- **Crop:** a block with 24 pixels around, 800 pixels wide with the block in the middle. The website puts the three below each other.
- **Format:** PNG, because they hold no photo or drawing.

### Take one picture

Start the site of [Racing](#install-and-check) and leave it running. It has Ipsum, the theme of a new site. Open `http://127.0.0.1:9485/wp-admin/options-permalink.php` once, or every address shows the home page.

Then run this in a second terminal, in the root of the repository. The values at the top are for the results in `racing.png`. Change them for yours. When it fails on a site that has just started, run it again:

```sh
node --input-type=module - <<'JS'
import { chromium } from 'playwright';

const site = 'http://127.0.0.1:9485';
const path = '/racing-circuit/';
const file = 'release/racing-results.png';
const [ width, height, scale ] = [ 1280, 900, 2 ];
const show = [ '.wp-block-gaffr-racing-results' ]; // What to crop to. Empty for the whole window.
const [ edge, least ] = [ 24, 800 ]; // Room around it, and the least width of the crop.
const insert = ''; // Editor: blocks to add.
const select = ''; // Editor: the block to select: its name, and after a space a word it holds.
const click = []; // Editor: buttons to press, in order.
const sidebar = false; // Editor: whether the settings are open.
const css = ''; // What must not show.

const admin = path.startsWith( '/wp-admin/' );
const browser = await chromium.launch();
const context = await browser.newContext( { viewport: { width, height }, deviceScaleFactor: scale, reducedMotion: 'reduce' } );
if ( ! admin ) {
	await context.addCookies( [ { name: 'playground_auto_login_already_happened', value: '1', url: site } ] );
}
const page = await context.newPage();
await page.goto( site + path );
await page.waitForLoadState( 'networkidle' );
await page.addStyleTag( { content: '#wpadminbar,.notice,.components-snackbar-list{display:none!important}html,html.wp-toolbar{margin-top:0!important;padding-top:0!important}.interface-interface-skeleton,.edit-site-layout{top:0!important}' + css } );
if ( await page.evaluate( () => !! window.wp?.data?.select( 'core/block-editor' ) ) ) {
	await page.waitForTimeout( 3000 );
	await page.evaluate( ( [ text, name, isOpen ] ) => {
		const { dispatch, select: read } = window.wp.data;
		for ( const guide of [ 'welcomeGuide', 'welcomeGuideStyles', 'welcomeGuidePage', 'welcomeGuideTemplate' ] ) {
			dispatch( 'core/preferences' ).set( 'core/edit-post', guide, false );
			dispatch( 'core/preferences' ).set( 'core/edit-site', guide, false );
		}
		dispatch( 'core/interface' )[ isOpen ? 'enableComplementaryArea' : 'disableComplementaryArea' ]( 'core', 'edit-post/block' );
		if ( text ) {
			dispatch( 'core/block-editor' ).insertBlocks( window.wp.blocks.parse( text ) );
		}
		const blocks = read( 'core/block-editor' );
		const [ type, word = '' ] = name.split( ' ' );
		const id = type && blocks.getClientIdsWithDescendants().find( ( item ) => blocks.getBlockName( item ) === type && JSON.stringify( blocks.getBlockAttributes( item ) ).includes( word ) );
		dispatch( 'core/block-editor' )[ id ? 'selectBlock' : 'clearSelectedBlock' ]( id );
	}, [ insert, select, sidebar ] );
	await page.waitForTimeout( 3000 );
	await page.mouse.move( 100, 300 );
	await page.mouse.move( width / 2, height - 2 );
	for ( const name of click ) {
		await page.getByRole( 'button', { name, exact: true } ).or( page.getByRole( 'menuitem', { name, exact: true } ) ).first().click();
		await page.waitForTimeout( 1000 );
	}
}
await page.evaluate( async () => {
	for ( let y = 0; y < document.body.scrollHeight; y += 500 ) {
		window.scrollTo( 0, y );
		await new Promise( ( done ) => setTimeout( done, 100 ) );
	}
	window.scrollTo( 0, 0 );
	await document.fonts.ready;
	await Promise.all( [ ...document.images ].map( ( image ) => {
		image.loading = 'eager';
		return image.decode().catch( () => {} );
	} ) );
} );
const canvas = page.frame( 'editor-canvas' ) ?? page.mainFrame();
await canvas.addStyleTag( { content: '.editor-visual-editor__post-title-wrapper{visibility:' + ( show.length ? 'hidden' : 'visible' ) + '}' + css } );
await page.waitForTimeout( 1000 );
const boxes = [];
for ( const selector of show ) {
	const part = canvas.locator( selector ).first();
	boxes.push( await ( ( await part.count() ) ? part : page.locator( selector ).first() ).boundingBox() );
}
let clip;
if ( boxes.length ) {
	const y = Math.max( 0, Math.min( ...boxes.map( ( box ) => box.y ) ) - edge );
	let left = Math.min( ...boxes.map( ( box ) => box.x ) ) - edge;
	let right = Math.max( ...boxes.map( ( box ) => box.x + box.width ) ) + edge;
	const more = Math.max( 0, least - right + left ) / 2;
	[ left, right ] = [ Math.max( 0, left - more ), Math.min( width, right + more ) ];
	clip = { x: left, y, width: right - left, height: Math.max( ...boxes.map( ( box ) => box.y + box.height ) ) + edge - y };
}
await page.screenshot( { path: file, ...( file.endsWith( '.jpg' ) && { type: 'jpeg', quality: 86 } ), ...( clip && { clip, fullPage: ! admin } ) } );
await browser.close();
JS
```

### Check a picture

1. Look at it at full size, and at 700 pixels wide, which is how wide a page shows it. The labels that the step names can be read.
2. Compare every label with the text of the page and with the alternative text.
3. Go through the rules above, from the first to the last.
4. Compare the size: `file release/racing-results.png` says how many pixels it has. The width of the window times the density is the most it can be.
5. Put it beside its neighbors on the same page of the website. Same style, same site, same people.

### For maintainers

The scripts for the pictures are in the repository of the website of Gaffr. After the release, raise the version there first. For a branch that is not released, fetch it from a checkout. Then name one picture or several, by the start of their names:

```sh
EXTENSIONS_FROM=/path/to/gaffr-extensions EXTENSIONS_REF=my-branch npm run sources -- extensions
npm run pictures -- racing rugby
npm run build    # fails on a picture that is missing
```

The script says which pictures it could not take. It does not see an ugly crop, so check each one as above.

## Commits

[Conventional Commits](https://www.conventionalcommits.org/): `fix: keep the menu button round in the editor`. The version and the changelog come from them.

| Type | Releases |
| --- | --- |
| `fix:`, `perf:` | A patch |
| `feat:` | A minor version |
| `feat!:`, or `BREAKING CHANGE:` in the footer | A major version |
| `docs:`, `test:`, `refactor:`, `style:`, `build:`, `ci:`, `chore:` | Nothing |
| Any type with the scope `demo` | Nothing |

- The subject has at most 72 characters, starts with a small letter and has no period at the end.
- The subject of a `fix` or `feat` is a line in the public changelog. Write it for the people who use the plugin: what they notice, not what you did.
- One change in one commit, with its tests and docs.
- Open the pull request against `main`. Say what changes for people, and list what you did not test. The branch can have any name.
- When people can see the change, attach a picture from before and one from after to the pull request. Take the first on `main` with the same values. These are for the review, so do not commit them.
- Use the folder as the scope: `feat(rugby): add a kind for a scrum`. The line is then only in the changelog of that extension. A commit without a scope is in all of them.
- All extensions have one version and are released together.

[Releases](README.md#releases) is for the maintainers.

## Do not

- Raise a version, or write one into a file. The release does it.
- Edit `CHANGELOG.md`, or the changelog in `readme.txt`. The release writes both.
- Push to `release` or `alpha`, or create a tag. Each publishes a version.
- Edit a generated file by hand.
- Name or hint at a real club, league, player, brand, company, band or person, in code, tests, demo, docs or pictures.
- Raise the lowest version of WordPress or PHP. Open an issue instead.
- Commit secrets, addresses of your own sites or folders of your tools.
