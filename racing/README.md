# Gaffr Racing

Motor racing for [Gaffr](https://github.com/thomasguillot/gaffr): circuit races, electric formula, endurance and GT racing, and rally.

What the plugin does for editors is in [readme.txt](readme.txt). To add a sport of your own, start from [Gaffr Rugby](../rugby/README.md#make-your-own), which is smaller. Come here when your sport has a ranking in place of a score.

It needs a Gaffr with the filter `gaffr_followers`.

## How it is built

| File | What it does |
| --- | --- |
| [gaffr-racing.php](gaffr-racing.php) | Plugin header. Says so when Gaffr is missing. |
| [includes/icons.php](includes/icons.php) | Draws the flags, the lights, the car and the rest. |
| [includes/kinds.php](includes/kinds.php) | What can happen in a race: a label and an icon. |
| [includes/sport.php](includes/sport.php) | The columns of a championship table, and what a number in an entry is. |
| [includes/columns.php](includes/columns.php) | The columns of a table of results, and the ways not to finish. |
| [includes/results.php](includes/results.php) | The Race Results block on a page. |
| [includes/progress.php](includes/progress.php) | The line above the results: the lap, the hour or the stage. |
| [includes/follow.php](includes/follow.php) | How each entry of a live blog changes the results. |
| [assets/table.js](assets/table.js) | Reads a pasted table. |
| [assets/editor.js](assets/editor.js) | The Race Results block in the editor. |
| [includes/variations.php](includes/variations.php) | Racing versions of the blocks in the inserter. |
| [includes/patterns.php](includes/patterns.php) | Four patterns to start from. |

### No build step

This repository has none, so `assets/` is plain JavaScript and CSS that a browser reads as it is. The editor script uses `wp.element.createElement` in place of JSX. Everything that has rules, such as reading a table, is in `assets/table.js`, which knows nothing of WordPress and is tested with Node alone.

What a page shows is made in PHP only. The editor has a plain grid of cells, and **Preview** in the toolbar asks the server for the real thing.

## Decisions

- **A block of its own for results.** Standings numbers its rows from 1 without gaps, so it has no ties, no classes and no cars that did not finish, and one row for each name. A sport has one set of columns there, and a race and a championship need different ones.
- **One block for all results.** A race, a session, a class and a stage differ only in their columns.
- **Championships use Standings.** It sorts by points and remembers who moved. The team of a driver is a column with text, which goes under the name on a phone.
- **Results follow the live blog** in the same post, through the filter `gaffr_followers` of Gaffr. The state is worked out each time: the table in the post, or the one that was last published with **Update Results**, and then every later entry in the order of publishing. Laps do not decide the order, because "Lap 23", "3 h 45" and "SS9" cannot be compared. An entry that came in while an editor worked on a new order counts on top of it.
- **The end is saved with the post.** When the live blog is set to Ended, the open editor puts the current table into the block, and Save keeps it. Later entries still count. When somebody corrects or deletes an earlier one, the editor is asked before the final results change. When the live blog goes on again, all entries count as before. Somebody who opens the post after the end has a button for the results.
- **The line above the results never stays behind.** It has the lap of the latest entry, or the one that the editor has counted with the buttons of the live blog. After two minutes without a new lap readers see "Live", also where a lap takes longer, and a new entry no longer starts with it. Nothing is estimated from the pace. An hour stays for an hour, and a stage until the next one. The pattern says which of the three a live blog counts, and an editor can change it in its settings.
- **"Ended after 52 laps" needs an entry.** One with the last lap, or a Finish with a lap. Without it the line says "Ended", since a race can stop early. A red flag stands until a green flag, a start, a safety car or a later lap. Laps that are counted back do not end it.
- **A lap above the total has no total.** One of the two is wrong, and the editor reads which numbers do not fit.
- **Nothing is guessed.** An entry without a driver, with a name that two cars have, or with a place that is not there changes nothing, and the editor says why. "+1" and "5 s" are no places.
- **An overtake gains places.** A car that loses some has a penalty or an incident, so that no reader sees Overtake for it. Both take a new place, and neither needs one.
- **Somebody is always first.** When the leader goes out, the next car takes the place, also where positions were typed.
- **Values go when they are no longer true.** A car that changes places loses its time, gap and interval, and so do those it passed. Their laps go when the order no longer fits them. The next car loses its interval. With a new leader all gaps go. When a car with points changes places or goes out, the whole column goes, because the points of some cars would be read as those of all. The editor says why. It is back when as many cars have points as before, or all that run. A disqualified car loses the fastest lap. The next pasted order brings them back.
- **A paste during the race comes into the table.** Cars are matched by number or name, also by a short one such as "A. Varnholt". Columns that the paste does not have stay, by the same rules as after an entry. Cars that it does not have stay too, and the editor chooses at once whether they are retired or removed. A car that was out and is at the end of the list stays out, and one click lets it run again. Headings stay as they are. Before the race a paste replaces the table.
- **A number alone is a lap**, or an hour or a stage. It is saved as typed and shows as "Lap 23" in the language of the site.
- **One table follows.** The first in the post, or the one that was chosen. Qualifying starts as typed, because it is over.
- **Stages are pasted.** No single entry says what a stage did to twenty times.
- **A paste needs headings.** The order of the columns differs from one series to the next, and a wrong guess is hard to see.
- **Positions are counted** unless they are typed, so a row can move. A typed one is for ties and for cars that were classified without finishing. Rows without a name or number do not count, on the page, in the editor and in the saved table alike.
- **Places gained follow from the grid**, and only over the whole race. In a class, or from one stage to the next, type them.
- **No kind has points or a team.** Gaffr has two sides, and a race does not. Seven kinds have a driver, and most a second value, such as the new place.
- **One car for both safety cars.** The label next to it says which one it is.

## What is saved

These names are in posts and do not change:

- the sport `racing`, the kinds and icons that start with `racing-`, and the columns `racing-team`, `racing-wins`, `racing-podiums` and `racing-dropped`, and what a live blog counts: `lap`, `hour` and `stage`
- the block `gaffr-racing/results` and its attributes `source`, `liveblogId`, `followsSince`, `caption`, `note`, `total`, `rows`, `columns`, `labels`, `groupByClass` and `lostPoints`
- in a row: `position`, `classPosition`, `state`, `fastest`, `name` and the columns in [includes/columns.php](includes/columns.php)
- the states `dnf`, `dns`, `dsq`, `nc`, `dnq`, `wd` and `out`

The block saves a plain table next to its attributes. It is the table in the post, and not the one that the live blog has changed since. The end of the live blog and **Entered manually** in the toolbar write the current one into the post. With the plugin a page never shows it. Without the plugin WordPress prints it as it is. A block that comes from a script has none until somebody changes the content of the post in the editor and saves it. A new title is not enough.

Changes that are not published yet are in the browser, under `gaffr-racing-draft-` and the IDs of the post and the live blog.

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
npx playwright install chromium
node racing/tests/paste.mjs
```

The other browser test pastes tables, types in cells, saves a post and opens it again, and checks the demo with axe-core. It needs a throwaway site with both plugins active and the demo content:

```bash
SITE_URL=https://example.test WP_CLI="wp --path=/path/to/site" node racing/tests/browser.mjs
```

[tests/live.mjs](tests/live.mjs) follows a circuit race, an endurance race and a rally with an editor and a reader who have the page open. It needs the same site, and makes its own posts.

## Translations

The plugin is in English. After a change of a text, write the template again in the root of the repository:

```bash
wp i18n make-pot racing racing/languages/gaffr-racing.pot --slug=gaffr-racing --exclude=demo,tests --headers='{"Report-Msgid-Bugs-To":"https://github.com/thomasguillot/gaffr-extensions/issues"}'
```

The headings of a table are saved in the post, in the language of the site, whatever language the editor uses.

## Demo

[demo/seed.php](demo/seed.php) makes a circuit race that is live, a finished one, an endurance race, a rally and a championship on a throwaway site, and sets the permalinks to the name of the post. Running it again replaces them:

```bash
wp eval-file wp-content/plugins/gaffr-racing/demo/seed.php
```

Or open it in Playground, with a built copy of Gaffr. In this folder, run:

```bash
npx @wp-playground/cli@latest server --blueprint=demo/blueprint-local.json --mount=/path/to/gaffr:/wordpress/wp-content/plugins/gaffr --mount=.:/wordpress/wp-content/plugins/gaffr-racing
```

The series, circuits, teams and drivers are invented. `demo/`, `tests/` and this file are not in the plugin zip.
