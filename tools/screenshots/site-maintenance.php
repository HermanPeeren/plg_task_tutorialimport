<?php

/**
 * The Site Maintenance screenshots, for tools/place-screenshots.php.
 */

declare(strict_types=1);

/*
 * number => list of [file name, text in the todo caption, caption, alt text, text in the "Still missing" line].
 * The "Still missing" text is matched inside one <li>; null leaves the list as it is.
 */
return [
    '1.1' => [
        [
            'home-dashboard',
            'the Home Dashboard with the card Notifications',
            'The Home Dashboard, with the card Notifications on the right.',
            'The Home Dashboard of the Administrator with the card Notifications',
            null,
        ],
    ],
    '3.2' => [
        [
            'joomla-update-options',
            'Joomla Update: Options, tab Automated Updates',
            'Joomla Update: Options, tab Automated Updates.',
            'The options of Joomla Update, tab Automated Updates',
            null,
        ],
    ],
    '4.1' => [
        [
            'global-configuration-server',
            'Global Configuration, tab Server, with Error Reporting set to None',
            'Global Configuration, tab Server: Error Reporting set to None.',
            'Global Configuration, tab Server, with Error Reporting',
            'Screenshot of Global Configuration, tab Server, with Error Reporting.',
        ],
    ],
    '4.2' => [
        [
            'http-headers-plugin',
            'the plugin System - HTTP Headers, tab Plugin',
            'The plugin System - HTTP Headers, tab Plugin, with X-Frame-Options, Referrer-Policy and Cross-Origin-Opener-Policy.',
            'The plugin System - HTTP Headers, tab Plugin',
            'Screenshot of the tab Plugin of System - HTTP Headers.',
        ],
    ],
    '6.1' => [
        [
            'system-information',
            'System Information, tab System Information',
            'System Information, tab System Information, with the Joomla! Version, the PHP Version and the Database Version.',
            'System Information, tab System Information',
            null,
        ],
    ],
    '7.1' => [
        [
            'cache-settings',
            'Global Configuration, tab System, part Cache',
            'Global Configuration, tab System, part Cache: System Cache set to ON - Conservative caching.',
            'The part Cache of the Global Configuration',
            null,
        ],
    ],
    '8.2' => [
        [
            'smart-search-plugins',
            'Plugins, filtered on smart search',
            'Plugins, filtered on smart search: Content - Smart Search and the Smart Search plugins are enabled.',
            'The list of plugins filtered on smart search',
            null,
        ],
    ],
    '9.2' => [
        [
            'lazy-scheduler',
            'Scheduled Tasks: Options, tab Lazy',
            'Scheduled Tasks: Options, tab Lazy Scheduler.',
            'The options of Scheduled Tasks, tab Lazy Scheduler',
            null,
        ],
    ],
];
