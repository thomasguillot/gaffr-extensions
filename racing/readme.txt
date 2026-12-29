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

== Documentation ==

How to set up the plugin and use it, step by step and with pictures: https://gaffr.space.fast

For AI assistants, a list of all the documentation pages: https://gaffr.space.fast/llms.txt

== Frequently Asked Questions ==

= How do I paste results? =

Copy the table together with its headings, select an empty Race Results block and paste. It knows headings such as Pos, No, Driver, Co-driver, Team, Car, Class, Grid, Q1, Laps, Time, Gap, Interval, Pits, Best lap, Penalty and Pts. A message says which columns were left out. Without headings nothing is guessed: add a first row with them and paste again.

To update a table, paste the new one with its headings into any cell. To change a few cells, paste those without headings.

= Do the results follow the live blog? =

Yes, when both are in the same post. The first table follows, and the block says so. Another one can: choose it with Change source in its toolbar.

1. Before the start, fill in or paste the grid, and save the post.
2. During the race, choose a type such as Overtake, pick the driver, and type the new place. Publish the entry, and the table changes on every open page. Until the end, a corrected or deleted entry corrects the table.
3. For a new order, paste it into the table and choose Update Results. You do not have to save the post. Only later entries change it from then on. To correct an earlier one, change the table.
4. After the race, set the live blog to Ended and save the post.

These types change the table: Overtake, for a car that gains places, Penalty and Incident, for one that loses some, Retirement, Disqualified, Fastest lap and Pit stop. A penalty or an incident without a new place, and any entry without a driver, change nothing.

= Can readers see which lap it is? =

Yes, above the results that follow the live blog: "Lap 41 of 52". Type the total in the block before the race, or leave it empty.

The lap comes from your latest entry. When nothing happens for a few laps, use the plus button next to the status of the live blog. Readers get the new lap without an entry, and you do not have to save the post. The minus button takes a click back. You can type the number too: Enter publishes it, and so does leaving the field. Escape drops it. If you do neither for two minutes, readers see "Live", so the lap is never far behind. A new entry then starts without a lap and shows its time, unless you type one. On a circuit where a lap takes longer than two minutes, readers see "Live" for the rest of each lap.

An endurance race can count hours and a rally stages. The patterns do that already, and "Counts in" in the settings of the live blog changes it.

= What happens to columns and cars that my new order does not have? =

They stay. Team, grid and other columns are still there after you paste a list with only positions, drivers and gaps. If a driver is not in the list, the block says so, and you choose Mark as Retired or Remove from Table. If a car that was out is at the end of the list, the block asks whether it is Back in the Race.

= Can I lose an order that I pasted? =

It waits in your browser until you choose Update Results, also when you load the page again. The browser asks before you leave.

= Why are some gaps, laps or points empty? =

When a car changes places, some of its values and of those it passed are no longer true, so they go. With a new leader all gaps go. When points are no longer right, the whole column is hidden. Paste the order again, or type the points of all cars that had some, to have them back.

= A car is back in the race. What do I do? =

Select its row and choose Change status, then Finished, in the toolbar. In a race where you have not pasted a new order since, you can also delete the entry that took it out.

= How does a rally follow? =

Paste the overall table after each stage and choose Update Results. A retirement can be an entry.

= How do I keep the final results in the post? =

Set the live blog to Ended with the post open in the editor, and save the post. The table is then in the post itself, also without this plugin and after an export. If you open the post only later, choose Keep in Post in the block and save.

A later entry, such as a disqualification hours after the race, still changes the table. Save the post again to keep that too.

If you correct or delete an entry from before the end, the block asks: "This changes the final results. Update them?" Nothing changes for readers until you choose, and save the post.

= How do I enter a tie? =

Type the position, such as =2, for each of them. Positions that you leave empty are counted.

= How do I enter a car that did not finish? =

Select its row and choose Change status in the toolbar. The reason goes where the time would be. If the car was still classified, type its position as well.

= How do I show the classes of an endurance race? =

Add Endurance Results, or turn on "Rank each class by itself" in the sidebar, and fill in the class of each car.

= Which lap is the fastest? =

The block marks the best one in the column Best lap, for each class. Turn that column off to have no mark.

= How do I enter a lap in the live blog? =

Type its number, or use the arrow keys: a new entry starts with the latest lap. 27 shows as Lap 27. Other text, such as 3 h 45 or SS9, shows as typed.

= Does it work out points or dropped scores? =

No. Every championship has its own rules, so you type them. Drivers who are level on points keep the order that you give them.

= What happens when I turn it off? =

Results stay on the page as a plain table, as they were when the post was last saved in the editor. Save it after the end of the live blog, or the table is the one from before the race. The championship tables keep the names and points. Entries of the live blog keep their lap and text, and lose the racing labels and icons. All of it is back when you turn the plugin on again.

== Changelog ==

= 1.0.0 =

* Initial release
