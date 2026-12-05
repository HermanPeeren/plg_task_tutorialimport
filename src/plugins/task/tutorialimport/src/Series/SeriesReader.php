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
 * Reads and checks a series folder: its series.json and that every page it names is there.
 *
 * Everything that is wrong is reported at once, so a series is fixed in one go; nothing is
 * imported from a series with an error.
 */
final class SeriesReader
{
	private const NUMBER = '/^\d+(\.\d+[a-z]?)*$/';

	private const ALIAS = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

	private const LANGUAGE = '/^(\*|[a-z]{2,3}-[A-Z]{2})$/';

	/**
	 * @throws  InvalidSeries
	 */
	public function read(string $folder): Series
	{
		$folder = rtrim(str_replace('\\', '/', $folder), '/');
		$file   = $folder . '/series.json';

		if (!is_file($file)) {
			throw new InvalidSeries(\sprintf('No series.json in %s.', $folder));
		}

		try {
			$data = json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
		} catch (\JsonException $e) {
			throw new InvalidSeries(\sprintf('series.json is not valid JSON: %s.', $e->getMessage()));
		}

		if (!\is_array($data)) {
			throw new InvalidSeries('series.json must hold an object.');
		}

		$errors = [];
		$title  = $this->string($data, 'title');
		$alias  = $this->string($data, 'alias');

		if ($title === '') {
			$errors[] = 'The series has no title.';
		}

		if (!preg_match(self::ALIAS, $alias)) {
			$errors[] = 'The series alias must be lower case letters, digits and hyphens.';
		}

		$language = $this->string($data, 'language') ?: '*';

		if (!preg_match(self::LANGUAGE, $language)) {
			$errors[] = \sprintf('"%s" is not a language tag like en-GB, or *.', $language);
		}

		$items = $this->items(\is_array($data['items'] ?? null) ? $data['items'] : [], $folder, $errors);
		$links   = $this->links(\is_array($data['links'] ?? null) ? $data['links'] : [], $errors);
		$related = $this->related(\is_array($data['related'] ?? null) ? $data['related'] : [], $errors);

		if ($errors !== []) {
			throw new InvalidSeries(implode("\n", $errors));
		}

		return new Series(
			$folder,
			$title,
			$alias,
			$this->string($data, 'code'),
			$language,
			$this->string($data, 'description'),
			$this->string($data, 'tourBaseUrl'),
			$items,
			$links,
			$related
		);
	}

	/**
	 * @param   array<mixed>  $rows
	 * @param   list<string>  $errors
	 *
	 * @return  list<SeriesItem>
	 */
	private function items(array $rows, string $folder, array &$errors): array
	{
		$items = [];

		foreach ($rows as $index => $row) {
			if (!\is_array($row)) {
				$errors[] = \sprintf('Item %d is not an object.', $index + 1);

				continue;
			}

			$number = $this->string($row, 'number');
			$label  = $number === '' ? 'Item ' . ($index + 1) : 'Item ' . $number;
			$parent = isset($row['parent']) && \is_scalar($row['parent']) && (string) $row['parent'] !== '' ? (string) $row['parent'] : null;
			$item   = new SeriesItem(
				$number,
				$this->string($row, 'title'),
				$this->string($row, 'alias'),
				$parent,
				$this->string($row, 'type') ?: 'tutorial',
				$this->string($row, 'file')
			);

			if (!preg_match(self::NUMBER, $number)) {
				$errors[] = \sprintf('%s: "%s" is not a number like 5, 5.3 or 2.1a.', $label, $number);
			}

			if (isset($items[$number])) {
				$errors[] = \sprintf('%s appears twice.', $label);
			}

			if ($item->title === '') {
				$errors[] = \sprintf('%s has no title.', $label);
			}

			if (!preg_match(self::ALIAS, $item->alias)) {
				$errors[] = \sprintf('%s: the alias must be lower case letters, digits and hyphens.', $label);
			}

			if (!$this->safeRelativePath($item->file)) {
				$errors[] = \sprintf('%s: "%s" is not a path inside the series folder.', $label, $item->file);
			} elseif (!is_file($folder . '/' . $item->file)) {
				$errors[] = \sprintf('%s: there is no page %s.', $label, $item->file);
			}

			$items[$number] = $item;
		}

		if ($items === []) {
			$errors[] = 'The series has no items.';

			return [];
		}

		$roots = array_filter($items, static fn (SeriesItem $item): bool => $item->isRoot());

		if (\count($roots) !== 1) {
			$errors[] = \sprintf('A series has exactly one item without a parent, its introduction; this one has %d.', \count($roots));

			return [];
		}

		foreach ($items as $item) {
			if ($item->parent !== null && !isset($items[$item->parent])) {
				$errors[] = \sprintf('Item %s: its parent %s is not in the series.', $item->number, $item->parent);
			}
		}

		if ($errors !== []) {
			return [];
		}

		return $this->parentsFirst($items, $errors);
	}

	/**
	 * The items in their own order, but every parent before its children.
	 *
	 * @param   array<string, SeriesItem>  $items
	 * @param   list<string>               $errors
	 *
	 * @return  list<SeriesItem>
	 */
	private function parentsFirst(array $items, array &$errors): array
	{
		$ordered = [];
		$placed  = [];

		while (\count($ordered) < \count($items)) {
			$progress = false;

			foreach ($items as $number => $item) {
				if (isset($placed[$number]) || ($item->parent !== null && !isset($placed[$item->parent]))) {
					continue;
				}

				$ordered[]       = $item;
				$placed[$number] = true;
				$progress        = true;
			}

			if (!$progress) {
				$errors[] = 'The parents of the items form a loop.';

				return [];
			}
		}

		return $ordered;
	}

	/**
	 * @param   array<mixed>  $data
	 * @param   list<string>  $errors
	 *
	 * @return  array<string, array<string, string>>
	 */
	private function links(array $data, array &$errors): array
	{
		$links = [];

		foreach ($data as $prefix => $map) {
			if (!\is_string($prefix) || !preg_match('/^[a-z]+$/', $prefix) || !\is_array($map)) {
				$errors[] = 'links: every key is a lower case prefix with an object of number => URL.';

				continue;
			}

			foreach ($map as $number => $url) {
				if (!\is_string($url) || !preg_match('#^https?://#', $url)) {
					$errors[] = \sprintf('links.%s.%s is not an http(s) URL.', $prefix, $number);

					continue;
				}

				$links[$prefix][(string) $number] = $url;
			}
		}

		return $links;
	}

	/**
	 * @param   array<mixed>  $data
	 * @param   list<string>  $errors
	 *
	 * @return  array<string, string>
	 */
	private function related(array $data, array &$errors): array
	{
		$related = [];

		foreach ($data as $prefix => $alias) {
			if (!\is_string($prefix) || !preg_match('/^[a-z]+$/', $prefix) || !\is_string($alias) || !preg_match(self::ALIAS, $alias)) {
				$errors[] = 'related: every key is a lower case prefix with the alias of another series.';

				continue;
			}

			$related[$prefix] = $alias;
		}

		return $related;
	}

	private function safeRelativePath(string $path): bool
	{
		return $path !== ''
			&& !str_contains($path, '\\')
			&& !str_starts_with($path, '/')
			&& !preg_match('#(^|/)\.\.?(/|$)#', $path)
			&& !str_contains($path, ':');
	}

	/**
	 * @param   array<mixed>  $data
	 */
	private function string(array $data, string $key): string
	{
		return isset($data[$key]) && \is_scalar($data[$key]) ? trim((string) $data[$key]) : '';
	}
}
