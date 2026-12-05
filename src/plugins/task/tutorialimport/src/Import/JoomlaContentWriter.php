<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Import;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Reads with the query builder and saves through Joomla's own administrator models.
 *
 * Saving through the models, not straight into the tables, keeps everything Joomla does
 * on a save: assets, the nested sets of categories and menu items, the workflow of
 * articles, versions, and the content events other extensions listen to. One of those is
 * the translation queue of com_translations: the `com_translations.no_need_for_translation`
 * value in the saved data marks an item as not to be translated, which the import does
 * while the tutorials are English-only drafts. Without com_translations that value is
 * ignored.
 */
final class JoomlaContentWriter implements ContentWriter
{
	public function __construct(private readonly DatabaseInterface $db, private readonly string $siteRoot)
	{
	}

	public function findCategory(string $key): ?array
	{
		return $this->find(
			'#__categories',
			['id', 'title', 'alias', 'parent_id', 'description', 'language', 'published', 'note'],
			$key,
			$this->db->quoteName('extension') . ' = ' . $this->db->quote('com_content')
		);
	}

	public function saveCategory(?int $id, array $fields, bool $noTranslation): int
	{
		$model = $this->model('com_categories', 'Category');
		$model->setState('category.extension', 'com_content');

		$data = ['id' => $id ?? 0, 'extension' => 'com_content', 'access' => 1] + $fields + $this->translation($noTranslation);

		return $this->saveWith($model, $data, 'category.id', 'category');
	}

	public function findArticle(string $key): ?array
	{
		return $this->find(
			'#__content',
			['id', 'title', 'alias', 'catid', 'introtext', 'fulltext', 'metadesc', 'language', 'state', 'note'],
			$key
		);
	}

	public function saveArticle(?int $id, array $fields, bool $noTranslation): int
	{
		$data = ['id' => $id ?? 0, 'access' => 1] + $fields + $this->translation($noTranslation);

		return $this->saveWith($this->model('com_content', 'Article'), $data, 'article.id', 'article');
	}

	public function ensureMenuType(string $menutype, string $title): bool
	{
		$query = $this->db->createQuery()
			->select('COUNT(*)')
			->from($this->db->quoteName('#__menu_types'))
			->where($this->db->quoteName('menutype') . ' = :menutype')
			->bind(':menutype', $menutype);

		if ((int) $this->db->setQuery($query)->loadResult() > 0) {
			return false;
		}

		$this->saveWith(
			$this->model('com_menus', 'Menu'),
			['id' => 0, 'menutype' => $menutype, 'title' => $title, 'description' => '', 'client_id' => 0],
			'menu.id',
			'menu'
		);

		return true;
	}

	public function menuItemPlace(int $id): ?array
	{
		$query = $this->db->createQuery()
			->select($this->db->quoteName(['menutype', 'level']))
			->from($this->db->quoteName('#__menu'))
			->where($this->db->quoteName('id') . ' = :id')
			->where($this->db->quoteName('client_id') . ' = 0')
			->bind(':id', $id, ParameterType::INTEGER);

		$row = $this->db->setQuery($query)->loadAssoc();

		return \is_array($row) ? ['menutype' => (string) $row['menutype'], 'level' => (int) $row['level']] : null;
	}

	public function findMenuItem(string $key): ?array
	{
		return $this->find(
			'#__menu',
			['id', 'menutype', 'title', 'alias', 'parent_id', 'link', 'language', 'published', 'note'],
			$key,
			$this->db->quoteName('client_id') . ' = 0'
		);
	}

	public function saveMenuItem(?int $id, array $fields, bool $noTranslation): int
	{
		$data = [
			'id'                => $id ?? 0,
			'type'              => 'component',
			'component_id'      => $this->componentId('com_content'),
			'access'            => 1,
			'browserNav'        => 0,
			'home'              => 0,
			'img'               => '',
			'template_style_id' => 0,
			// 0: leave the item where it is among its siblings on an update.
			'menuordering'      => 0,
			// A tutorial page shows no details block (category, dates, hits), as on guide.joomla.org.
			'params'            => [
				'show_title'           => '1',
				'show_category'        => '0',
				'show_parent_category' => '0',
				'show_author'          => '0',
				'show_create_date'     => '0',
				'show_modify_date'     => '0',
				'show_publish_date'    => '0',
				'show_hits'            => '0',
				'show_item_navigation' => '0',
			],
		] + $fields + $this->translation($noTranslation);

		return $this->saveWith($this->model('com_menus', 'Item'), $data, 'item.id', 'menu item');
	}

