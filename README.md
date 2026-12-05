# Tutorial import

A Joomla task plugin that imports a tutorial series, written as plain HTML pages with a `series.json`, into a Joomla
site: a category per chapter, an article per page, a menu item per page in the hierarchy of the series, and a side
menu and a Smart Search module on all those pages.

It comes with the first series: **Site Building**, the draft tutorials that take a reader from an empty computer to a
live Joomla site, for the Joomla User Guide (https://guide.joomla.org/tutorials). Their guided tours for the
[Joomla Playground](https://joomla-projects.github.io/joomla-playground/) are in [tours/en](tours/en).

## Use

1. Install the package (Joomla 6.1 or later, PHP 8.3 or later). The plugin is enabled on install.
2. In **System > Scheduled Tasks**, add a task of the type **Tutorials: import a series**. Leave the series folder
   empty for the Site Building series, choose where the series goes (parent category, parent menu item or menu) and
   the positions of the side menu and the search module.
3. Run it. A run works for at most its time budget (20 seconds by default) and the next run goes on where it
   stopped; the log says "All done" when the whole series is in. Running it again after the pages changed updates
   what changed.

While the tutorials are English-only drafts, the task marks everything "No need for translation" for the Translations
component, and keeps the "Still missing" block of every page visible.

## Write a page

See [docs/writing-tutorials.md](docs/writing-tutorials.md) and [docs/page-template.html](docs/page-template.html).

## Develop

See [docs/development.md](docs/development.md) and [docs/security-review.md](docs/security-review.md).

## License

GNU General Public License version 3 or later; see [LICENSE](LICENSE).
