<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\TutorialImport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\TutorialImport\Run\ImportFactory;
use Yepr\Plugin\Task\TutorialImport\Series\SeriesReader;

/**
 * What makes the package installable and its texts complete, checked without Joomla.
 */
final class PackageTest extends TestCase
{
    private const SRC    = __DIR__ . '/../../src';
    private const PLUGIN = self::SRC . '/plugins/task/tutorialimport';

    public function testTheManifestNamesFoldersThatExist(): void
    {
        $manifest = simplexml_load_file(self::SRC . '/tutorialimport.xml');
        self::assertNotFalse($manifest);

        foreach ($manifest->files->folder as $folder) {
            self::assertDirectoryExists(self::PLUGIN . '/' . $folder);
        }

        foreach ($manifest->media->folder as $folder) {
            self::assertDirectoryExists(self::SRC . '/' . $manifest->media['folder'] . '/' . $folder);
        }

        self::assertFileExists(self::SRC . '/' . $manifest->scriptfile);
    }

    public function testEveryLanguageKeyThatIsUsedIsDefined(): void
    {
        $strings = parse_ini_file(self::PLUGIN . '/language/en-GB/plg_task_tutorialimport.ini');
        self::assertIsArray($strings);

        $used = [];

        foreach ([self::PLUGIN . '/forms/import.xml', self::PLUGIN . '/src/Extension/TutorialImport.php'] as $file) {
            preg_match_all('/PLG_TASK_TUTORIALIMPORT_[A-Z_]+/', (string) file_get_contents($file), $matches);
            $used = array_merge($used, $matches[0]);
        }

        // The task type's title and description come from the prefix in TASKS_MAP.
        $used = array_merge(
            array_diff($used, ['PLG_TASK_TUTORIALIMPORT_IMPORT']),
            ['PLG_TASK_TUTORIALIMPORT_IMPORT_TITLE', 'PLG_TASK_TUTORIALIMPORT_IMPORT_DESC']
        );

        foreach (array_unique($used) as $key) {
            self::assertArrayHasKey($key, $strings, "{$key} is used but not defined.");
        }
    }

    public function testLanguageFilesUseNoOutdatedQuoting(): void
    {
        foreach (glob(self::PLUGIN . '/language/*/*.ini') ?: [] as $file) {
            self::assertStringNotContainsString('"_QQ_"', (string) file_get_contents($file), $file);
            self::assertNotFalse(parse_ini_file($file), $file);
        }
    }

    public function testEveryBundledSeriesCanBeRead(): void
    {
        foreach (ImportFactory::BUNDLED as $name => $folder) {
            $series = (new SeriesReader())->read(self::SRC . '/' . $folder);

            self::assertSame($name, $series->alias);
            self::assertGreaterThan(10, \count($series->items));
        }
    }

    public function testTheFormOffersEveryBundledSeries(): void
    {
        $form = (string) file_get_contents(self::PLUGIN . '/forms/import.xml');

        foreach (array_keys(ImportFactory::BUNDLED) as $name) {
            self::assertStringContainsString(\sprintf('<option value="%s">', $name), $form);
        }
    }
}
