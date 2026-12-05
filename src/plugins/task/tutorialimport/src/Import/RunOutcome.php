<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Import;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * How a run ended: all steps done, or stopped at the time budget with steps left.
 */
final class RunOutcome
{
	public function __construct(
		public readonly bool $finished,
		public readonly int $written,
		public readonly int $checked
	) {
	}
}
