<?php

/**
 * @package     TutorialImport
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Yepr\Plugin\Task\TutorialImport\Extension\TutorialImport;
use Yepr\Plugin\Task\TutorialImport\Import\ContentWriter;
use Yepr\Plugin\Task\TutorialImport\Import\JoomlaContentWriter;
use Yepr\Plugin\Task\TutorialImport\Page\PageConverter;
use Yepr\Plugin\Task\TutorialImport\Run\Clock;
use Yepr\Plugin\Task\TutorialImport\Run\ImportFactory;
use Yepr\Plugin\Task\TutorialImport\Run\SystemClock;
use Yepr\Plugin\Task\TutorialImport\Series\SeriesReader;

/**
 * The composition root: the only place the plugin's services are put together.
 *
 * Joomla hands each extension a child container, so what is registered here stays the
 * plugin's own. Every service is shared and built on first use, and the plugin itself
 * is a lazy proxy: a page that runs no task builds none of it.
 */
return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->share(
			ContentWriter::class,
			static fn (Container $container): ContentWriter => new JoomlaContentWriter($container->get(DatabaseInterface::class), JPATH_ROOT)
		);

		$container->share(PageConverter::class, static fn (): PageConverter => new PageConverter());
		$container->share(SeriesReader::class, static fn (): SeriesReader => new SeriesReader());
		$container->share(Clock::class, static fn (): Clock => new SystemClock());

		$container->share(
			ImportFactory::class,
			static fn (Container $container): ImportFactory => new ImportFactory(
				$container->get(ContentWriter::class),
				$container->get(PageConverter::class),
				$container->get(Clock::class),
				JPATH_ROOT
			)
		);

		$container->set(
			PluginInterface::class,
			$container->lazy(TutorialImport::class, function (Container $container) {
				$plugin = new TutorialImport(
					(array) PluginHelper::getPlugin('task', 'tutorialimport'),
					$container->get(ImportFactory::class),
					$container->get(SeriesReader::class)
				);
				$plugin->setApplication(Factory::getApplication());

				return $plugin;
			})
		);
	}
};
