# Development

## Layout

`src/` is the root of the installable package, laid out as it will be on a site:

```
src/
  tutorialimport.xml                     the manifest
  script.php                             install script (a service provider): Joomla 6.1 / PHP 8.3 checks, enables the plugin
  plugins/task/tutorialimport/
    services/provider.php                the composition root: registers the services, builds the plugin lazily
    forms/import.xml                     the task's parameters
    language/en-GB/                      plg_task_tutorialimport(.sys).ini
    src/
      Extension/TutorialImport.php       the task plugin: parameters in, exit code out (OK / WILL_RESUME / KNOCKOUT)
      Run/ImportFactory.php              validates a task's parameters into ImportSettings and builds the Importer
      Run/Clock.php, SystemClock.php     time, for the time budget
      Series/SeriesReader.php            reads and checks a series folder: series.json and its pages
      Series/Series.php, SeriesItem.php  the series and its items, parents before children
      Page/PageConverter.php             one HTML page to the text of an article (links, images, tour, drafts, safety)
      Import/Importer.php                one run: categories, articles, menu items, articles again, modules
      Import/ContentWriter.php           interface; JoomlaContentWriter saves through Joomla's administrator models
  media/plg_task_tutorialimport/series/site-building/
    series.json                          the Site Building series: its items, their parents and page files
    pages/                               one plain HTML page per item
    images/                              screenshots, per item number
  media/plg_task_tutorialimport/series/site-maintenance/
                                         the Site Maintenance series, laid out the same way
tours/en/                                Joomla Playground blueprints with the guided tours (not in the package):
                                         Site Building at the top, Site Maintenance in site-maintenance/
docs/
  writing-tutorials.md                   how a tutorial page is written; the running example
  page-template.html                     the skeleton of a page
  site-building-items.json               the Site Building tab of the planning sheet, as data
  site-maintenance-items.json            the Site Maintenance tab of the planning sheet, as data
tests/
  Unit/                                  PHPUnit, no Joomla, no database
  Support/                               an in-memory writer and a fake clock
  Fixtures/series/                       a small series of four pages
  cypress/                               specs against the development site (e2e/), screenshot runs (capture/)
build/build.php                          zips src/ into build/plg_task_tutorialimport-<version>.zip
tools/                                   install-local.php, add-import-task.php, place-screenshots.php (screenshots/),
                                         phpstan-bootstrap.php
```

The namespace is `Yepr\Plugin\Task\TutorialImport`.

## A series

A series is a folder with a `series.json` and the pages it names:

```json
{
  "title": "Site Building", "alias": "site-building", "code": "SB", "language": "en-GB",
  "description": "...",
  "tourBaseUrl": "https://joomla-projects.github.io/joomla-playground/?blueprint-url=https://raw.githubusercontent.com/HermanPeeren/plg_task_tutorialimport/main/tours/en/",
  "links": { "cm": { "2.2": "https://guide.joomla.org/tutorials/content-management/..." } },
  "items": [
    { "number": "0", "title": "Site Building", "alias": "site-building", "parent": null, "type": "overview + reference", "file": "pages/0-site-building.html" },
    { "number": "5", "title": "...", "alias": "...", "parent": "0", ... },
    { "number": "5.3", "title": "Submenus", "alias": "submenus", "parent": "5", ... }
  ]
}
```

What the import makes of it:

| Series | Joomla |
|---|---|
| the series (item without parent) | a category under the chosen parent category, an article, a menu item under the chosen parent menu item |
| any other item (a chapter or a page) | an article in the series' category, a menu item under its parent's menu item |
| the whole series | a menu module (side menu) and a Smart Search module on all those menu items |

The chapters are only in the menu: all articles of a series are in its one category. (Version 0.1.0 also made a
category per chapter; running the task again moves the articles into the series' category and leaves those chapter
categories empty, to be removed by hand.)

Every record gets a key in its Note, `tutorialimport:<series alias>:<number>[:category|:menu|:sidemenu|:search]`, so
the next run finds it and updates it instead of adding another.

