<?php

/**
 * The Joomla constants the plugin reads.
 *
 * Joomla defines these when an application boots, so they exist at runtime but
 * in no file an analyser reads. Only the ones this plugin uses are here.
 */

declare(strict_types=1);

// The Joomla version, which the install script checks.
\define('JVERSION', '6.2.2');

// The site root, where the service provider points the writer and the factory.
\define('JPATH_ROOT', __DIR__ . '/../joomla');

// The administrator folder, where the writer finds the components' forms.
\define('JPATH_ADMINISTRATOR', __DIR__ . '/../joomla/administrator');

// Joomla's configuration.php, which tools/add-import-task.php loads from a site, declares this.
if (!class_exists('JConfig', false)) {
    // phpcs:ignore PSR1.Classes.ClassDeclaration.MissingNamespace
    class JConfig
    {
    }
}
