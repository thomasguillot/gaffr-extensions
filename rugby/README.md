# Gaffr Rugby

Rugby union and sevens for [Gaffr](https://github.com/thomasguillot/gaffr), and an example of how to add a sport to it.

An extension of Gaffr is an ordinary WordPress plugin. It adds no blocks: it tells the blocks of Gaffr about another sport, with three filters, and offers them to editors with block variations and patterns. This one is six short PHP files. There is no JavaScript, no CSS and no build step.

What the plugin does for editors is in [readme.txt](readme.txt).

## How it is built

| File | What it does | Uses |
| --- | --- | --- |
| [gaffr-rugby.php](gaffr-rugby.php) | Plugin header. Says so when Gaffr is missing, or has no competitions yet. | `Requires Plugins` |
| [includes/icons.php](includes/icons.php) | Draws the ball, the posts and a red card with a clock. | `gaffr_icons` |
| [includes/kinds.php](includes/kinds.php) | What can happen in a match: a label, an icon and the points. | `gaffr_kinds` |
| [includes/sport.php](includes/sport.php) | The columns of a table, the minutes at which halves end, the points for a result, the places of the players and the markings of the field. | `gaffr_sports` |
| [includes/variations.php](includes/variations.php) | Rugby versions of five blocks in the inserter. | `get_block_type_variations` |
| [includes/patterns.php](includes/patterns.php) | A live match on one page or in tabs, and a match report to start from. | `register_block_pattern()` |

Read them in this order. Each one works without the next.

### What ties it together

Blocks of Gaffr have an attribute `sport`, which is `soccer` unless something sets it. The variations and patterns set it to `rugby`:

- A live blog or timeline with `"sport": "rugby"` offers the kinds that have `'sport' => 'rugby'`, next to those that every sport shares, such as cards, substitutions and halftime.
- A lineup or table with it uses the field, places and columns from `gaffr_sports`.
- A block without it is for soccer, and never sees any of this. A test compares a soccer post with and without the plugin.

Scoring needs no code. A kind has `points`, and Gaffr adds them up.

### What happens when it is turned off

An extension must not break old posts when it goes. Gaffr helps, and this plugin does its part:

- Gaffr saves the points with each entry, so the score stays, and so do the names and minutes of the scorers. Without the plugin the notes such as "(con)" are gone, and a penalty try is only a minute.
- The numbers of a formation, `3-2-3-2-4-1`, add up to fifteen. Without the plugin, Gaffr puts the players in rows of that size. It starts at the bottom, so the front row is then at the bottom of the field and the full-back at the top.
- A table that follows a competition does not show without the plugin, because it would be wrong without the bonus points. The live scores do.
- Words that Gaffr does not have, such as "Replacements" and "Points difference", are saved in the block by the variation.

## Make your own

The steps make an extension for hockey. Use the name of your sport instead, in one word without hyphens, because it is also part of the names of functions.

### 1. Copy the folder

In a clone of this repository, copy `rugby` to `hockey`:

```bash
cp -R rugby hockey
```

For a repository of your own, copy the files that the tests, coding standards and zip need as well. Keep the plugin in a folder of its own next to them:

```bash
mkdir ../my-extensions
cp -R bin composer.* package*.json phpcs.xml.dist .gitignore .nvmrc ../my-extensions/
cp -R rugby ../my-extensions/hockey
cd ../my-extensions
```

To run the plugin you need none of these, only the folder itself.

### 2. Rename everything

```bash
mv hockey/gaffr-rugby.php hockey/gaffr-hockey.php
rm hockey/languages/gaffr-rugby.pot
grep -rl -i rugby hockey | xargs perl -pi -e 's/rugby/hockey/g; s/Rugby/Hockey/g'
```

That changes:

- `gaffr-rugby`: the main file, the text domain, the names of the variation and the patterns, and the names in `phpcs.xml.dist` and `phpunit.xml.dist`
- `gaffr_rugby` and `Gaffr_Rugby`: the start of all functions, variables and test classes, also in `phpcs.xml.dist` and in the pattern of `tests/plugin-test.php` that lets your own functions through
- `rugby-`: the start of the slugs of icons, kinds and the column for bonus points
- `rugby`: the slug of the sport, in `includes/sport.php`, `includes/kinds.php` and `gaffr_rugby_attributes()` in `includes/variations.php`, which puts it on the blocks

Then write your own header in the main file: author, description and links. If you copied the files for tests and coding standards, run `composer install`, and `composer lint:fix` to align the code after the change of names.

These slugs are saved in posts, so you cannot change them later. The sport has its plain name, without that of your plugin.

### 3. Put in your kinds

Draw your icons in `includes/icons.php` first, then change the kinds in `includes/kinds.php`, which use them by name. These kinds of Gaffr are there in every sport, so leave them out: Update, Yellow card, Red card, Substitution, Kickoff, Halftime and Full time. An editor can rename them in each live blog.

A kind with points is a key event by itself, so the timeline shows it. Give `key_event` to one without points that belongs there too, such as the 20-minute red card here.

Goal and VAR review are only for soccer. A sport with goals adds its own:

```php
'hockey-goal' => array(
	'label'  => __( 'Goal', 'gaffr-hockey' ),
	'icon'   => 'hockey-ball',
	'points' => 1,
),
```

Try it now. Put your folder in `wp-content/plugins` as `gaffr-hockey`, or link it as the [README of this repository](../README.md#try-one-from-this-repository) says. Activate Gaffr and your plugin, and add a Scoreboard and a Hockey Live Blog to a post. The other blocks still have the columns and field of rugby.

### 4. Change the sport

In `includes/sport.php`, change the columns, formations and field, or remove what you do not need. All three are optional. So are `ends`, the minutes at which the parts of a match end. With them, halftime without a minute goes after the stoppage time, if the last entry is from the final minutes of the half. A minute is always right.

`table` is for the competitions of Gaffr: what a win is worth, what an editor types besides the score, and which team is first when two are level. `bonus` is a function that gets both teams and the settings, and returns the bonus points of one. Leave `table` out, and your sport has no competitions.

A table shows the columns that fit. A `priority` from 1 to 99 says how early one of yours leaves a narrow table: the lowest goes first. Without one it goes after goals for and against, and before wins, draws and losses. Bonus points say more in a narrow table than those three, which have 70, so rugby gives them 75:

```php
'rugby-bonus' => array(
	'short'    => _x( 'BP', 'bonus points', 'gaffr-rugby' ),
	'label'    => __( 'Bonus points', 'gaffr-rugby' ),
	'priority' => 75,
),
```

The columns of Gaffr need no priority: `difference` has 90, `played` 80, and `for` and `against` 40. Keep it to a few columns on a phone, and look at the table at 320 and 390 pixels.

The numbers of a formation have to add up to the players in it. Without your plugin, Gaffr puts the first number at the bottom of the field. Place the first players at the bottom too, and the team does not turn around. Rugby has them at the top, because its shirts are numbered from the front.

### 5. Change the rest

- `includes/variations.php`: `formation` has to be one of yours from `includes/sport.php`. Then the words, such as "Replacements" and "Points for", the stats, and the blocks that you offer
- `includes/patterns.php`
- `tests/match-test.php` and `tests/browser.mjs`: they play rugby matches, so they fail once your kinds are in
- `tests/plugin-test.php`: keep it, and change it only if you offer other blocks or patterns
- `demo/`, `README.md` and `readme.txt`

## What is public

Only use what is in the [reference of Gaffr](https://github.com/thomasguillot/gaffr/blob/main/docs/reference.md). Functions that start with `gaffr_` are private and can change in any version. `tests/plugin-test.php` fails when the plugin uses one, so keep that test.

What an extension can and cannot do yet is in [Add another sport](https://github.com/thomasguillot/gaffr/blob/main/docs/add-another-sport.md).

## Decisions

- **Points and cards** follow the [Laws of the Game](https://passport.world.rugby/laws-of-the-game/) of World Rugby: Law 8.1 for the points, Law 9 for the cards, and the variations for sevens.
- **The 20-minute red card is for elite fifteens.** Law 9.30 has it only there, and not for intentional and highly dangerous actions. Other matches, and sevens, use Red card. The kind is offered in every rugby live blog, because Gaffr does not know the level of a match.
- **One icon for all kicks at goal.** The label next to it says which one it was.
- **A lineup shows yellow and red cards and substitutions**, which are Gaffr's own. Gaffr has no marks in a lineup for the kinds of an extension, so tries and the 20-minute red card are in the live blog, the timeline and, for tries, the scoreboard.
- **The slug of the sport is `rugby`**, without the name of this plugin. Another rugby plugin can then take over the posts. Icons, kinds and the column for bonus points start with `rugby-`.
- **Bonus points only in a competition.** Four tries, and a defeat by seven or fewer, are the most common rules. Each can be turned off. The rule of three tries more than the other team is not in it. In a table that is typed, nobody can work them out.
- **A competition is a league**, with one table for all teams. The pools of a sevens tournament are tables that somebody types.
- **An older Gaffr still works.** One without competitions has no live scores and no table that follows. The patterns leave both out, and a notice asks to update Gaffr, because nobody would find out why otherwise.
- **Teams level on points** go by points difference, then by points scored. Leagues differ here, and some count wins first: an editor can choose the order by hand.
- **The patterns have their own helpers** for columns and tabs, because those of Gaffr are private.
- **No rugby league.** Its scores are worth other points, so it needs kinds of its own.

## Tests

They need the [WordPress test library](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/) and a built copy of Gaffr:

```bash
composer install
WP_TESTS_DIR=/path/to/tests/phpunit GAFFR_DIR=/path/to/gaffr composer test
```

Run it in the root of the repository. `composer lint` checks the coding standards.

The browser test adds the blocks and patterns in the editor, looks for errors, and checks the demo page with axe-core on a phone and a desktop. It needs a throwaway site with both plugins active and the demo content:

```bash
npm install
npx playwright install chromium
SITE_URL=https://example.test WP_CLI="wp --path=/path/to/site" node rugby/tests/browser.mjs
```

## Translations

The plugin is in English. [languages/gaffr-rugby.pot](languages/gaffr-rugby.pot) has all texts. Put a translation next to it, such as `gaffr-rugby-fr_FR.mo`. WordPress finds it by the `Domain Path` in the plugin header. After a change of a text, write the template again in the root of the repository:

```bash
wp i18n make-pot rugby rugby/languages/gaffr-rugby.pot --slug=gaffr-rugby --exclude=demo,tests --headers='{"Report-Msgid-Bugs-To":"https://github.com/thomasguillot/gaffr-extensions/issues"}'
```

Variations save words such as "Replacements" in the post, so those stay in the language they were added in.

## Demo

[demo/seed.php](demo/seed.php) makes a made-up league on a throwaway site, with a match, its table and a sevens lineup, and sets the permalinks to the name of the post. Running it again replaces them:

```bash
wp eval-file wp-content/plugins/gaffr-rugby/demo/seed.php
```

Or open it in Playground, with a built copy of Gaffr. In this folder, run:

```bash
npx @wp-playground/cli@latest server --port=9486 --blueprint=demo/blueprint-local.json --mount=/path/to/gaffr:/wordpress/wp-content/plugins/gaffr --mount=.:/wordpress/wp-content/plugins/gaffr-rugby
```

The clubs, players and places are invented, and the crests were drawn for this demo. `demo/`, `tests/` and this file are not in the plugin zip.
