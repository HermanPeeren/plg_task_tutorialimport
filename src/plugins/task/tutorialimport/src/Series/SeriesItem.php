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
 * One page of a series: a chapter overview, a tutorial, a tab of a tutorial or a how-to guide.
 *
 * The number is the item's place in the series ("0" is the series itself, "5" a chapter,
 * "5.3" a tutorial in it, "2.1a" a tab of tutorial 2.1). It is also the item's key: the
 * importer finds what it made before by it.
 */
final class SeriesItem
{
	public function __construct(
		public readonly string $number,
		public readonly string $title,
		public readonly string $alias,
		public readonly ?string $parent,
		public readonly string $type,
		public readonly string $file
	) {
	}

	public function isRoot(): bool
	{
		return $this->parent === null;
	}

	/**
	 * The title as the menu and the article show it: "5.3 Submenus". The series itself keeps its plain title.
	 */
	public function displayTitle(): string
	{
		return $this->isRoot() ? $this->title : $this->number . ' ' . $this->title;
	}
}
