<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\TutorialImport\Tests\Unit\Run;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\TutorialImport\Page\PageConverter;
use Yepr\Plugin\Task\TutorialImport\Run\ImportFactory;
use Yepr\Plugin\Task\TutorialImport\Run\MissingConfiguration;
use Yepr\Plugin\Task\TutorialImport\Tests\Support\FakeClock;
use Yepr\Plugin\Task\TutorialImport\Tests\Support\MemoryContentWriter;

final class ImportFactoryTest extends TestCase
{
    private const SITE = __DIR__ . '/../../Fixtures';

    private function factory(): ImportFactory
    {
        return new ImportFactory(new MemoryContentWriter(), new PageConverter(), new FakeClock(), self::SITE);
    }

    public function testReadsTheTaskParameters(): void
    {
        $settings = $this->factory()->settings((object) [
            'series_folder'     => 'series',
            'parent_category'   => '8',
            'parent_menuitem'   => '101',
            'sidemenu_position' => 'sidebar-left',
            'search_position'   => '',
            'language'          => 'en-GB',
            'state'             => '0',
            'show_drafts'       => '0',
            'no_translation'    => '1',
            'time_budget'       => '1000',
        ]);

        self::assertStringEndsWith('Fixtures/series', $settings->folder);
        self::assertSame(8, $settings->parentCategory);
        self::assertSame(101, $settings->parentMenuItem);
        self::assertSame('', $settings->searchPosition);
        self::assertSame(0, $settings->state);
        self::assertFalse($settings->showDrafts);
        self::assertTrue($settings->noTranslation);
        self::assertSame(300, $settings->timeBudget);
    }

    public function testHasDefaultsForAnEmptyTask(): void
    {
        // src/ is laid out as the site, so the bundled series is where it is after an install.
        $factory = new ImportFactory(new MemoryContentWriter(), new PageConverter(), new FakeClock(), __DIR__ . '/../../../src');

        $settings = $factory->settings((object) []);

        self::assertStringEndsWith(ImportFactory::BUNDLED_SERIES, $settings->folder);
        self::assertSame('mainmenu', $settings->menutype);
        self::assertSame(20, $settings->timeBudget);
        self::assertTrue($settings->noTranslation);
    }

    public function testImportsTheChosenBundledSeries(): void
    {
        $factory = new ImportFactory(new MemoryContentWriter(), new PageConverter(), new FakeClock(), __DIR__ . '/../../../src');

        $settings = $factory->settings((object) ['series' => 'site-maintenance', 'series_folder' => 'ignored']);

        self::assertStringEndsWith(ImportFactory::BUNDLED['site-maintenance'], $settings->folder);
    }

    public function testImportsItsOwnSeriesFromAFolder(): void
    {
        $settings = $this->factory()->settings((object) ['series' => 'custom', 'series_folder' => 'series']);

        self::assertStringEndsWith('Fixtures/series', $settings->folder);
    }

    public function testNeedsAFolderForItsOwnSeries(): void
    {
        $this->expectException(MissingConfiguration::class);

        $this->factory()->settings((object) ['series' => 'custom', 'series_folder' => '']);
    }

    public function testRefusesASeriesItDoesNotHave(): void
    {
        $this->expectException(MissingConfiguration::class);

        $this->factory()->settings((object) ['series' => '../../etc']);
    }

    public function testRefusesAFolderOutsideTheSite(): void
    {
        $this->expectException(MissingConfiguration::class);
        $this->expectExceptionMessage('inside the site');

        $this->factory()->settings((object) ['series_folder' => __DIR__ . '/../../../src']);
    }

    public function testRefusesAFolderThatIsNotThere(): void
    {
        $this->expectException(MissingConfiguration::class);

        $this->factory()->settings((object) ['series_folder' => 'nothing-here']);
    }

    public function testRefusesAPositionWithOtherCharacters(): void
    {
        $this->expectException(MissingConfiguration::class);

        $this->factory()->settings((object) ['series_folder' => 'series', 'search_position' => 'top"><script>']);
    }
}