In the pages, `href="sb:5.2"` links to another page of the series (by the series' `code`), and `href="cm:2.2"` to a
URL from `links`. The links point to the menu item of the page.

A series can link to another series with `"related": {"sb": "site-building"}`: a prefix and the alias of that series.
Such a link goes to the other series' menu item when that series is imported on the same site, otherwise to the URL
for it in `links`, and otherwise the link is removed and its text stays. Site Maintenance links to Site Building this
way.

The task's **Series** field chooses a bundled series (`ImportFactory::BUNDLED`) or *My own series*, which reads the
folder in **Series folder** (relative to the site root). A new bundled series needs an entry in `BUNDLED`, an option
in `forms/import.xml` and a language string; `PackageTest` checks that they match.

## How a run works in portions

The import keeps no state. Every run walks all the steps; a step whose record is already as wanted only reads.
After every step that wrote something the time budget is checked; when it is used up the run stops and returns
`WILL_RESUME`, and the scheduler runs the task again on its next tick. Because only writing steps are checked, every
run gets at least one write done. When everything is as wanted the run logs "All done" and returns `OK`. Changing a
page and running the task again updates exactly that article.

## Translation

The tutorials are first English only. With "No need for translation" on (the default), every category, article and
menu item is saved with `com_translations.no_need_for_translation = 1`, which the Translations component's content
plugin stores as an opt-out in its queue. Without that component the value is ignored.

## The development site

`/joomla` holds Joomla 6.2.2, installed and git-ignored:

- URL: http://localhost/plg_task_tutorialimport/joomla (WAMP's Apache)
- database `jlatest-tutorialimport` (user `root`, no password), table prefix `jti_`
- the Super User of the local test site (see your personal instructions; not in this repository)

To set it up again from scratch (check the latest stable release first with
`gh release view --repo joomla/joomla-cms --json tagName --jq .tagName`):

```
curl -sSL -o joomla.tar.gz https://github.com/joomla/joomla-cms/releases/download/6.2.2/Joomla_6.2.2-Stable-Full_Package.tar.gz
mkdir joomla && tar -xzf joomla.tar.gz -C joomla
mysql -uroot -e "CREATE DATABASE \`jlatest-tutorialimport\`"
php joomla/installation/joomla.php install -n --site-name="Tutorial import dev" --admin-user=Admin --admin-username=<user> --admin-password=<password> --admin-email=admin@example.invalid --db-type=mysqli --db-host=localhost --db-user=root --db-pass= --db-name=jlatest-tutorialimport --db-prefix=jti_
rm -rf joomla/installation
mysql -uroot jlatest-tutorialimport -e "UPDATE jti_guidedtours SET autostart = 0"
composer install-local
php tools/add-import-task.php
php joomla/cli/joomla.php scheduler:run --id=<the id it printed>
```

`tools/add-import-task.php` adds the task for Site Building, under the top level of the Main Menu. For Site
Maintenance: `php tools/add-import-task.php '{"series":"site-maintenance"}' "Import Site Maintenance tutorials"`.

## Commands

| | |
|---|---|
| `composer test` | PHPUnit |
| `composer analyse` | PHPStan level 8 with deprecation rules, against `/joomla` |
| `composer cs` | phpcs: PSR-12, with Joomla's tabs and `_JEXEC` guard in `src/` |
| `composer cs-fix` | php-cs-fixer for tests, build and tools |
| `composer audit` | known vulnerabilities in dependencies |
| `composer build` | the installable zip |
| `composer install-local` | build, then install into `/joomla` |
| `npm run cypress` | the Cypress specs against `/joomla` (`cypress.env.json`) |
| `npm run screenshots` | takes the screenshots of every series (`tests/cypress/capture/<series>.cy.js`) on `/joomla`; see the Site Building spec for the site settings it expects |
| `php tools/place-screenshots.php <series>` | copies them into `images/<number>/` and replaces their screenshot-todo figures; the list per series is in `tools/screenshots/<series>.php` |

## Known limits

- Articles and menu items of pages that were removed from a series are not deleted.
- Joomla 6.2's administrator models report a failed save only through the deprecated `getError()`; the writer
  uses it until the models throw (see `phpstan.neon`).
- Saving an article loads its form, which needs `JPATH_COMPONENT`. On the command line that constant does not exist,
  so the writer defines it (and adds the component's form path) when it is missing.
- None of the guided tours has been run in a Playground yet; see the "Still missing" block of each page.
- Only the screenshots that a plain site can show are taken automatically (13 of them). The others need the club
  site as the earlier tutorials build it, or another product (WampServer, MAMP, phpMyAdmin, a host's control panel).
- `npm run cypress` empties `tests/cypress/screenshots`; run `place-screenshots.php` right after `npm run screenshots`.
