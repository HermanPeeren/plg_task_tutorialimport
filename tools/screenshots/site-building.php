<?php

/**
 * The Site Building screenshots, for tools/place-screenshots.php.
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
            'the Home Dashboard of the Administrator',
            'The Home Dashboard of the Administrator, with the menu on the left.',
            'The Joomla Administrator Home Dashboard',
            'the Home Dashboard of the Administrator',
        ],
    ],
    '3.2' => [
        [
            'home-dashboard',
            'the Home Dashboard of the club site',
            'The Home Dashboard of the club site: the header at the top, the menu on the left, the cards in the middle.',
            'The Home Dashboard of the Greenway Cycling Club site',
            'the Home Dashboard with its parts named',
        ],
        [
            'system-dashboard',
            'the System Dashboard',
            'The System Dashboard, with the card Information.',
            'The System Dashboard of the Administrator',
            'the System Dashboard',
        ],
    ],
    '4.1' => [
        [
            'global-configuration-site',
            'the Global Configuration, tab Site',
            'The Global Configuration, tab Site, with Site Name and Site Offline.',
            'Global Configuration, tab Site',
            'the Global Configuration, tab Site',
        ],
    ],
    '4.2' => [
        [
            'seo-settings',
            'the SEO settings in the Global Configuration',
            'The SEO settings in the Global Configuration.',
            'The SEO part of the Global Configuration',
            'the SEO settings in the Global Configuration',
        ],
    ],
    '6.1' => [
        [
            'module-positions',
            'the preview of module positions',
            'The home page with the preview of module positions (tp=1): every position of Cassiopeia as a box.',
            'The module positions of Cassiopeia shown on the home page',
            'the preview of module positions',
        ],
    ],
    '8.1' => [
        [
            'install-upload-package',
            'Extensions: Install',
            'Extensions: Install, tab Upload Package File, with the drop area.',
            'Extensions: Install with the drop area',
            'Extensions: Install with the drop area',
        ],
    ],
    '8.3' => [
        ['update-sites', 'the list of Update Sites', 'The list of Update Sites.', 'Extensions: Update Sites', 'the Update Sites list'],
    ],
    '15.1' => [
        [
            'site-metadata',
            'part Metadata',
            'Global Configuration, tab Site, part Metadata (still empty on a new site).',
            'The Metadata part of the Global Configuration',
            'the Metadata part of the Global Configuration',
        ],
    ],
    '15.2' => [
        [
            'schemaorg-plugin',
            'System - Schema.org',
            'The settings of the plugin System - Schema.org, with Base Type.',
            'The settings of the plugin System - Schema.org',
            null,
        ],
    ],
    '16.1' => [
        [
            'privacy-consent-plugin',
            'System - Privacy Consent',
            'The settings of the plugin System - Privacy Consent.',
            'The settings of the plugin System - Privacy Consent',
            null,
        ],
        [
            'privacy-dashboard',
            'Privacy: Dashboard',
            'The Privacy Dashboard of a new site: the status check shows what is still to do.',
            'The Privacy Dashboard with the status check',
            null,
        ],
    ],
    '17.1' => [
        [
            'system-information',
            'System Information of the local site',
            'System Information of the local site, with the versions of PHP and the database.',
            'System Information in the Administrator',
            'Screenshot of System Information',
        ],
    ],
];
