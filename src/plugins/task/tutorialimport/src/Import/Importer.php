<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Import;

use Yepr\Plugin\Task\TutorialImport\Page\PageConverter;
use Yepr\Plugin\Task\TutorialImport\Run\Clock;
use Yepr\Plugin\Task\TutorialImport\Series\Series;
use Yepr\Plugin\Task\TutorialImport\Series\SeriesItem;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * One run of importing a series: categories, articles, the menu items and the two modules.
 *
 * The import keeps no state between runs. Every run walks all the steps in order; a step
 * whose record is already as wanted only reads, so what is done is skipped cheaply, and a
 * run that stops at its time budget goes on where it stopped on the next run. Running it
 * again after the pages changed updates exactly what changed.
 *
 * The steps:
 * 1. a category for the series, and one per chapter under it;
 * 2. an article per page, in its chapter's category, with its images copied into the site;
 * 3. a menu item per page, in the hierarchy of the series, under the chosen menu item;
 * 4. the articles again, now that every page has its menu item, so that links between pages
 *    (href="sb:5.2") point to the menu item of the page they link to;
 * 5. a side menu module with the series' menu items, and a search module, on all those pages.
 *
 * Links between pages point to menu items (index.php?Itemid=...), not to articles: on a site
 * without the language filter, Joomla's router does not find a menu item in a language other
 * than "All" for an article link, and the page would then show without the series' modules.
 */
final class Importer
{
	/**
	 * @param   callable(string, string): void  $log  Message and priority (info, warning, error).
	 */
	public function __construct(
		private readonly ContentWriter $writer,
		private readonly PageConverter $converter,
		private readonly Clock $clock,
		private $log
	) {
	}

	public function run(Series $series, ImportSettings $settings): RunOutcome
	{
		$start   = $this->clock->now();
		$written = 0;
		$checked = 0;
		$steps   = $this->steps($series, $settings);

		foreach ($steps as $wrote) {
			$checked++;
			$written += $wrote ? 1 : 0;

			// Out of time after a step that wrote: stop here. Only a write is checked against the budget,
			// so every run gets at least one write done, however many done steps it walks through
			// first; those only read. When this was the last step, the next run finds everything done.
			if ($wrote && $this->clock->now() - $start >= $settings->timeBudget) {
				return new RunOutcome(false, $written, $checked);
			}
		}

		return new RunOutcome(true, $written, $checked);
	}

