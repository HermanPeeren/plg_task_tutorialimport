<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\TutorialImport\Tests\Unit\Import;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\TutorialImport\Import\Importer;
use Yepr\Plugin\Task\TutorialImport\Import\ImportSettings;
use Yepr\Plugin\Task\TutorialImport\Page\PageConverter;
use Yepr\Plugin\Task\TutorialImport\Series\Series;
use Yepr\Plugin\Task\TutorialImport\Series\SeriesReader;
use Yepr\Plugin\Task\TutorialImport\Tests\Support\FakeClock;
use Yepr\Plugin\Task\TutorialImport\Tests\Support\MemoryContentWriter;

final class ImporterTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/../../Fixtures/series';

    private MemoryContentWriter $writer;

    /** @var list<string> */
    public array $log = [];

    protected function setUp(): void
    {
        $this->writer = new MemoryContentWriter();
        $this->log    = [];
    }

    private function importer(float $clockStep = 0.0): Importer
    {
        return new Importer(
            $this->writer,
            new PageConverter(),
            new FakeClock($clockStep),
            function (string $message, string $priority): void {
                $this->log[] = $priority . ': ' . $message;
            }
        );
    }

    private function series(): Series
    {
        return (new SeriesReader())->read(self::FIXTURE);
    }

    /**
     * @return array<string, int|string>
     */
    private function record(string $kind, string $key): array
    {
        foreach ($this->writer->records[$kind] as $id => $record) {
            if ($record['note'] === $key) {
                return ['id' => $id] + $record;
            }
        }

        self::fail("No {$kind} {$key}.");
    }

    public function testImportsCategoriesArticlesMenuItemsAndModules(): void
    {
        $outcome = $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE));

        self::assertTrue($outcome->finished);
        self::assertCount(1, $this->writer->records['category']);
        self::assertCount(4, $this->writer->records['article']);
        self::assertCount(4, $this->writer->records['menu']);
        self::assertCount(2, $this->writer->records['module']);
        self::assertSame(['mainmenu'], $this->writer->menuTypes);

        $root    = $this->record('category', 'tutorialimport:test-series:0:category');
        $chapter = $this->record('article', 'tutorialimport:test-series:1');
        $tab     = $this->record('article', 'tutorialimport:test-series:1.1a');

        self::assertSame(1, $root['parent_id']);
        self::assertSame('Test Series', $root['title']);
        self::assertSame($root['id'], $chapter['catid']);
        self::assertSame($root['id'], $tab['catid']);
        self::assertSame('1.1a Windows', $tab['title']);
        self::assertSame('en-GB', $tab['language']);
        self::assertSame(['images/tutorials/test-series/1.1/form.png'], array_keys($this->writer->files));
    }

    public function testBuildsTheMenuInTheHierarchyOfTheSeries(): void
    {
        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE));

        $root    = $this->record('menu', 'tutorialimport:test-series:0:menu');
        $chapter = $this->record('menu', 'tutorialimport:test-series:1:menu');
        $page    = $this->record('menu', 'tutorialimport:test-series:1.1:menu');
        $tab     = $this->record('menu', 'tutorialimport:test-series:1.1a:menu');
        $article = $this->record('article', 'tutorialimport:test-series:1.1');

        self::assertSame(1, $root['parent_id']);
        self::assertSame('Test Series', $root['title']);
        self::assertSame($root['id'], $chapter['parent_id']);
        self::assertSame($chapter['id'], $page['parent_id']);
        self::assertSame($page['id'], $tab['parent_id']);
        self::assertSame('index.php?option=com_content&view=article&id=' . $article['id'], $page['link']);
    }

    public function testPutsTheSideMenuAndSearchOnEveryPageOfTheSeries(): void
    {
        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE, sideMenuPosition: 'sidebar-left', searchPosition: 'top-a'));

        $menuIds = array_keys($this->writer->records['menu']);
        sort($menuIds);
        $side   = $this->record('module', 'tutorialimport:test-series:0:sidemenu');
        $search = $this->record('module', 'tutorialimport:test-series:0:search');
        $root   = $this->record('menu', 'tutorialimport:test-series:0:menu');
        $params = json_decode((string) $side['params'], true);

        self::assertSame('mod_menu', $side['module']);
        self::assertSame('sidebar-left', $side['position']);
        self::assertSame(implode(',', $menuIds), $side['assigned']);
        self::assertSame((string) $root['id'], $params['base']);
        self::assertSame('2', $params['startLevel']);
        self::assertSame('mod_finder', $search['module']);
        self::assertSame('top-a', $search['position']);
        self::assertSame(implode(',', $menuIds), $search['assigned']);
    }

    public function testPutsTheSeriesUnderAnExistingMenuItem(): void
    {
        $this->writer->existingMenuItems[42] = ['menutype' => 'guide', 'level' => 1];

        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE, parentMenuItem: 42));

        $root   = $this->record('menu', 'tutorialimport:test-series:0:menu');
        $side   = $this->record('module', 'tutorialimport:test-series:0:sidemenu');
        $params = json_decode((string) $side['params'], true);

        self::assertSame([], $this->writer->menuTypes);
        self::assertSame(42, $root['parent_id']);
        self::assertSame('guide', $root['menutype']);
        self::assertSame('guide', $params['menutype']);
        self::assertSame('3', $params['startLevel']);
    }

    public function testLinksPagesToTheMenuItemsOfThePagesTheyLinkTo(): void
    {
        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE));

        $intro       = $this->record('article', 'tutorialimport:test-series:0');
        $chapter     = $this->record('article', 'tutorialimport:test-series:1');
        $chapterMenu = $this->record('menu', 'tutorialimport:test-series:1:menu');

        self::assertStringContainsString(\sprintf('href="index.php?Itemid=%d"', $chapterMenu['id']), (string) $intro['introtext']);
        self::assertStringContainsString('href="https://guide.example/tutorials/category"', (string) $chapter['introtext']);
        self::assertStringNotContainsString('cm:9.9', (string) $chapter['introtext']);
    }

    public function testLinksToARelatedSeriesOnTheSameSiteOrElseToItsUrl(): void
    {
        $other = $this->writer->saveMenuItem(null, ['title' => 'OS 2', 'note' => 'tutorialimport:other-series:2:menu'], true);

        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE));

        $chapter = (string) $this->record('article', 'tutorialimport:test-series:1')['introtext'];

        self::assertStringContainsString(\sprintf('href="index.php?Itemid=%d"', $other), $chapter);
        self::assertStringContainsString('href="https://other.example/3"', $chapter);
    }

    public function testASecondRunChangesNothing(): void
    {
        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE));
        $saves = \count($this->writer->saves);

        $outcome = $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE));

        self::assertTrue($outcome->finished);
        self::assertSame(0, $outcome->written);
        self::assertCount($saves, $this->writer->saves);
    }

    public function testStopsAtTheTimeBudgetAndGoesOnWhereItStopped(): void
    {
        $settings = new ImportSettings(self::FIXTURE, timeBudget: 5);
        $runs     = 0;

        do {
            // Every read of the clock is a second later: a run does about five steps.
            $outcome = $this->importer(1.0)->run($this->series(), $settings);
            $runs++;
        } while (!$outcome->finished && $runs < 50);

        self::assertTrue($outcome->finished);
        self::assertGreaterThan(2, $runs);
        self::assertCount(4, $this->writer->records['article']);
        self::assertCount(4, $this->writer->records['menu']);
        self::assertCount(2, $this->writer->records['module']);
        // No menu item or module was saved twice: a stopped run did not lose or repeat work.
        $menuAndModules = array_values(array_filter(
            $this->writer->saves,
            static fn (string $save): bool => str_starts_with($save, 'menu ') || str_starts_with($save, 'module '),
        ));
        self::assertCount(6, $menuAndModules);
        self::assertSame($menuAndModules, array_values(array_unique($menuAndModules)));
    }

    public function testMarksEverythingAsNotToBeTranslated(): void
    {
        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE));
        self::assertNotContains(false, $this->writer->noTranslation);

        $this->writer = new MemoryContentWriter();
        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE, noTranslation: false));
        self::assertNotContains(true, $this->writer->noTranslation);
    }

    public function testUpdatesWhatChanged(): void
    {
        $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE));

        $outcome = $this->importer()->run($this->series(), new ImportSettings(self::FIXTURE, showDrafts: false, state: 0));

        self::assertSame(0, $this->record('article', 'tutorialimport:test-series:1.1')['state']);
        self::assertStringNotContainsString('Still missing', (string) $this->record('article', 'tutorialimport:test-series:1.1')['introtext']);
        self::assertGreaterThan(0, $outcome->written);
        self::assertCount(4, $this->writer->records['article']);
    }
}
