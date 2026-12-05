<?php

/**
 * Create (or update) a "Tutorials: import a series" task on a local MySQL site.
 *
 *   php tools/add-import-task.php                                  # Site Building, into ./joomla
 *   php tools/add-import-task.php '{"series":"site-maintenance"}' "Import Site Maintenance tutorials"
 *   php tools/add-import-task.php '{"series_folder":"tmp/test-series"}' "Import test series"
 *
 * The first argument holds the task's parameters as JSON (merged over the defaults), the
 * second its title. A task with the same title is updated instead of added. The task is
 * written straight into #__scheduler_tasks, as the Task Scheduler's own form would save it,
 * so this needs no login. It is meant for development sites; on a real site the form in
 * System > Scheduled Tasks does the same.
 */

declare(strict_types=1);

$root   = \dirname(__DIR__);
$site   = $root . '/joomla';
$title  = $argv[2] ?? 'Import Site Building tutorials';
$params = [
    'series'            => 'site-building',
    'series_folder'     => '',
    'parent_category'   => 0,
    'parent_menuitem'   => 0,
    'menutype'          => 'mainmenu',
    'sidemenu_position' => 'sidebar-left',
    'search_position'   => 'sidebar-right',
    'language'          => '',
    'state'             => 1,
    'show_drafts'       => 1,
    'no_translation'    => 1,
    'time_budget'       => 20,
];

if (isset($argv[1])) {
    try {
        $given = json_decode($argv[1], true, 8, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        fwrite(STDERR, "The parameters are not valid JSON: {$e->getMessage()}\n");
        exit(1);
    }

    if (\is_array($given)) {
        // A folder without a chosen series means a series of your own.
        if (($given['series_folder'] ?? '') !== '' && !isset($given['series'])) {
            $given['series'] = 'custom';
        }

        $params = $given + $params;
    }
}

$configuration = $site . '/configuration.php';

if (!is_file($configuration)) {
    fwrite(STDERR, "No Joomla configuration at {$configuration}.\n");
    exit(1);
}

require_once $configuration;

// Joomla's configuration.php declares the class JConfig; its properties are the settings.
$configClass = 'JConfig';
$config      = array_map(
    static fn (mixed $value): string => \is_scalar($value) ? (string) $value : '',
    get_object_vars(new $configClass())
);

[$host, $port] = array_pad(explode(':', $config['host'] ?? 'localhost', 2), 2, '3306');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db    = new mysqli($host, $config['user'] ?? '', $config['password'] ?? '', $config['db'] ?? '', (int) $port);
$table = ($config['dbprefix'] ?? 'jos_') . 'scheduler_tasks';
$type  = 'tutorialimport.import';
$now   = gmdate('Y-m-d H:i:s');
$json  = json_encode($params + ['individual_log' => false, 'log_file' => '', 'notifications' => []]);
// Every minute: a run that stops at its time budget goes on at the next tick.
$execution = json_encode(['rule-type' => 'interval-minutes', 'interval-minutes' => '1', 'exec-day' => gmdate('d'), 'exec-time' => gmdate('H:i')]);
$cron      = json_encode(['type' => 'interval', 'exp' => 'PT1M']);

$find = $db->prepare("SELECT id FROM `{$table}` WHERE title = ? AND type = ?");

if ($find === false) {
    throw new RuntimeException($db->error);
}

$find->bind_param('ss', $title, $type);
$find->execute();
$result   = $find->get_result();
$existing = $result === false ? null : $result->fetch_column();

if ($existing !== false && $existing !== null) {
    $id     = (int) $existing;
    $update = $db->prepare("UPDATE `{$table}` SET params = ?, execution_rules = ?, cron_rules = ? WHERE id = ?");

    if ($update === false) {
        throw new RuntimeException($db->error);
    }

    $update->bind_param('sssi', $json, $execution, $cron, $id);
    $update->execute();
    echo "Updated task {$id}: {$title}\n";
} else {
    $insert = $db->prepare(
        "INSERT INTO `{$table}` (title, type, execution_rules, cron_rules, state, next_execution, params, note, created, priority)"
        . " VALUES (?, ?, ?, ?, 1, ?, ?, '', ?, 0)"
    );

    if ($insert === false) {
        throw new RuntimeException($db->error);
    }

    $insert->bind_param('sssssss', $title, $type, $execution, $cron, $now, $json, $now);
    $insert->execute();
    $id = (int) $db->insert_id;
    echo "Added task {$id}: {$title}\n";
}

echo "Run it with: php joomla/cli/joomla.php scheduler:run --id={$id}\n";
