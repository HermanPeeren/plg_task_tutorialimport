# Writing a tutorial page

The pages of a series live in `src/media/plg_task_tutorialimport/series/<series>/pages/`, one plain HTML file per item
of `series.json`. Start from [page-template.html](page-template.html). The published Content Management tutorials on
https://guide.joomla.org/tutorials are the model; this is what they have in common.

## What a tutorial is

- Learning by doing: a series of steps the reader repeats on their own site, with a reproducible result. The path
  matters more than the result.
- It is seldom complete and does not show every way to do something: it shows the simplest way to reach the goal.
- No long explanations. The concepts are what the reader learns by doing the steps; they are named at the end.

## Fixed order of a tutorial page

1. **Opening**: one or two short paragraphs about what we are going to make on the example site, in everyday words,
   without the concepts that the tutorial teaches.
2. **Prerequisites**: the tutorials to do first, as links (`href="sb:5.2"` for a Site Building item, `href="sm:3.1"`
   for a Site Maintenance item, `href="cm:2.2"` for a Content Management tutorial; the importer turns them into real
   links).
3. **Setup**: what must exist before the steps start.
4. **Steps**: `h3` per part, an `ol` per part. One action per `li`, with the labels exactly as Joomla shows them in
   `<strong>`, values to type in `<em>`, and `<strong>Result:</strong>` for what the reader then sees. End with a
   "View the result" part and a closing paragraph.
5. **Play the Guided Tour of this tutorial**: the `div.playground-tour` block. With a tour, the `tutorial-tour` meta
   tag names its file in `tours/en/`; without one, the block holds the outline of the tour still to be made.
6. **Concepts**: the concepts this tutorial taught, each with a one-line explanation.
7. **More Information**: links to the User Guide and other existing articles.
8. **Still missing** (`div.tutorial-todo`): what this draft lacks. It goes into the GitHub issue.

An **overview** page (the chapter pages: 1, 2, 3, ...) has: an opening, what you will be able to do after the chapter,
a short explanation of the ideas behind it (this is where a diagram goes), the list of tutorials of the chapter with
links, More Information and Still missing. No steps and no tour.

A **how-to guide** (17.3) has: the goal, the prerequisites, the steps, and More Information; it does not teach.

## Language

- British English, as in the rest of the Joomla documentation. Short sentences, second person ("you").
- Labels of buttons, menus and fields exactly as Joomla 6.2 shows them. When unsure, look them up in the language
  files of the development site: `joomla/administrator/language/en-GB/*.ini` and `joomla/language/en-GB/*.ini`.
- Menu paths as `<strong>Content &gt; Articles</strong>`.

## Screenshots

`<figure class="image"><img src="images/<number>/<name>.png" alt="..." width="..." height="..." loading="lazy">
<figcaption>...</figcaption></figure>`, the image in `series/<series>/images/<number>/`. A screenshot that is wanted
but not made yet is a `<figure class="screenshot-todo"><figcaption>Screenshot: what it should show</figcaption></figure>`
and a line under Still missing.

## The running example: the Greenway Cycling Club

Every Site Building tutorial adds to one site: the website of the Greenway Cycling Club, a small local club that
organises rides every weekend. (This is a proposal; the sheet still says "theme still to be chosen".)

- Pages: Home (latest news and the next rides), About Us (History, The Board), Rides (Planned Rides, Ride Reports),
  News, Members (members only: ride calendar, documents), Contact, Privacy.
- Categories: About, News, Rides (with Planned Rides and Ride Reports under it), Members.
- Menus: Main Menu; a Members Menu that shows after logging in; a Footer Menu (Privacy, Contact).
- Later: custom fields for rides (distance in km, difficulty, start location), a contact form for the secretary,
  sponsors as banners, members who register and log in, ride leaders who write ride reports in their own category,
  a Dutch version of the site, and going live on a host.
- In Site Maintenance the site is live on a host (Site Building 17); the local copy stays for trying things out
  and for restoring backups.
- Site name: *Greenway Cycling Club*. Local address: `http://localhost/greenway` (the folder name may differ per
  local server tool).

## Guided tours

A tour is a Joomla Playground blueprint in `tours/en/<alias>.json` (Site Maintenance: `tours/en/site-maintenance/<alias>.json`), in the format of the tours in
https://github.com/joomla-projects/joomla-playground/tree/main/web/public/blueprints/tours: a `runPHP` step that creates
what the Setup section needs, the `runPHP` step that patches the guided tours plugin, and a `runSql` step that inserts
the tour (`uid` `joomlaguide-sb-<alias>`, for Site Maintenance `joomlaguide-sm-<alias>`) and its steps into `#__guidedtours` and `#__guidedtour_steps`. Its link:

`https://joomla-projects.github.io/joomla-playground/?blueprint-url=https://raw.githubusercontent.com/HermanPeeren/plg_task_tutorialimport/main/tours/en/<alias>.json`

Only tutorials that work inside a browser Playground get a tour. Installing a server, installing Joomla, mail, hosting
and anything that needs a download from the internet cannot.
