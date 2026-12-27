# Gaffr Racing

Motor racing for [Gaffr](https://github.com/thomasguillot/gaffr): circuit races, electric formula, endurance and GT racing, and rally.

What the plugin does for editors is in [readme.txt](readme.txt). To add a sport of your own, start from [Gaffr Rugby](../rugby/README.md#make-your-own), which is smaller. Come here when your sport has a ranking in place of a score.

## How it is built

| File | What it does |
| --- | --- |
| [gaffr-racing.php](gaffr-racing.php) | Plugin header. Says so when Gaffr is missing. |
| [includes/icons.php](includes/icons.php) | Draws the flags, the lights, the car and the rest. |
| [includes/kinds.php](includes/kinds.php) | What can happen in a race: a label and an icon. |
| [includes/sport.php](includes/sport.php) | The columns of a championship table. |
| [includes/columns.php](includes/columns.php) | The columns of a table of results, and the ways not to finish. |
| [includes/results.php](includes/results.php) | The Race Results block on a page. |
| [assets/table.js](assets/table.js) | Reads a pasted table. |
| [assets/editor.js](assets/editor.js) | The Race Results block in the editor. |
| [includes/variations.php](includes/variations.php) | Racing versions of the blocks in the inserter. |
| [includes/patterns.php](includes/patterns.php) | Four patterns to start from. |

### No build step

This repository has none, so `assets/` is plain JavaScript and CSS that a browser reads as it is. The editor script uses `wp.element.createElement` in place of JSX. Everything that has rules, such as reading a table, is in `assets/table.js`, which knows nothing of WordPress and is tested with Node alone.

What a page shows is made in PHP only. The editor has a plain grid of cells, and **Preview** in the toolbar asks the server for the real thing.

## Decisions

- **A block of its own for results.** Standings numbers its rows from 1 without gaps, so it has no ties, no classes and no cars that did not finish, and it makes room for numbers only, so a column with teams does not fit. A sport has one set of columns there, and a race and a championship need different ones.
- **One block for all results.** A race, a session, a class and a stage differ only in their columns.
- **Championships use Standings.** It sorts by points and remembers who moved. It has no column for the team of a driver, for the reason above.
- **Results are typed or pasted.** No entry of a live blog changes them. The line under the title says what they are, such as "After stage 9".
- **A paste needs headings.** The order of the columns differs from one series to the next, and a wrong guess is hard to see.
- **Positions are counted** unless they are typed, so a row can move. A typed one is for ties and for cars that were classified without finishing. Rows without a name or number do not count, on the page, in the editor and in the saved table alike.
- **Places gained follow from the grid**, and only over the whole race. In a class, or from one stage to the next, type them.
- **No kind has points or a team.** Gaffr has two sides, and a race does not.
- **One car for both safety cars.** The label next to it says which one it is.

## What is saved

These names are in posts and do not change:

- the sport `racing`, the kinds and icons that start with `racing-`, and the columns `racing-wins`, `racing-podiums` and `racing-dropped`
- the block `gaffr-racing/results` and its attributes `caption`, `note`, `rows`, `columns`, `labels` and `groupByClass`
- in a row: `position`, `classPosition`, `state`, `name` and the columns in [includes/columns.php](includes/columns.php)
- the states `dnf`, `dns`, `dsq`, `nc`, `dnq`, `wd` and `out`

The block saves a plain table next to its attributes. With the plugin a page never shows it. Without the plugin WordPress prints it as it is. A block that comes from a script has none until somebody saves the post in the editor.

When you change `save()` in `assets/editor.js`, add the old one to `deprecated`, or the editor calls old posts invalid.

## Style it

The block uses the [custom properties of Gaffr](https://github.com/thomasguillot/gaffr/blob/main/docs/reference.md#custom-properties): `--gaffr-ink`, `--gaffr-muted`, `--gaffr-line`, `--gaffr-surface`, `--gaffr-font-display`, `--gaffr-font-numeric`, `--gaffr-font-weight-display`, `--gaffr-font-variant-numeric`, `--gaffr-font-size-small`, `--gaffr-up`, `--gaffr-down` and `--gaffr-unchanged`. In `theme.json` its name is `gaffr-racing/results`.

## Tests

```bash
npm test          # reading a table and counting positions, with Node
composer install
WP_TESTS_DIR=/path/to/tests/phpunit GAFFR_DIR=/path/to/gaffr composer test
```

Run them in the root of the repository. The [README of Gaffr Rugby](../rugby/README.md#tests) says what they need.

[tests/paste.mjs](tests/paste.mjs) reads what spreadsheets and web pages put on the clipboard. It needs a browser and no site. Where its tables are from is in [tests/clipboard](tests/clipboard/README.md):

```bash
npm install
node racing/tests/paste.mjs
```

The other browser test pastes tables, types in cells, saves a post and opens it again, and checks the demo with axe-core. It needs a throwaway site with both plugins active and the demo content:

```bash
npm install
SITE_URL=https://example.test WP_CLI="wp --path=/path/to/site" node racing/tests/browser.mjs
```

## Translations

The plugin is in English. After a change of a text, write the template again in the root of the repository:

```bash
wp i18n make-pot racing racing/languages/gaffr-racing.pot --slug=gaffr-racing --exclude=demo,tests --headers='{"Report-Msgid-Bugs-To":"https://github.com/thomasguillot/gaffr-extensions/issues"}'
```

The headings of a table are saved in the post, in the language of the site, whatever language the editor uses.

## Demo

[demo/seed.php](demo/seed.php) makes a circuit race, an endurance race, a rally and a championship on a throwaway site. Running it again replaces them:

```bash
wp eval-file wp-content/plugins/gaffr-racing/demo/seed.php
```

Or open it in Playground, with a built copy of Gaffr. In this folder, run:

```bash
npx @wp-playground/cli@latest server --blueprint=demo/blueprint-local.json --mount=/path/to/gaffr:/wordpress/wp-content/plugins/gaffr --mount=.:/wordpress/wp-content/plugins/gaffr-racing
```

The series, circuits, teams and drivers are invented. `demo/`, `tests/` and this file are not in the plugin zip.
