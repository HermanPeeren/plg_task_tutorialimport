<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Run;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Time, for the time budget of a run.
 */
interface Clock
{
	/**
	 * Seconds, with a fraction, from any fixed point.
	 */
	public function now(): float;
}
