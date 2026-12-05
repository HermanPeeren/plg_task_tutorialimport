# Security review

The plugin is checked against the Security section of the Joomla Programmers Manual
(<https://manual.joomla.org/docs/next/security/>).

This review is a **release step**: before a version is tagged, go through the checklist at the end. The rules
that can be checked automatically are tested in `tests/Unit/Page/PageConverterTest.php` and
`tests/Unit/Run/ImportFactoryTest.php` (part of `composer test`, so of CI).

Last full review: 0.2.0, 2026-12-05.

## What is input here

1. **The task form**, filled in by a backend user who may manage scheduled tasks. The values are filtered by the
   form (`int`, `cmd`, `string`) and validated again in `ImportFactory::settings()`.
2. **The series folder**: `series.json` and the HTML pages. They come with the plugin or are put on the server by
   someone with file access, so they are trusted more than web input, but they are still checked, because the
   articles are saved without Joomla's text filters (the models are called directly, not through a form).

There are no frontend entry points: no controller, no form submission, no AJAX endpoint, no file uploads, no use
of `$_GET`, `$_POST`, `$_COOKIE` or `$_SERVER`. The task runs from the Scheduler: CLI, web cron, the lazy
scheduler or Run Test.

## Fundamentals

| Input | Filtered / validated | Where |
|---|---|---|
| series | one of the bundled series in `ImportFactory::BUNDLED`, or `custom`; anything else is refused | `ImportFactory::folder()` |
| series folder | must be an existing folder inside the site (realpath, then a prefix check) | `ImportFactory::insideSite()` |
| menu type | `[A-Za-z0-9_-]{1,24}` | `ImportFactory::settings()` |
| module positions | `[A-Za-z0-9_-]*` | `ImportFactory::settings()` |
| language | `*` or a tag like `en-GB` | `ImportFactory`, `SeriesReader` |
| ids, state, budget | `(int)`, clamped | `ImportFactory::settings()` |
| series.json | JSON with depth limit; numbers, aliases and languages by pattern; `related` prefixes `[a-z]+` pointing to an alias by pattern; page paths relative, without `..`, `\` or `:` | `SeriesReader` |
| image paths in pages | `images/<path>.<png,jpg,gif,webp,svg>` without `..`; copied only under `images/tutorials/<series alias>/` | `PageConverter::moveImages()` |
| tour file name | `[a-z0-9-]+\.json` | `PageConverter::fillTour()` |

## Common vulnerabilities

### XSS

The article text comes from the pages. `PageConverter::makeSafe()` removes `script`, `iframe`, `object`, `embed`,
`form`, `style`, `link`, `meta` and `base` elements, every `on*` attribute, and `javascript:`, `vbscript:` and
`data:text` URLs. Titles and descriptions are saved as text; the series description is escaped with
`htmlspecialchars()`. Inline SVG is kept (diagrams); its scripts and event handlers are removed by the same rules.

### SQL injection

All queries use the query builder with bound parameters or `quote()`. Saving goes through Joomla's own models.

### File system

The only files written are image copies, to a path made of a fixed prefix and a source path that matched the
pattern above. Nothing is deleted.

### CSRF

There is no request handling of its own; the Task Scheduler's forms carry Joomla's token.

## Resource use

A run stops when its time budget (5–300 seconds, default 20) is used up and returns `WILL_RESUME`. Pages are read
one at a time; nothing large is held in memory.

## Known limits

- A series folder is trusted to the extent described above: someone who can write files inside the site can put
  HTML in articles. That person can already change the site's PHP files.
- The importer does not delete articles or menu items whose page was removed from the series.

## Release checklist

- [ ] No new input without a filter in the form and validation in `ImportFactory` or `SeriesReader`.
- [ ] `PageConverter::makeSafe()` still runs before anything else touches the page.
- [ ] All queries use the query builder with bound values.
- [ ] Files are written only under `images/tutorials/`.
- [ ] `composer test`, `composer analyse`, `composer cs` and `composer audit` pass.
- [ ] Update "Last full review" above.