	/**
	 * Each step yields whether it wrote anything.
	 *
	 * @return  \Generator<int, bool>
	 */
	private function steps(Series $series, ImportSettings $settings): \Generator
	{
		$language = $settings->language !== '' ? $settings->language : $series->language;
		$root     = $series->root();

		// 1. Categories.
		$categories = [];
		$rootKey    = $series->key($root, 'category');
		$categories[$root->number] = yield from $this->category($rootKey, [
			'title'       => $series->title,
			'alias'       => $series->alias,
			'parent_id'   => $settings->parentCategory > 0 ? $settings->parentCategory : 1,
			'description' => $series->description === '' ? '' : '<p>' . htmlspecialchars($series->description) . '</p>',
			'language'    => $language,
			'published'   => $settings->state,
			'note'        => $rootKey,
		], $settings);

		foreach ($series->chapters() as $chapter) {
			$key = $series->key($chapter, 'category');
			$categories[$chapter->number] = yield from $this->category($key, [
				'title'       => $chapter->displayTitle(),
				'alias'       => $chapter->alias,
				'parent_id'   => $categories[$root->number],
				'description' => '',
				'language'    => $language,
				'published'   => $settings->state,
				'note'        => $key,
			], $settings);
		}

		// 2. Articles.
		$articles = [];

		foreach ($series->items as $item) {
			$catid = $categories[$series->chapterOf($item)->number] ?? $categories[$root->number];
			$articles[$item->number] = yield from $this->article($series, $item, $catid, $language, $settings);
		}

		// 3. Menu items.
		$menutype = $settings->menutype;
		$parentId = 1;
		$level    = 0;

		if ($settings->parentMenuItem > 0) {
			$place = $this->writer->menuItemPlace($settings->parentMenuItem);

			if ($place === null) {
				throw new \RuntimeException(\sprintf('There is no menu item %d to put the series under.', $settings->parentMenuItem));
			}

			$menutype = $place['menutype'];
			$parentId = $settings->parentMenuItem;
			$level    = $place['level'];
		} else {
			yield $this->writer->ensureMenuType($menutype, ucfirst($menutype));
		}

		$menuItems = [];

		foreach ($series->items as $item) {
			$key = $series->key($item, 'menu');
			$menuItems[$item->number] = yield from $this->save('MenuItem', $key, [
				'menutype'  => $menutype,
				'title'     => $item->isRoot() ? $series->title : $item->displayTitle(),
				'alias'     => $item->isRoot() ? $series->alias : $item->alias,
				'parent_id' => $item->isRoot() ? $parentId : $menuItems[(string) $item->parent],
				'link'      => 'index.php?option=com_content&view=article&id=' . $articles[$item->number],
				'language'  => $language,
				'published' => $settings->state,
				'note'      => $key,
			], $settings->noTranslation);
		}

		// 4. The articles again: links between pages now point to their menu items.
		foreach ($series->items as $item) {
			$catid = $categories[$series->chapterOf($item)->number] ?? $categories[$root->number];
			yield from $this->article($series, $item, $catid, $language, $settings);
		}

		// 5. The side menu and the search module, on every page of the series.
		$pages = array_values($menuItems);
		sort($pages);
		$key = $series->key($root, 'sidemenu');

		yield from $this->module($key, [
			'title'     => $series->title,
			'module'    => 'mod_menu',
			'position'  => $settings->sideMenuPosition,
			'published' => 1,
			'showtitle' => 1,
			'language'  => '*',
			'note'      => $key,
			'params'    => json_encode([
				'menutype'        => $menutype,
				'base'            => (string) $menuItems[$root->number],
				'startLevel'      => (string) ($level + 2),
				'endLevel'        => '0',
				'showAllChildren' => '1',
			], JSON_THROW_ON_ERROR),
		], $pages);

		if ($settings->searchPosition !== '') {
			$key = $series->key($root, 'search');

			yield from $this->module($key, [
				'title'     => 'Search ' . $series->title,
				'module'    => 'mod_finder',
				'position'  => $settings->searchPosition,
				'published' => 1,
				'showtitle' => 0,
				'language'  => '*',
				'note'      => $key,
				'params'    => json_encode(['show_button' => '1', 'show_label' => '0', 'opensearch' => '0'], JSON_THROW_ON_ERROR),
			], $pages);
		}

		($this->log)(\sprintf('Imported the series %s: %d pages.', $series->title, \count($series->items)), 'info');
	}

	/**
	 * @param   array<string, int|string>  $fields
	 *
	 * @return  \Generator<int, bool, mixed, int>
	 */
	private function category(string $key, array $fields, ImportSettings $settings): \Generator
	{
		return yield from $this->save('Category', $key, $fields, $settings->noTranslation);
	}

	/**
	 * @return  \Generator<int, bool, mixed, int>
	 */
	private function article(Series $series, SeriesItem $item, int $catid, string $language, ImportSettings $settings): \Generator
	{
		$page = $this->converter->convert(
			(string) file_get_contents($series->folder . '/' . $item->file),
			'images/tutorials/' . $series->alias . '/',
			fn (string $prefix, string $number): ?string => $this->link($series, $prefix, $number),
			$series->tourBaseUrl,
			$settings->showDrafts
		);

		$copied = false;

		foreach ($page->images as $source => $target) {
			if (is_file($series->folder . '/' . $source)) {
				$copied = $this->writer->copyFile($series->folder . '/' . $source, $target) || $copied;
			} else {
				($this->log)(\sprintf('Page %s: the image %s is missing.', $item->number, $source), 'warning');
			}
		}

		if ($copied) {
			yield true;
		}

		$key = $series->key($item);

		return yield from $this->save('Article', $key, [
			'title'     => $item->isRoot() ? $series->title : $item->displayTitle(),
			'alias'     => $item->isRoot() ? $series->alias : $item->alias,
			'catid'     => $catid,
			'introtext' => $page->html,
			'fulltext'  => '',
			'metadesc'  => $page->description,
			'language'  => $language,
			'state'     => $settings->state,
			'note'      => $key,
		], $settings->noTranslation);
	}

