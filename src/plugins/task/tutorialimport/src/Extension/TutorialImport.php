<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\TutorialImport\Extension;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status as TaskStatus;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;
use Yepr\Plugin\Task\TutorialImport\Run\ImportFactory;
use Yepr\Plugin\Task\TutorialImport\Run\MissingConfiguration;
use Yepr\Plugin\Task\TutorialImport\Series\InvalidSeries;
use Yepr\Plugin\Task\TutorialImport\Series\SeriesReader;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Offers one task type to the Task Scheduler: "Tutorials: import a series".
 *
 * The work is in Importer; this class hands it the task's parameters and turns the outcome
 * into an exit code: OK when the whole series is imported, WILL_RESUME when the time budget
 * ran out with work left, so the scheduler runs the task again on its next tick and it goes
 * on where it stopped.
 */
final class TutorialImport extends CMSPlugin implements SubscriberInterface
{
	use TaskPluginTrait;

	/**
	 * @var array<string, array<string, string>>
	 */
	protected const TASKS_MAP = [
		'tutorialimport.import' => [
			'langConstPrefix' => 'PLG_TASK_TUTORIALIMPORT_IMPORT',
			'form'            => 'import',
			'method'          => 'import',
		],
	];

	/**
	 * @var boolean
	 */
	protected $autoloadLanguage = true;

	/**
	 * @param   array<string, mixed>  $config  The plugin's row, from PluginHelper::getPlugin().
	 */
	public function __construct(array $config, private readonly ImportFactory $imports, private readonly SeriesReader $reader)
	{
		parent::__construct($config);
	}

	/**
	 * @return  array<string, string>
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onTaskOptionsList'    => 'advertiseRoutines',
			'onExecuteTask'        => 'standardRoutineHandler',
			'onContentPrepareForm' => 'enhanceTaskItemForm',
		];
	}

	/**
	 * The import routine.
	 *
	 * @return  integer  A TaskStatus exit code.
	 */
	protected function import(ExecuteTaskEvent $event): int
	{
		$params = $event->getArgument('params');
		$log    = function (string $message, string $priority): void {
			$this->logTask($message, $priority);
		};

		try {
			$settings = $this->imports->settings(\is_object($params) ? $params : (object) []);
			$series   = $this->reader->read($settings->folder);
		} catch (MissingConfiguration | InvalidSeries $e) {
			$this->logTask(\sprintf(Text::_('PLG_TASK_TUTORIALIMPORT_LOG_NOT_CONFIGURED'), $e->getMessage()), 'error');

			return TaskStatus::KNOCKOUT;
		}

		try {
			$outcome = $this->imports->importer($log)->run($series, $settings);
		} catch (\RuntimeException $e) {
			$this->logTask(\sprintf(Text::_('PLG_TASK_TUTORIALIMPORT_LOG_FAILED'), $e->getMessage()), 'error');

			return TaskStatus::KNOCKOUT;
		}

		if (!$outcome->finished) {
			$this->logTask(\sprintf(Text::_('PLG_TASK_TUTORIALIMPORT_LOG_RESUME'), $outcome->written, $outcome->checked), 'info');

			return TaskStatus::WILL_RESUME;
		}

		$this->logTask(\sprintf(Text::_('PLG_TASK_TUTORIALIMPORT_LOG_DONE'), $series->title, $outcome->written, $outcome->checked), 'info');

		return TaskStatus::OK;
	}
}