	public function findModule(string $key): ?array
	{
		$module = $this->find(
			'#__modules',
			['id', 'title', 'module', 'position', 'published', 'showtitle', 'language', 'note', 'params'],
			$key,
			$this->db->quoteName('client_id') . ' = 0'
		);

		if ($module === null) {
			return null;
		}

		$id    = (int) $module['id'];
		$query = $this->db->createQuery()
			->select($this->db->quoteName('menuid'))
			->from($this->db->quoteName('#__modules_menu'))
			->where($this->db->quoteName('moduleid') . ' = :id')
			->bind(':id', $id, ParameterType::INTEGER);

		$pages = array_map('intval', $this->db->setQuery($query)->loadColumn() ?: []);
		sort($pages);
		$module['assigned'] = implode(',', $pages);

		return $module;
	}

	public function saveModule(?int $id, array $fields, array $menuItemIds): int
	{
		$params = json_decode((string) ($fields['params'] ?? '{}'), true);

		$data = [
			'id'         => $id ?? 0,
			'client_id'  => 0,
			'access'     => 1,
			// 1: only on the pages in 'assigned'.
			'assignment' => 1,
			'assigned'   => $menuItemIds,
		] + $fields;

		$data['params'] = \is_array($params) ? $params : [];

		return $this->saveWith($this->model('com_modules', 'Module'), $data, 'module.id', 'module');
	}

	public function copyFile(string $source, string $target): bool
	{
		$path = $this->siteRoot . '/' . $target;

		if (is_file($path) && sha1_file($path) === sha1_file($source)) {
			return false;
		}

		if (!is_dir(\dirname($path)) && !mkdir(\dirname($path), 0755, true) && !is_dir(\dirname($path))) {
			throw new \RuntimeException(\sprintf('Cannot make the folder for %s.', $target));
		}

		if (!copy($source, $path)) {
			throw new \RuntimeException(\sprintf('Cannot copy %s.', $target));
		}

		return true;
	}

	/**
	 * @param   list<string>  $columns
	 *
	 * @return  array<string, int|string>|null
	 */
	private function find(string $table, array $columns, string $key, string $extraCondition = ''): ?array
	{
		$query = $this->db->createQuery()
			->select($this->db->quoteName($columns))
			->from($this->db->quoteName($table))
			->where($this->db->quoteName('note') . ' = :note')
			->bind(':note', $key)
			->order($this->db->quoteName('id'));

		if ($extraCondition !== '') {
			$query->where($extraCondition);
		}

		$row = $this->db->setQuery($query, 0, 1)->loadAssoc();

		if (!\is_array($row)) {
			return null;
		}

		return array_map(static fn (mixed $value): string => (string) $value, $row);
	}

	/**
	 * @return  array<string, array<string, int>>
	 */
	private function translation(bool $noTranslation): array
	{
		return $noTranslation ? ['com_translations' => ['no_need_for_translation' => 1]] : [];
	}

	private function componentId(string $element): int
	{
		$query = $this->db->createQuery()
			->select($this->db->quoteName('extension_id'))
			->from($this->db->quoteName('#__extensions'))
			->where($this->db->quoteName('type') . ' = ' . $this->db->quote('component'))
			->where($this->db->quoteName('element') . ' = :element')
			->bind(':element', $element);

		return (int) $this->db->setQuery($query)->loadResult();
	}

	private function model(string $component, string $name): AdminModel
	{
		$extension = Factory::getApplication()->bootComponent($component);

		if (!$extension instanceof MVCFactoryServiceInterface) {
			throw new \RuntimeException(\sprintf('%s has no MVC factory.', $component));
		}

		/*
		 * Some saves load the item's form (the article's workflow does). FormModel::loadForm() looks
		 * for forms under JPATH_COMPONENT: the component that handles the request. A task runs
		 * under com_scheduler, or on the command line where there is none and the constant is not
		 * defined at all. So the component's own form paths are added here, and the constant is
		 * defined when it is missing; it only ever adds search paths.
		 */
		$admin = JPATH_ADMINISTRATOR . '/components/' . $component;

		if (!\defined('JPATH_COMPONENT')) {
			\define('JPATH_COMPONENT', $admin);
		}

		Form::addFormPath($admin . '/forms');
		Form::addFieldPath($admin . '/src/Field');

		$model = $extension->getMVCFactory()->createModel($name, 'Administrator', ['ignore_request' => true]);

		if (!$model instanceof AdminModel) {
			throw new \RuntimeException(\sprintf('No %s model in %s.', $name, $component));
		}

		return $model;
	}

	/**
	 * @param   array<string, mixed>  $data
	 */
	private function saveWith(AdminModel $model, array $data, string $idState, string $what): int
	{
		if (!$model->save($data)) {
			throw new \RuntimeException(\sprintf('Cannot save the %s "%s": %s', $what, (string) ($data['title'] ?? ''), (string) $model->getError()));
		}

		$id = (int) $model->getState($idState);

		return $id > 0 ? $id : (int) ($data['id'] ?? 0);
	}
}
