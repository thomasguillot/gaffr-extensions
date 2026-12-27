# Gaffr extensions

[Gaffr](https://github.com/thomasguillot/gaffr) is a WordPress plugin with a live blog and match blocks for soccer. An extension is a small plugin that adds another sport to those blocks. Soccer posts on the same site do not change.

| Extension | Plugin | For |
| --- | --- | --- |
| [Racing](racing/README.md) | `gaffr-racing` | Circuit, endurance and GT racing, and rally |
| [Rugby](rugby/README.md) | `gaffr-rugby` | Rugby union and sevens |

To install one, download its zip from the [latest release](https://github.com/thomasguillot/gaffr-extensions/releases/latest). It needs Gaffr, WordPress 7.2 and PHP 8.3.

## Start your own

Copy [rugby/](rugby/) and change it step by step: its [README](rugby/README.md#make-your-own) says how. The folder is a complete plugin. It shares no code with other extensions, so there is nothing else to understand. Your extension can live anywhere, also outside this repository. Its tests and coding standards then need a few files from here, which that README lists.

## Propose one

Open an issue first and say which sport, what an editor would type during a match, and who would use it. An extension in this repository needs:

- a folder with a name of one word, such as `hockey/`, for the plugin `gaffr-hockey`, with the main file `gaffr-hockey.php`
- its own `README.md`, `readme.txt`, `LICENSE`, tests and demo content
- only what is in the [reference of Gaffr](https://github.com/thomasguillot/gaffr/blob/main/docs/reference.md)
- made-up clubs, players and competitions in the demo

Then add it to the table above. The tools and workflows find it by its `readme.txt`.

## Try one from this repository

WordPress looks for plugins in the folders of `wp-content/plugins`, not deeper. Clone the repository somewhere else and link the extension:

```bash
git clone https://github.com/thomasguillot/gaffr-extensions.git
ln -s "$PWD/gaffr-extensions/rugby" /path/to/wp-content/plugins/gaffr-rugby
```

In a Docker container, mount `rugby/` as `wp-content/plugins/gaffr-rugby` instead: a link that points outside the container is broken in it.

## Development

Needs PHP 8.3 and Composer, and Node 26 for the releases and the browser tests.

```bash
composer install
composer lint            # coding standards of every extension
composer test            # tests of every extension
npm test                 # tests of the scripts, and of extensions with JavaScript
npm install
npm run release:archive  # a zip of every extension in release/
```

The tests need a copy of WordPress and Gaffr. See the [README of an extension](rugby/README.md#tests).

## Releases

All extensions have the same version and are released together. That is simpler than a version for each, and it says which ones were tested with each other. An extension without changes says so in its changelog.

- Pushing `main` runs the checks and releases nothing.
- Pushing `release` publishes a GitHub release with a zip for each extension, then merges `release` into `main`. `alpha` publishes a pre-release.
- [semantic-release](https://semantic-release.gitbook.io/) picks the version from the [Conventional Commits](https://www.conventionalcommits.org/) since the last one. Use the folder as the scope, such as `feat(rugby): add a kind for a scrum`. The change is then only in the changelog of that extension.

Nothing is sent to WordPress.org.

### Gaffr first

The checks run with the latest stable release of Gaffr, and a release publishes nothing when they fail. So when an extension needs something new from Gaffr, release Gaffr first. That includes the first release: Gaffr 1.0, then this repository.

To test with a Gaffr that is not released yet, open Actions, CI, Run workflow, and enter its branch, tag or commit. Or on your own computer, set `GAFFR_DIR` to a built copy of that branch.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
