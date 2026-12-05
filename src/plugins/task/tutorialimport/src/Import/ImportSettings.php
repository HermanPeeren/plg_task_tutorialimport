<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Import;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * What one import task is set to do, from its parameters.
 */
final class ImportSettings
{
	/**
	 * @param   string  $folder              Absolute path of the series folder.
	 * @param   int     $parentCategory      The category to put the series under; 0 for the top level.
	 * @param   string  $menutype            The menu for the series when it has no parent menu item.
	 * @param   int     $parentMenuItem      The menu item to put the series under; 0 for the top level of $menutype.
	 * @param   string  $sideMenuPosition    Template position of the side menu module.
	 * @param   string  $searchPosition      Template position of the search module; empty for none.
	 * @param   string  $language            Language of everything made; empty for the series' own.
	 * @param   int     $state               1 published, 0 unpublished.
	 * @param   bool    $showDrafts          Keep "Still missing" and screenshot placeholders in the articles.
	 * @param   bool    $noTranslation       Mark everything "No need for translation" in the translation queue.
	 * @param   int     $timeBudget          Seconds of work per run.
	 */
	public function __construct(
		public readonly string $folder,
		public readonly int $parentCategory = 0,
		public readonly string $menutype = 'mainmenu',
		public readonly int $parentMenuItem = 0,
		public readonly string $sideMenuPosition = 'sidebar-left',
		public readonly string $searchPosition = 'sidebar-right',
		public readonly string $language = '',
		public readonly int $state = 1,
		public readonly bool $showDrafts = true,
		public readonly bool $noTranslation = true,
		public readonly int $timeBudget = 20
	) {
	}
}
