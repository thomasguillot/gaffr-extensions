=== Gaffr Rugby ===
Contributors: thomasguillot
Tags: rugby, live blog, scoreboard, lineup, league table
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Rugby union and sevens for the Gaffr blocks: live scoring, the fifteen on their field, and tables with bonus points.

== Description ==

Gaffr has blocks for match days: a live blog, a scoreboard, a timeline, stats, lineups and a league table. They are made for soccer. This plugin adds rugby union and sevens. It needs [Gaffr](https://github.com/thomasguillot/gaffr).

* **Live blog.** Choose Try, Conversion, Penalty goal, Drop goal or Penalty try, with the team and the player. There is also Missed kick, 20-minute red card and TMO review.
* **Scoreboard.** It adds up the points and lists who scored, when and how: "Quillan 6′ (pen), 18′ (con)".
* **Lineup.** Fifteens or sevens on a rugby field, with the replacements. Yellow and red cards and replacements come from the live blog, or enter them by hand.
* **Standings.** Points for, points against, and bonus points have columns of their own. The points difference is worked out.
* **Competitions.** The table of a league follows every match on every page, with the bonus points for tries and close defeats.
* **Match stats.** Start with territory, carries, lineouts and more, and change them as you like.

You type the data in yourself: the plugin does not fetch scores, and makes no requests to any outside service.

= Soccer on the same site =

Soccer posts stay as they are. An editor chooses rugby by adding a rugby block or pattern. There is no setting.

= For developers =

The plugin is also an example of how to add a sport to Gaffr. It is a few small PHP files, without a build step. Read or copy it on [GitHub](https://github.com/thomasguillot/gaffr-extensions/tree/main/rugby).

== Installation ==

1. Install and activate Gaffr.
2. Download gaffr-rugby.zip from the [latest release](https://github.com/thomasguillot/gaffr-extensions/releases/latest). In Plugins, choose Add Plugin, then Upload Plugin, and activate it.
3. In a new post, open the block inserter, choose Patterns, then Rugby, and add Rugby Live Match, the same with tabs, or Rugby Match Report.

Or search the block inserter for "rugby" and add one block at a time.

WordPress does not offer updates for this plugin. To update it, upload the zip of the new version in the same way and choose to replace the current one.

== Documentation ==

How to set up the plugin and use it, step by step and with pictures: https://gaffr.space.fast

For AI assistants, a list of all the documentation pages: https://gaffr.space.fast/llms.txt

== Frequently Asked Questions ==

= How do I enter a minute after 40 or 80? =

Type 40+2 or 80+1. Then the scoreboard knows that it is before halftime or full time. In sevens, type 7+1 or 14+1.

For halftime, type 40, or 7 in sevens. That is always right. Without a minute, halftime comes after the stoppage time of the half when your last entry is from its final minutes.

= How do I enter a yellow card that becomes a red card? =

Publish a Yellow card, then a 20-minute red card or a Red card for the same player when the decision is made. A lineup shows yellow and red cards. The 20-minute red card is in the live blog and the timeline.

The 20-minute red card is only for elite rugby with fifteen players. In other matches and in sevens, use Red card.

= How do I switch a lineup to sevens? =

Select the lineup and choose Sevens in its toolbar, where it says Fifteens.

= Does it work out bonus points? =

In a competition, yes. A win is four points and a draw two. There is a bonus point for four tries, penalty tries included, and one for a defeat by seven or fewer. You can turn off either one, change the points for a win or a draw, and correct a result by hand. For a match without a live blog, type the tries next to the score.

The other ways to award them, such as for three tries more than the other team, are not in it. In a table that you type yourself, the bonus points and the sum are yours.

= Can a competition be a sevens tournament? =

A competition is for a league, with one table. The table of a tournament with pools is one that you type: add Rugby Standings for each pool.

= Which team is first when two are level on points? =

The one with the better points difference, then the one that has scored more. If your league decides in another way, choose By hand under Teams Level on Points.

= Where are the points for and against? =

In the columns PF and PA. They show where the table has room for them. If they are missing in a post, make the table wide. The points difference counts them either way. A phone shows played, points difference and points, and the bonus points when there is room.

= Does it do rugby league? =

No. League has other points for the same scores, and thirteen players.

= What happens when I turn it off? =

Scores, names, minutes and texts stay. The rugby labels and icons no longer show, and neither do the notes that say how points were scored, the markings of the field and the bonus points. The fifteen then stand in rows with the front row at the bottom. A table that follows a competition does not show, because it would be wrong without the bonus points. The scores of the matches do. All of it is back when you turn the plugin on again.

== Changelog ==

= 1.0.0 =

* Initial release
