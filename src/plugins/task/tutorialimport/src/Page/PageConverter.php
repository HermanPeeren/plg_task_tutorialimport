<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Page;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Turns one plain HTML page of a series into the text of a Joomla article.
 *
 * - The content is what is inside <main> (or <body>); its <h1> becomes the article's title.
 * - Links like href="sb:5.2" or href="cm:2.2" become real links through a resolver; a link
 *   that cannot be resolved yet keeps its text without the link.
 * - Images with a relative src are moved under the site's images folder; the page reports
 *   which files have to be copied.
 * - The guided tour block gets its play link from the page's tutorial-tour meta tag.
 * - The "Still missing" block and screenshot placeholders stay only when drafts are shown.
 * - Scripts, event handler attributes and javascript: URLs are removed: the text is saved
 *   without Joomla's text filters, so this is where it is made safe.
 */
final class PageConverter
{
	/**
	 * @param   string                                   $html          The page.
	 * @param   string                                   $imageBase     Where images go, relative to the site root, e.g.
	 *                                                                  "images/tutorials/site-building/".
	 * @param   callable(string, string): (string|null)  $resolveLink   Prefix and number to a URL, or null.
	 * @param   string                                   $tourBaseUrl   Prepended to the tutorial-tour file name.
	 * @param   bool                                     $showDrafts    Keep the Still missing block and placeholders.
	 */
	public function convert(
		string $html,
		string $imageBase,
		callable $resolveLink,
		string $tourBaseUrl,
		bool $showDrafts
	): ConvertedPage {
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_HTML_NODEFDTD);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		$xpath = new \DOMXPath($document);
		$meta  = $this->meta($xpath);
		$main  = $this->first($xpath, '//main') ?? $this->first($xpath, '//body');

		if (!$main instanceof \DOMElement) {
			return new ConvertedPage('', '', $meta['description'] ?? '', []);
		}

		$title = '';
		$h1    = $this->first($xpath, './/h1', $main);

		if ($h1 instanceof \DOMElement) {
			$title = trim(preg_replace('/\s+/u', ' ', $h1->textContent) ?? '');
			$h1->parentNode?->removeChild($h1);
		}

		$this->makeSafe($xpath, $main);

