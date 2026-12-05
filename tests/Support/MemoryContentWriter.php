<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\TutorialImport\Tests\Support;

use Yepr\Plugin\Task\TutorialImport\Import\ContentWriter;

/**
 * Categories, articles, menu items and modules in arrays, with a log of every save.
 */
final class MemoryContentWriter implements ContentWriter
{
    /** @var array<string, array<int, array<string, int|string>>> */
    public array $records = ['category' => [], 'article' => [], 'menu' => [], 'module' => []];

    /** @var list<string> */
    public array $menuTypes = [];

    /** @var array<int, array{menutype: string, level: int}> */
    public array $existingMenuItems = [];

    /** @var list<string> */
    public array $saves = [];

    /** @var array<string, string> */
    public array $files = [];

    /** @var list<bool> */
    public array $noTranslation = [];

    private int $nextId = 100;

    public function findCategory(string $key): ?array
    {
        return $this->find('category', $key);
    }

    public function saveCategory(?int $id, array $fields, bool $noTranslation): int
    {
        $this->noTranslation[] = $noTranslation;

        return $this->save('category', $id, $fields);
    }

    public function findArticle(string $key): ?array
    {
        return $this->find('article', $key);
    }

    public function saveArticle(?int $id, array $fields, bool $noTranslation): int
    {
        $this->noTranslation[] = $noTranslation;

        return $this->save('article', $id, $fields);
    }

    public function ensureMenuType(string $menutype, string $title): bool
    {
        if (\in_array($menutype, $this->menuTypes, true)) {
            return false;
        }

        $this->menuTypes[] = $menutype;
        $this->saves[]     = 'menutype ' . $menutype;

        return true;
    }

    public function menuItemPlace(int $id): ?array
    {
        return $this->existingMenuItems[$id] ?? null;
    }

    public function findMenuItem(string $key): ?array
    {
        return $this->find('menu', $key);
    }

    public function saveMenuItem(?int $id, array $fields, bool $noTranslation): int
    {
        $this->noTranslation[] = $noTranslation;

        return $this->save('menu', $id, $fields);
    }

    public function findModule(string $key): ?array
    {
        return $this->find('module', $key);
    }

    public function saveModule(?int $id, array $fields, array $menuItemIds): int
    {
        sort($menuItemIds);

        return $this->save('module', $id, $fields + ['assigned' => implode(',', $menuItemIds)]);
    }

    public function copyFile(string $source, string $target): bool
    {
        $content = (string) file_get_contents($source);

        if (($this->files[$target] ?? null) === $content) {
            return false;
        }

        $this->files[$target] = $content;

        return true;
    }

    /**
     * @return array<string, int|string>|null
     */
    private function find(string $kind, string $key): ?array
    {
        foreach ($this->records[$kind] as $id => $record) {
            if ($record['note'] === $key) {
                return ['id' => $id] + $record;
            }
        }

        return null;
    }

    /**
     * @param array<string, int|string> $fields
     */
    private function save(string $kind, ?int $id, array $fields): int
    {
        $id ??= $this->nextId++;
        $this->records[$kind][$id] = $fields;
        $this->saves[]             = $kind . ' ' . $fields['note'];

        return $id;
    }
}
