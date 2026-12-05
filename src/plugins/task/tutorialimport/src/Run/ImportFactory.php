<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Run;

use Yepr\Plugin\Task\TutorialImport\Import\ContentWriter;
use Yepr\Plugin\Task\TutorialImport\Import\Importer;
use Yepr\Plugin\Task\TutorialImport\Import\ImportSettings;
use Yepr\Plugin\Task\TutorialImport\Page\PageConverter;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Turns a task's parameters into ImportSettings, and builds the Importer.
 */
final class ImportFactory
{
	/**
	 * The series that comes with the plugin, used when the task names no folder.
	 */
	public const BUNDLED_SERIES = 'media/plg_task_tutorialimport/series/site-building';

	private const POSITION = '/^[A-Za-z0-9_-]*$/';

	public function __construct(
		private readonly ContentWriter $writer,
		private readonly PageConverter $converter,
		private readonly Clock $clock,
		private readonly string $siteRoot
	) {
	}

	/**
	 * @param   callable(string, string): void  $log
	 */
	public function importer(callable $log): Importer
	{
		return new Importer($this->writer, $this->converter, $this->clock, $log);
	}

	/**
	 * @throws  MissingConfiguration
	 */
	public function settings(object $params): ImportSettings
	{
		$folder = trim($this->string($params, 'series_folder'));
		$folder = $folder === '' ? self::BUNDLED_SERIES : $folder;
		$path   = $this->insideSite($folder);

		$menutype = $this->string($params, 'menutype') ?: 'mainmenu';

		if (!preg_match('/^[A-Za-z0-9_-]{1,24}$/', $menutype)) {
			throw new MissingConfiguration('The menu must be a menu type like mainmenu (letters, digits, - and _).');
		}

		$sideMenu = $this->string($params, 'sidemenu_position') ?: 'sidebar-left';
		$search   = $this->string($params, 'search_position');

		if (!preg_match(self::POSITION, $sideMenu) || !preg_match(self::POSITION, $search)) {
			throw new MissingConfiguration('A module position has only letters, digits, - and _.');
		}

		$language = $this->string($params, 'language');

		if ($language !== '' && !preg_match('/^(\*|[a-z]{2,3}-[A-Z]{2})$/', $language)) {
			throw new MissingConfiguration(\sprintf('"%s" is not a language tag like en-GB.', $language));
		}

		return new ImportSettings(
			$path,
			max(0, (int) ($params->parent_category ?? 0)),
			$menutype,
			max(0, (int) ($params->parent_menuitem ?? 0)),
			$sideMenu,
			$search,
			$language,
			(int) ($params->state ?? 1) === 1 ? 1 : 0,
			(int) ($params->show_drafts ?? 1) === 1,
			(int) ($params->no_translation ?? 1) === 1,
			min(300, max(5, (int) ($params->time_budget ?? 20)))
		);
	}

	/**
	 * A series folder must be inside the site, so a task cannot read files from elsewhere on the server.
	 *
	 * @throws  MissingConfiguration
	 */
	private function insideSite(string $folder): string
	{
		$root = realpath($this->siteRoot);
		$path = realpath(preg_match('#^([A-Za-z]:)?[/\\\\]#', $folder) ? $folder : $this->siteRoot . '/' . $folder);

		if ($root === false || $path === false || !is_dir($path)) {
			throw new MissingConfiguration(\sprintf('There is no folder %s.', $folder));
		}

		$root = rtrim(str_replace('\\', '/', $root), '/') . '/';
		$path = str_replace('\\', '/', $path);

		if (!str_starts_with($path . '/', $root)) {
			throw new MissingConfiguration('The series folder must be inside the site.');
		}

		return $path;
	}

	private function string(object $params, string $name): string
	{
		$value = $params->$name ?? '';

		return \is_scalar($value) ? trim((string) $value) : '';
	}
}
