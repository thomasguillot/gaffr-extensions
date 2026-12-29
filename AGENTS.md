# Instructions for contributors and their tools

Read this before you change an extension, also when a coding agent does the work. The [README](README.md) says what the repository is, and the READMEs of [Racing](racing/README.md) and [Rugby](rugby/README.md) how each one is built and why.

## What it is

Each folder with a `readme.txt` is a small WordPress plugin that adds a sport to the blocks of [Gaffr](https://github.com/thomasguillot/gaffr).

| Word on the screen | In code | What it is |
| --- | --- | --- |
| Gaffr Racing, Gaffr Rugby | `gaffr-racing`, `gaffr-rugby` | A plugin: the slug, the main file and the text domain |
| Type | kind, `racing-pit-stop` | What an entry of a live blog is about |
| Race Results | `gaffr-racing/results` | The one block of Racing |
| Competition | `gaffr_competition` in Gaffr, `table` in `gaffr_sports` | A league. Rugby says how it counts: the points, the bonus points and who is first when two are level. Racing has none |
| Live Scores | `gaffr/live-scores` in Gaffr | The matches of a round of a league |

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
npx playwright install chromium   # for all browser tests
```

| Command | What it does |
| --- | --- |
| `npm test` | The tests of the scripts and of JavaScript without WordPress |
| `composer lint` | The PHP of every extension. `composer lint:fix` corrects what it can, and ends with an error when it has corrected something |
| `npm run release:archive` | A zip of every extension in `release/` |
| `node racing/tests/paste.mjs` | Reads tables from the clipboard of spreadsheets. Needs no WordPress |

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

A site to look at, with your checkout and the demo. In the folder `racing`:

```sh
npx @wp-playground/cli@latest server --port=9485 --blueprint=demo/blueprint-local.json --mount=../../gaffr:/wordpress/wp-content/plugins/gaffr --mount=.:/wordpress/wp-content/plugins/gaffr-racing
```

Or in the folder `rugby`:

```sh
npx @wp-playground/cli@latest server --port=9486 --blueprint=demo/blueprint-local.json --mount=../../gaffr:/wordpress/wp-content/plugins/gaffr --mount=.:/wordpress/wp-content/plugins/gaffr-rugby
```

- Both need Gaffr next to this repository, built as above. The start says "WordPress latest", but the blueprint picks 7.2.
- The site signs you in as `admin`. When you are signed out, go to `/wp-admin/`: the password is `password`. On a site of your own, `wp user update admin --user_pass=password` sets one.

### Look at a change

- **Widths.** 320, 390 and 1280 pixels, in a light and in a dark group.
- **Right to left.** Set **Site Language** to العربية under **Settings**, **General**. The texts of the extension stay in English, and the page turns around.
- **A classic theme.** Add Twenty Twenty-One under **Appearance**, **Themes**. Such a theme styles every button and table of a page, so some mistakes show only there.

### Before you open a pull request

```sh
composer lint
npm test
npm run release:archive
export WP_TESTS_DIR=/path/to/wordpress-develop/tests/phpunit GAFFR_DIR=../gaffr
composer test
WP_MULTISITE=1 composer test
```

- Then the browser tests of the extension that you changed. When you changed a text, also write its [`.pot` file](#what-changes-together).
- CI runs all of them again, apart from the `.pot` file. When you cannot run one, say so in the pull request.

## Rules for a change

- **Versions.** WordPress 7.2, PHP 8.3 and the latest release of Gaffr are the lowest. CI tests with that release. When you need something new from Gaffr, it comes out there first.
- **Only what is public.** Use the filters, actions, classes and properties in the [reference of Gaffr](https://github.com/thomasguillot/gaffr/blob/main/docs/reference.md). Call none of its functions.
- **Without Gaffr** the plugin does nothing but say so.
- **Soccer does not change.** Every kind has its `sport`, so nothing of yours is offered in another post.
- **Nothing is guessed.** When an entry can mean two things, change nothing, and say why in the editor.
- **Who may write** is up to Gaffr: who can edit a post writes its live blog, and who can edit the posts of others changes a competition. An extension has no routes of its own.
- **Security.** Clean what comes in, and escape what goes out. An icon is markup of your own, never text of an editor.
- **Accessibility.** WCAG 2.2 AA, the same as Gaffr. The browser tests run axe-core.
- **Text.** Every text can be translated, with the slug of the plugin as text domain.
- **Names.** Functions start with `gaffr_<sport>_`, and slugs with `<sport>-`.
- **Comments.** Only where a line needs a reason that the code does not show.

These names are saved in posts. Add new ones, and never rename or remove an old one:

- the slugs of sports, kinds, icons and columns
- the block `gaffr-racing/results`, its attributes, and the keys and states in its rows. [What is saved](racing/README.md#what-is-saved) lists them
- the names of patterns and variations
- the anchors of the tabs in the patterns, the same as in Gaffr: `live`, `stats`, `lineups`, `table` and `scores`
- what the competitions of Rugby save: the options `tries` and `close`, the number `tries`, and the column `rugby-bonus`

When `save()` in `racing/assets/editor.js` changes, add the old one to `deprecated`, or the editor calls old posts invalid.

## What changes together

In one pull request:

| When you change | Also change |
| --- | --- |
| What people see or do | The `readme.txt` of the extension, above its changelog |
| How it works, or why | Its `README.md` |
| A text | Its `.pot` file, with the command below |
| A kind, a column or a pattern | The tests and the demo |
| How a league of Rugby counts | The matches worked out by hand in `rugby/tests/match-test.php`, and the questions in `rugby/readme.txt` |
| Something in Rugby | The steps under [Make your own](rugby/README.md#make-your-own), because people copy that folder |
| A new extension | The table in `README.md`, and everything in [Propose one](README.md#propose-one) |
| A tool or a command | `README.md`, and this file |

```sh
wp i18n make-pot rugby rugby/languages/gaffr-rugby.pot --slug=gaffr-rugby --exclude=demo,tests --headers='{"Report-Msgid-Bugs-To":"https://github.com/thomasguillot/gaffr-extensions/issues"}'
```

- For Racing, put `racing` in place of `rugby` everywhere.
- Texts are in US English, short and plain. No em dashes and no praise.
- The [page about the extensions](https://gaffr.space.fast/extensions/) is in [the repository of the website of Gaffr](https://github.com/thomasguillot/gaffr-site), as `docs/extensions.mdx`. When your change makes it untrue, change it there, in the [second pull request](#two-pull-requests).

## Pictures

This repository has no pictures. The website shows one for each extension, `racing.png` and `rugby.png`, and the docs of Gaffr show the one of Rugby. When your change makes one untrue, take it again.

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

### Take a picture

The scripts are in [the repository of the website](https://github.com/thomasguillot/gaffr-site). They start a throwaway WordPress with your change, take the picture and stop it. Needs Node 22.23 or later, and no account.

Commit your change first, because the scripts read a commit and not your files. Then, in the folder of this repository:

```sh
git clone https://github.com/thomasguillot/gaffr-site.git ../gaffr-site
cd ../gaffr-site
npm ci
npx playwright-core install chromium
EXTENSIONS_FROM=../gaffr-extensions EXTENSIONS_REF=my-branch npm run sources
npm run pictures -- racing rugby
git restore generated
npm run build
```

- Put the name of your branch in place of `my-branch`. After another commit, run it again from `npm run sources`.
- `npm run pictures` takes the start of one name or several. Without a name it takes all of them.
- The picture is in `images/`, such as `images/racing.png`.
- The script says which pictures it could not take, for example because a button has another name now. Correct that in `scripts/pictures.mjs`.
- A new picture gets an entry in `scripts/pictures.mjs`. Copy the one of a picture that is like it.
- When the script still has another size or format than the rules above, change it for your picture.
- `git restore generated` takes back the note of your branch. Without it the build fails.
- The last line of the build has to say 0 problems.
- npm 12 refuses packages from GitHub. Use `npm ci --allow-git=root` there.
- The sites use port 9474. Set `PORT` for another one.

### Check a picture

1. Look at it at full size, and at 700 pixels wide, which is how wide a page shows it. The labels that the step names can be read.
2. Compare every label with the text of the page and with the alternative text.
3. Go through the rules above, from the first to the last.
4. Compare the size: `file images/racing.png` says how many pixels it has. The width of the window times the density is the most it can be.
5. Put it beside its neighbors on the same page of the website. Same style, same site, same people.

### Two pull requests

1. **Here:** the code and the docs. Say which pictures change.
2. **On [the website](https://github.com/thomasguillot/gaffr-site):** the picture. Link to the first pull request in its text. Commit `images/`, and `scripts/` when you changed it, and nothing in `generated/`.

They go in this order:

1. The first one is merged.
2. A maintainer releases a version with it.
3. The second one is merged, and a maintainer raises the version in `site.config.mjs` there and writes `generated/` again.
4. A maintainer publishes the website. Nobody else does, and merging does not publish it.

Keep the second one a draft until the release. Merged earlier, the website would show something that nobody can install.

## Commits

[Conventional Commits](https://www.conventionalcommits.org/): `fix: keep the menu button round in the editor`. The version and the changelog come from them.

| Type | Releases |
| --- | --- |
| `fix:`, `perf:` | A patch |
| `feat:` | A minor version |
| `feat!:` | A major version |
| `docs:`, `test:`, `refactor:`, `style:`, `build:`, `ci:`, `chore:` | Nothing |
| Any type with the scope `demo` | Nothing |

- The subject has at most 72 characters, starts with a small letter and has no period at the end.
- The subject of a `fix` or `feat` is a line in the public changelog. Write it for the people who use the plugin: what they notice, not what you did.
- A commit has a subject line only, without a body or trailers.
- One change in one commit, with its tests and docs.
- Open an issue first for a new extension, a new block, a type or column that many would see, or anything that changes how saved posts look. A fix or better docs needs none.
- [Run the checks](#before-you-open-a-pull-request), then open the pull request against `main` and fill in [its template](.github/PULL_REQUEST_TEMPLATE.md), also when you open it from the command line. The branch can have any name.
- When people can see the change, attach a picture from before and one from after to the pull request. The one from before is in `images/` on the website, or comes from the same script with `main` as the branch.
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
