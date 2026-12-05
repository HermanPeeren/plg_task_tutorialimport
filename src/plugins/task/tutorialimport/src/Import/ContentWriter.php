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
 * Where the importer reads and writes categories, articles, menus and modules.
 *
 * Every record the importer makes carries a key in its note, so it is found again on the
 * next run and updated instead of added. JoomlaContentWriter saves through Joomla's own
 * models, so their events run (versions, workflow, the translation queue's opt-out); the
 * unit tests use an in-memory writer.
 *
 * Fields are passed and returned as strings and ints as the database holds them; the
 * importer compares what it wants with what is stored and only saves a difference.
 */
interface ContentWriter
{
	/**
	 * @return  array<string, int|string>|null  The record's fields with its id, or null.
	 */
	public function findCategory(string $key): ?array;

	/**
	 * @param   array<string, int|string>  $fields
	 *
	 * @return  int  The id.
	 */
	public function saveCategory(?int $id, array $fields, bool $noTranslation): int;

	/**
	 * @return  array<string, int|string>|null
	 */
	public function findArticle(string $key): ?array;

	/**
	 * @param   array<string, int|string>  $fields
	 */
	public function saveArticle(?int $id, array $fields, bool $noTranslation): int;

	/**
	 * Makes the menu if it is not there.
	 *
	 * @return  bool  Whether it was made now.
	 */
	public function ensureMenuType(string $menutype, string $title): bool;

	/**
	 * A menu item that was not made by the importer, such as the one to put a series under.
	 *
	 * @return  array{menutype: string, level: int}|null
	 */
	public function menuItemPlace(int $id): ?array;

	/**
	 * @return  array<string, int|string>|null
	 */
	public function findMenuItem(string $key): ?array;

	/**
	 * @param   array<string, int|string>  $fields
	 */
	public function saveMenuItem(?int $id, array $fields, bool $noTranslation): int;

	/**
	 * @return  array<string, int|string>|null  With 'assigned': the menu item ids, sorted, comma separated.
	 */
	public function findModule(string $key): ?array;

	/**
	 * @param   array<string, int|string>  $fields
	 * @param   list<int>                  $menuItemIds  The pages the module shows on.
	 */
	public function saveModule(?int $id, array $fields, array $menuItemIds): int;

	/**
	 * Copies a file into the site when it is not there or differs.
	 *
	 * @param   string  $source  Absolute path.
	 * @param   string  $target  Relative to the site root.
	 *
	 * @return  bool  Whether it was copied.
	 */
	public function copyFile(string $source, string $target): bool;
}
