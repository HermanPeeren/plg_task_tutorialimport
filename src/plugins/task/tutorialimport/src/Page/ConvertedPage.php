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
 * A page made ready to be an article.
 */
final class ConvertedPage
{
	/**
	 * @param   array<string, string>  $images  Per source path (relative to the series folder), the target path
	 *                                          relative to the site root.
	 */
	public function __construct(
		public readonly string $title,
		public readonly string $html,
		public readonly string $description,
		public readonly array $images
	) {
	}
}
