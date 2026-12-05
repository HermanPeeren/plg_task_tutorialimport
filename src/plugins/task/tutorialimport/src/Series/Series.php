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
	 * @param   array<string, array<string, string>>  $links    Per prefix, per number, the URL.
	 * @param   array<string, string>                 $related  Per prefix, the alias of another series
	 *                                                          imported by this plugin, such as sb => site-building.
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
		public readonly array $links,
		public readonly array $related = []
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
	 * The key that marks what the importer made for an item, in the `note` of the record.
	 */
	public function key(SeriesItem $item, string $kind = ''): string
	{
		return self::keyOf($this->alias, $item->number, $kind);
	}

	/**
	 * The key of an item of any series, also one that is not read here, such as a related series.
	 */
	public static function keyOf(string $alias, string $number, string $kind = ''): string
	{
		return 'tutorialimport:' . $alias . ':' . $number . ($kind === '' ? '' : ':' . $kind);
	}
}