		if (!$showDrafts) {
			$this->remove($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " tutorial-todo ")]', $main);
			$this->remove($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " screenshot-todo ")]', $main);
		}

		$this->resolveLinks($xpath, $main, $resolveLink);
		$images = $this->moveImages($xpath, $main, $imageBase);
		$this->fillTour($document, $xpath, $main, $meta, $tourBaseUrl);

		$body = '';

		foreach ($main->childNodes as $child) {
			$body .= $document->saveHTML($child);
		}

		return new ConvertedPage($title, trim($this->svgAttributeCase($body)) . "\n", $meta['description'] ?? '', $images);
	}

	/**
	 * libxml's HTML parser lowercases attribute names, also those of inline SVG. Browsers put
	 * the case back when they read the page, but editors and other tools may not.
	 */
	private function svgAttributeCase(string $html): string
	{
		if (!str_contains($html, '<svg')) {
			return $html;
		}

		$names = ['viewBox', 'preserveAspectRatio', 'markerWidth', 'markerHeight', 'markerUnits', 'refX', 'refY',
			'textLength', 'lengthAdjust', 'gradientUnits', 'gradientTransform', 'patternUnits', 'stdDeviation'];

		foreach ($names as $name) {
			$html = preg_replace('/(<[a-z][a-z0-9]*\b[^>]*\s)' . strtolower($name) . '=/', '$1' . $name . '=', $html) ?? $html;
		}

		return $html;
	}

	/**
	 * @return  array<string, string>
	 */
	private function meta(\DOMXPath $xpath): array
	{
		$meta = [];

		foreach ($xpath->query('//head/meta[@name]') ?: [] as $node) {
			if ($node instanceof \DOMElement) {
				$meta[strtolower($node->getAttribute('name'))] = trim($node->getAttribute('content'));
			}
		}

		return $meta;
	}

	private function makeSafe(\DOMXPath $xpath, \DOMElement $main): void
	{
		$this->remove($xpath, './/script | .//iframe | .//object | .//embed | .//form | .//style | .//link | .//meta | .//base', $main);

		foreach ($xpath->query('.//@*', $main) ?: [] as $attribute) {
			if (!$attribute instanceof \DOMAttr || !$attribute->ownerElement instanceof \DOMElement) {
				continue;
			}

			$name  = strtolower($attribute->name);
			$value = strtolower(preg_replace('/[\s\x00-\x1f]+/', '', $attribute->value) ?? '');

			if (
				str_starts_with($name, 'on')
				|| (\in_array($name, ['href', 'src', 'xlink:href', 'action', 'formaction'], true)
					&& (str_starts_with($value, 'javascript:') || str_starts_with($value, 'vbscript:') || str_starts_with($value, 'data:text')))
			) {
				$attribute->ownerElement->removeAttributeNode($attribute);
			}
		}
	}

	/**
	 * @param   callable(string, string): (string|null)  $resolveLink
	 */
	private function resolveLinks(\DOMXPath $xpath, \DOMElement $main, callable $resolveLink): void
	{
		foreach (iterator_to_array($xpath->query('.//a[@href]', $main) ?: []) as $link) {
			if (!$link instanceof \DOMElement || !preg_match('/^([a-z]+):(\d+(?:\.\d+[a-z]?)*)$/', $link->getAttribute('href'), $match)) {
				continue;
			}

			$url = $resolveLink($match[1], $match[2]);

			if ($url !== null) {
				$link->setAttribute('href', $url);

				continue;
			}

			// Not resolvable (yet): keep the words, drop the link.
			while ($link->firstChild !== null) {
				$link->parentNode?->insertBefore($link->firstChild, $link);
			}

			$link->parentNode?->removeChild($link);
		}
	}

	/**
	 * @return  array<string, string>  Per source path (relative to the series folder), the target path.
	 */
	private function moveImages(\DOMXPath $xpath, \DOMElement $main, string $imageBase): array
	{
		$images = [];

		foreach ($xpath->query('.//img[@src]', $main) ?: [] as $image) {
			if (!$image instanceof \DOMElement) {
				continue;
			}

			$source = $image->getAttribute('src');

			if (!preg_match('#^images/([A-Za-z0-9._-]+/)*[A-Za-z0-9._-]+\.(png|jpe?g|gif|webp|svg)$#', $source) || str_contains($source, '..')) {
				continue;
			}

			$target          = rtrim($imageBase, '/') . '/' . substr($source, \strlen('images/'));
			$images[$source] = $target;
			$image->setAttribute('src', $target);
		}

		return $images;
	}

	/**
	 * @param   array<string, string>  $meta
	 */
	private function fillTour(\DOMDocument $document, \DOMXPath $xpath, \DOMElement $main, array $meta, string $tourBaseUrl): void
	{
		$block = $this->first($xpath, './/div[contains(concat(" ", normalize-space(@class), " "), " playground-tour ")]', $main);
		$file  = $meta['tutorial-tour'] ?? '';

		if (!$block instanceof \DOMElement || $file === '' || $tourBaseUrl === '' || !preg_match('/^[a-z0-9-]+\.json$/', $file)) {
			return;
		}

		$url   = $tourBaseUrl . $file;
		$steps = (int) ($meta['tutorial-tour-steps'] ?? 0);

		// Keep the heading; the rest of the block was the text for the case without a tour.
		foreach (iterator_to_array($block->childNodes) as $child) {
			if (!($child instanceof \DOMElement && $child->tagName === 'h2')) {
				$block->removeChild($child);
			}
		}

		$paragraph = $document->createElement('p');
		$link      = $document->createElement('a');
		$link->setAttribute('class', 'btn btn-primary');
		$link->setAttribute('href', $url);
		$link->setAttribute('target', '_blank');
		$link->setAttribute('rel', 'noopener');
		$link->appendChild($document->createTextNode($steps > 0 ? \sprintf('Play the guided tour · %d steps', $steps) : 'Play the guided tour'));
		$paragraph->appendChild($link);
		$block->appendChild($paragraph);

		$note = $document->createElement('p');
		$note->appendChild($document->createTextNode(
			'Do this tutorial step by step in a Joomla Playground: a Joomla site that runs in your browser. '
			. 'Starting it takes a few seconds, at most half a minute.'
		));
		$block->appendChild($note);
	}

	private function remove(\DOMXPath $xpath, string $expression, \DOMElement $context): void
	{
		foreach (iterator_to_array($xpath->query($expression, $context) ?: []) as $node) {
			if ($node instanceof \DOMElement || $node instanceof \DOMText || $node instanceof \DOMComment) {
				$node->parentNode?->removeChild($node);
			}
		}
	}

	private function first(\DOMXPath $xpath, string $expression, ?\DOMNode $context = null): ?\DOMElement
	{
		$nodes = $xpath->query($expression, $context);
		$node  = $nodes === false ? null : $nodes->item(0);

		return $node instanceof \DOMElement ? $node : null;
	}
}
