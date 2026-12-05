<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Series;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A tutorial series as its series.json describes it: the folder it was read from, its
 * items in an order where every parent comes before its children, and the links that
 * the pages may use with a prefix (`href="cm:2.2"`).
 */
final class Series
{
	/**
	 * @param   list<SeriesItem>                      $items  Parents before children; the first is the root.
	 * @param   array<string, array<string, string>>  $links  Per prefix, per number, the URL.
	 */
	public function __construct(
		public readonly string $folder,
		public readonly string $title,
		public readonly string $alias,
		public readonly string $code,
		public readonly string $language,
		public readonly string $description,
		public readonly string $tourBaseUrl,
		public readonly array $items,
		public readonly array $links
	) {
	}

	public function root(): SeriesItem
	{
		return $this->items[0];
	}

	public function item(string $number): ?SeriesItem
	{
		foreach ($this->items as $item) {
			if ($item->number === $number) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * The item's chapter: the ancestor right under the root. The root is its own chapter,
	 * and so is a chapter.
	 */
	public function chapterOf(SeriesItem $item): SeriesItem
	{
		$current = $item;

		while ($current->parent !== null) {
			$parent = $this->item($current->parent);

			if ($parent === null || $parent->isRoot()) {
				return $current;
			}

			$current = $parent;
		}

		return $current;
	}

	/**
	 * The chapters: the items right under the root.
	 *
	 * @return  list<SeriesItem>
	 */
	public function chapters(): array
	{
		$root = $this->root()->number;

		return array_values(array_filter($this->items, static fn (SeriesItem $item): bool => $item->parent === $root));
	}

	/**
	 * The key that marks what the importer made for an item, in the `note` of the record.
	 */
	public function key(SeriesItem $item, string $kind = ''): string
	{
		return 'tutorialimport:' . $this->alias . ':' . $item->number . ($kind === '' ? '' : ':' . $kind);
	}
}
