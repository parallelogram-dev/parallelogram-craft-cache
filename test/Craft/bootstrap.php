<?php

declare(strict_types=1);

/*
 * Boots the sandbox's Craft site as a web application against the Cache test
 * install, for the Craft integration suite, and installs the plugin there if
 * needed. Project config is never written back to the sandbox's YAML files.
 */

$project = getenv('CRAFT_PROJECT_PATH');
$project = is_string($project) && '' !== $project ? $project : getcwd();

if (false === $project || ! is_file("{$project}/bootstrap.php")) {
    fwrite(STDERR, data: "Run the Craft suite from the sandbox project (see phpunit.craft.xml).\n");
    exit(1);
}

$_SERVER += [
    'HTTP_HOST'       => 'localhost',
    'SERVER_NAME'     => 'localhost',
    'SERVER_PORT'     => '80',
    'REQUEST_METHOD'  => 'GET',
    'REQUEST_URI'     => '/',
    'SCRIPT_NAME'     => '/index.php',
    'SCRIPT_FILENAME' => "{$project}/web/index.php",
];

require "{$project}/bootstrap.php";

$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/web.php';

if (! $app->getIsInstalled()) {
    fwrite(STDERR, data: "The Cache test install isn't there. Run test/Craft/install-test-db.sh from the sandbox.\n");
    exit(1);
}

$app->getProjectConfig()->writeYamlAutomatically = false;

/*
 * Install the plugin into the test database only. PHPUnit never ends the
 * request, so project config is saved explicitly (to the database, since
 * YAML writes are off), which console commands run by the suite rely on.
 */
if (! $app->getPlugins()->isPluginInstalled('p-cache')) {
    // Install migrations echo their progress (yii\db\Migration::beginCommand). In the
    // CLI that counts as headers already sent, so every session opened later in the run
    // throws. Only the first run after a fresh install installs, which is why CI, which
    // always installs then runs once, saw this and a second local run never did.
    ob_start();

    try {
        $app->getPlugins()->installPlugin('p-cache');
        $app->getProjectConfig()->saveModifiedConfigData();
    } finally {
        ob_end_clean();
    }
}

/*
 * PHPUnit runs from the command line, so Yii treats the request as a console
 * request and plugins pick their console controllers while Craft boots. Make
 * it a web request, and give the plugin the controller namespace Craft would
 * have chosen for one.
 */
$app->getRequest()->setIsConsoleRequest(false);
$app->getPlugins()->getPlugin('p-cache')->controllerNamespace = 'parallelogram\\cache\\controllers';
