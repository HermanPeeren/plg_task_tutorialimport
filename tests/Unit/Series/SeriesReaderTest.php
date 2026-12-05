<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\TutorialImport\Tests\Unit\Series;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\TutorialImport\Series\InvalidSeries;
use Yepr\Plugin\Task\TutorialImport\Series\SeriesReader;

final class SeriesReaderTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/../../Fixtures/series';

    private string $temp = '';

    protected function tearDown(): void
    {
        if ($this->temp !== '' && is_dir($this->temp)) {
            foreach (glob($this->temp . '/*') ?: [] as $file) {
                unlink($file);
            }

            rmdir($this->temp);
        }
    }

    public function testReadsTheSeriesWithParentsBeforeChildren(): void
    {
        $series = (new SeriesReader())->read(self::FIXTURE);

        self::assertSame('Test Series', $series->title);
        self::assertSame('en-GB', $series->language);
        self::assertSame(['0', '1', '1.1', '1.1a'], array_map(static fn ($item) => $item->number, $series->items));
        self::assertSame('0', $series->root()->number);
        self::assertSame('https://guide.example/tutorials/category', $series->links['cm']['2.2']);
    }

    public function testKnowsChaptersAndTheChapterOfAnItem(): void
    {
        $series = (new SeriesReader())->read(self::FIXTURE);
        $tab    = $series->item('1.1a');

        self::assertNotNull($tab);
        self::assertSame(['1'], array_map(static fn ($item) => $item->number, $series->chapters()));
        self::assertSame('1', $series->chapterOf($tab)->number);
        self::assertSame('0', $series->chapterOf($series->root())->number);
        self::assertSame('1.1a Windows', $tab->displayTitle());
        self::assertSame('tutorialimport:test-series:1.1a:menu', $series->key($tab, 'menu'));
    }

    public function testReportsEveryProblemAtOnce(): void
    {
        $this->temp = sys_get_temp_dir() . '/tutorialimport-' . bin2hex(random_bytes(4));
        mkdir($this->temp);
        file_put_contents($this->temp . '/series.json', json_encode([
            'title' => 'Broken',
            'alias' => 'Not An Alias',
            'items' => [
                ['number' => '0', 'title' => 'Root', 'alias' => 'root', 'file' => 'missing.html'],
                ['number' => '1', 'title' => 'One', 'alias' => 'one', 'parent' => '7', 'file' => '../outside.html'],
            ],
        ]));

        try {
            (new SeriesReader())->read($this->temp);
            self::fail('A broken series was read.');
        } catch (InvalidSeries $e) {
            self::assertStringContainsString('alias must be', $e->getMessage());
            self::assertStringContainsString('there is no page missing.html', $e->getMessage());
            self::assertStringContainsString('not a path inside the series folder', $e->getMessage());
            self::assertStringContainsString('its parent 7 is not in the series', $e->getMessage());
        }
    }

    public function testRefusesAFolderWithoutSeriesJson(): void
    {
        $this->expectException(InvalidSeries::class);

        (new SeriesReader())->read(__DIR__);
    }
}