	/**
	 * The URL of a page another page links to: its menu item, else its article, else null.
	 */
	private function link(Series $series, string $prefix, string $number): ?string
	{
		if ($prefix === strtolower($series->code) || $prefix === $series->alias) {
			$target = $series->item($number);

			if ($target === null) {
				return null;
			}

			$menuItem = $this->writer->findMenuItem($series->key($target, 'menu'));

			if ($menuItem !== null) {
				return 'index.php?Itemid=' . (int) $menuItem['id'];
			}

			$article = $this->writer->findArticle($series->key($target));

			return $article === null
				? null
				: \sprintf('index.php?option=com_content&view=article&id=%d&catid=%d', $article['id'], $article['catid']);
		}

		return $series->links[$prefix][$number] ?? null;
	}

	/**
	 * @param   'Category'|'Article'|'MenuItem'  $kind
	 * @param   array<string, int|string>        $fields
	 *
	 * @return  \Generator<int, bool, mixed, int>
	 */
	private function save(string $kind, string $key, array $fields, bool $noTranslation): \Generator
	{
		$stored = match ($kind) {
			'Category' => $this->writer->findCategory($key),
			'Article'  => $this->writer->findArticle($key),
			'MenuItem' => $this->writer->findMenuItem($key),
		};

		if ($stored !== null && !$this->differs($fields, $stored)) {
			yield false;

			return (int) $stored['id'];
		}

		$id = $stored === null ? null : (int) $stored['id'];

		$id = match ($kind) {
			'Category' => $this->writer->saveCategory($id, $fields, $noTranslation),
			'Article'  => $this->writer->saveArticle($id, $fields, $noTranslation),
			'MenuItem' => $this->writer->saveMenuItem($id, $fields, $noTranslation),
		};

		($this->log)(\sprintf('%s %s: %s.', $stored === null ? 'Added' : 'Updated', strtolower($kind), $fields['title']), 'info');

		yield true;

		return $id;
	}

	/**
	 * @param   array<string, int|string>  $fields
	 * @param   list<int>                  $pages
	 *
	 * @return  \Generator<int, bool, mixed, int>
	 */
	private function module(string $key, array $fields, array $pages): \Generator
	{
		$stored = $this->writer->findModule($key);
		$wanted = $fields + ['assigned' => implode(',', $pages)];

		if ($stored !== null && !$this->differs($wanted, $stored)) {
			yield false;

			return (int) $stored['id'];
		}

		$id = $this->writer->saveModule($stored === null ? null : (int) $stored['id'], $fields, $pages);

		($this->log)(\sprintf('%s module: %s.', $stored === null ? 'Added' : 'Updated', $fields['title']), 'info');

		yield true;

		return $id;
	}

	/**
	 * Whether a stored record differs from what is wanted, in the fields the importer sets.
	 *
	 * Parameters (JSON) are compared by the keys the importer sets, because Joomla adds its own.
	 *
	 * @param   array<string, int|string>  $wanted
	 * @param   array<string, int|string>  $stored
	 */
	private function differs(array $wanted, array $stored): bool
	{
		foreach ($wanted as $field => $value) {
			if ($field === 'params') {
				$want = json_decode((string) $value, true);
				$have = json_decode((string) ($stored['params'] ?? ''), true);

				if (!\is_array($want) || !\is_array($have)) {
					return true;
				}

				foreach ($want as $name => $setting) {
					if ((string) ($have[$name] ?? '') !== (string) $setting) {
						return true;
					}
				}

				continue;
			}

			if (!\array_key_exists($field, $stored) || $this->normalise((string) $stored[$field]) !== $this->normalise((string) $value)) {
				return true;
			}
		}

		return false;
	}

	private function normalise(string $value): string
	{
		return trim(str_replace("\r\n", "\n", $value));
	}
}
