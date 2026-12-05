<?php

/**
 * Puts the screenshots taken by `npm run screenshots` into a series: copies each one to
 * series/<series>/images/<number>/<name>.png, replaces the screenshot-todo
 * figure it was made for, and takes its line out of the page's "Still missing" list.
 *
 * Run it again after retaking the screenshots: figures already placed are left alone, the
 * images are overwritten.
 *
 * Usage: php tools/place-screenshots.php [series]   (default site-building; the list of
 * screenshots per series is in tools/screenshots/<series>.php)
 */

declare(strict_types=1);

$name   = $argv[1] ?? 'site-building';
$root   = \dirname(__DIR__);
$shots  = $root . '/tests/cypress/screenshots/' . $name . '.cy.js';
$series = $root . '/src/media/plg_task_tutorialimport/series/' . $name;

$map = __DIR__ . '/screenshots/' . $name . '.php';

if (!preg_match('/^[a-z0-9-]+$/', $name) || !is_file($map) || !is_dir($series)) {
    fwrite(STDERR, "Unknown series $name.
");
    exit(1);
}

/*
 * number => list of [file name, text in the todo caption, caption, alt text, text in the "Still missing" line].
 * The "Still missing" text is matched inside one <li>; null leaves the list as it is.
 *
 * @var array<string, list<array{string, string, string, string, ?string}>> $screenshots
 */
$screenshots = require $map;

$errors = 0;

foreach ($screenshots as $number => $list) {
    $pages = glob($series . '/pages/' . $number . '-*.html') ?: [];

    if (\count($pages) !== 1) {
        fwrite(STDERR, "No single page for $number.\n");
        $errors++;
        continue;
    }

    $page = $pages[0];
    $html = (string) file_get_contents($page);

    foreach ($list as [$name, $todo, $caption, $alt, $missing]) {
        $source = $shots . '/' . $number . '--' . $name . '.png';

        if (!is_file($source)) {
            fwrite(STDERR, "Missing screenshot $number--$name.png; run npm run screenshots first.\n");
            $errors++;
            continue;
        }

        $target = $series . '/images/' . $number . '/' . $name . '.png';

        if (!is_dir(\dirname($target))) {
            mkdir(\dirname($target), 0755, true);
        }

        copy($source, $target);
        [$width, $height] = getimagesize($target) ?: [0, 0];

        $pattern = '#<figure class="screenshot-todo">\s*<figcaption>Screenshot:[^<]*?' . preg_quote($todo, '#') . '[^<]*</figcaption>\s*</figure>#s';
        $figure  = \sprintf(
            '<figure class="image"><img src="images/%s/%s.png" alt="%s" width="%d" height="%d" loading="lazy">'
                . "\n<figcaption>%s</figcaption></figure>",
            $number,
            $name,
            htmlspecialchars($alt, ENT_QUOTES | ENT_HTML5),
            $width,
            $height,
            htmlspecialchars($caption, ENT_NOQUOTES | ENT_HTML5)
        );

        $html = preg_replace($pattern, $figure, $html, 1, $count) ?? $html;

        if ($count === 0 && !str_contains($html, "images/$number/$name.png")) {
            fwrite(STDERR, "No screenshot-todo with \"$todo\" in " . basename($page) . ".\n");
            $errors++;
        }

        if ($missing !== null) {
            $html = preg_replace('#\n[ \t]*<li>[^<]*' . preg_quote($missing, '#') . '[^<]*</li>#', '', $html, 1) ?? $html;
        }

        echo "$number  $name.png  {$width}x$height\n";
    }

    file_put_contents($page, $html);
}

exit($errors > 0 ? 1 : 0);
