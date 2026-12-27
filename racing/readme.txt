=== Gaffr Racing ===
Contributors: thomasguillot
Tags: motorsport, racing, rally, live blog, results
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Motor racing for the Gaffr blocks: flags and pit stops in the live blog, results for races, classes and rallies, and championship tables.

== Description ==

Gaffr has blocks for match days, such as a live blog and a league table. They are made for soccer. This plugin adds motor racing: formula and electric formula racing, endurance and GT racing, and rally. It needs [Gaffr](https://github.com/thomasguillot/gaffr).

* **Live blog.** Choose a type such as Safety car, Pit stop, Overtake, Power boost, Driver change, Stage finish or Red flag. Type "Lap 23", "3 h 45" or "SS9" where a match has its minute.
* **Results that follow the race.** Publish an overtake, a retirement, a disqualification, a fastest lap or a pit stop with its driver, and the table changes with it, also on pages that are open. Paste a new running order at any time, and publish it without saving the post.
* **Results for every discipline.** One block for a race, a qualifying session, an endurance race with classes, a stage, or a rally overall. Paste a table with its headings from a spreadsheet or a web page, and the columns fall into place.
* **Standings.** The team, points, wins, podiums and dropped points of the drivers, or those of the teams, with a mark for who went up or down.

A table shows the columns that fit. On a phone those are the position, the name and the gap, the time or the points. Places gained and lost have an arrow and a number. A car that is out has letters such as DNF, and screen readers hear the words.

You type or paste the data yourself: the plugin does not fetch results, and makes no requests to any outside service.

= Other sports on the same site =

Posts about soccer and other sports stay as they are. An editor chooses racing by adding a racing block or pattern. There is no setting.

== Installation ==

1. Install and activate Gaffr.
2. Download gaffr-racing.zip from the [latest release](https://github.com/thomasguillot/gaffr-extensions/releases/latest). In Plugins, choose Add Plugin, then Upload Plugin, and activate it.
3. In a new post, open the block inserter, choose Patterns, then Racing, and add Race Coverage, Endurance Race Coverage, Rally Coverage or Racing Championship Tables.

Or search the block inserter for "racing" and add one block at a time.

WordPress does not offer updates for this plugin. To update it, upload the zip of the new version in the same way and choose to replace the current one.

== Frequently Asked Questions ==

= How do I paste results? =

Copy the table together with its headings, select an empty Race Results block and paste. It knows headings such as Pos, No, Driver, Co-driver, Team, Car, Class, Grid, Q1, Laps, Time, Gap, Interval, Pits, Best lap, Penalty and Pts. A message says which columns were left out. Without headings nothing is guessed: add a first row with them and paste again.

To update a table, paste the new one with its headings into any cell. To change a few cells, paste those without headings.

= Do the results follow the live blog? =

Yes, when both are in the same post. The first table follows, and the block says so. Another one can: choose it with Change source in its toolbar.

1. Before the start, fill in or paste the grid, and save the post.
2. During the race, choose a type such as Overtake, pick the driver, and type the new place. Publish the entry, and the table changes on every open page. A corrected or deleted entry corrects the table.
3. To replace the whole order, paste it into the table and choose Update Results. You do not have to save the post. Only later entries change it from then on.

These types change the table: Overtake, for any change of place, Retirement, Disqualified, Fastest lap and Pit stop. An entry without a driver changes nothing.

= Why are some gaps empty? =

When a car changes places, its gap and those of the cars it passed are no longer true, so they go. With a new leader all gaps go. Paste the order again to have them back.

= How does a rally follow? =

Paste the overall table after each stage and choose Update Results. A retirement can be an entry.

= How do I keep the final results in the post? =

When the race is over, paste the official results. Then choose Entered manually with Change source in the toolbar, and save the post. The live blog no longer changes the table.

= How do I enter a tie? =

Type the position, such as =2, for each of them. Positions that you leave empty are counted.

= How do I enter a car that did not finish? =

Select its row and choose Change status in the toolbar. The reason goes where the time would be. If the car was still classified, type its position as well.

= How do I show the classes of an endurance race? =

Add Endurance Results, or turn on "Rank each class by itself" in the sidebar, and fill in the class of each car.

= Which lap is the fastest? =

The block marks the best one in the column Best lap, for each class. Turn that column off to have no mark.

= How do I enter a lap in the live blog? =

Type "Lap 27". A number alone is a minute.

= Does it work out points or dropped scores? =

No. Every championship has its own rules, so you type them. Drivers who are level on points keep the order that you give them.

= What happens when I turn it off? =

Results stay on the page as a plain table, as they were when the post was last saved in the editor. The championship tables keep the names and points. Entries of the live blog keep their lap and text, and lose the racing labels and icons. All of it is back when you turn the plugin on again.

== Changelog ==

= 1.0.0 =

* Initial release
