<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\TutorialImport\Tests\Unit\Page;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\TutorialImport\Page\ConvertedPage;
use Yepr\Plugin\Task\TutorialImport\Page\PageConverter;

final class PageConverterTest extends TestCase
{
    private const PAGE = __DIR__ . '/../../Fixtures/series/pages/1.1-first-steps.html';

    private function convert(bool $showDrafts = true, ?callable $resolve = null): ConvertedPage
    {
        return (new PageConverter())->convert(
            (string) file_get_contents(self::PAGE),
            'images/tutorials/test-series/',
            $resolve ?? static fn (string $prefix, string $number): ?string => null,
            'https://playground.example/?blueprint-url=tours/',
            $showDrafts
        );
    }

    public function testTakesTheTitleFromTheHeadingAndLeavesItOutOfTheText(): void
    {
        $page = $this->convert();

        self::assertSame('1.1 First Steps', $page->title);
        self::assertSame('Make the first page.', $page->description);
        self::assertStringNotContainsString('<h1', $page->html);
        self::assertStringContainsString('Café owners', $page->html);
    }

    public function testResolvesLinksAndUnlinksWhatCannotBeResolved(): void
    {
        $resolved = $this->convert(true, static fn (string $prefix, string $number): string => "index.php?{$prefix}={$number}");
        $unknown  = $this->convert();

        self::assertStringContainsString('href="index.php?ts=1.1a"', $resolved->html);
        self::assertStringContainsString('Read the Windows tab.', strip_tags($unknown->html));
        self::assertStringNotContainsString('ts:1.1a', $unknown->html);
    }

    public function testMovesImagesUnderTheSiteImagesFolder(): void
    {
        $page = $this->convert();

        self::assertSame(['images/1.1/form.png' => 'images/tutorials/test-series/1.1/form.png'], $page->images);
        self::assertStringContainsString('src="images/tutorials/test-series/1.1/form.png"', $page->html);
    }

    public function testFillsInThePlayLinkOfTheTour(): void
    {
        $page = $this->convert();

        self::assertStringContainsString('href="https://playground.example/?blueprint-url=tours/first-steps.json"', $page->html);
        self::assertStringContainsString('12 steps', $page->html);
        self::assertStringNotContainsString('Outline that is replaced', $page->html);
        self::assertStringContainsString('Play the Guided Tour of this tutorial', $page->html);
    }

    public function testKeepsWhatIsMissingOnlyForDrafts(): void
    {
        self::assertStringContainsString('Still missing', $this->convert(true)->html);
        self::assertStringContainsString('screenshot-todo', $this->convert(true)->html);
        self::assertStringNotContainsString('Still missing', $this->convert(false)->html);
        self::assertStringNotContainsString('screenshot-todo', $this->convert(false)->html);
    }

    public function testRemovesScriptsAndEventHandlers(): void
    {
        $html = $this->convert()->html;

        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('onclick', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringContainsString('Hello', $html);
    }

    public function testKeepsAnInlineSvgDiagram(): void
    {
        $html = $this->convert()->html;

        self::assertStringContainsString('<svg viewBox="0 0 10 10"', $html);
        self::assertStringContainsString('<title>Diagram</title>', $html);
    }
}
