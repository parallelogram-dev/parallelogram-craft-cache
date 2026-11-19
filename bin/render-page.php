<?php

declare(strict_types=1);

namespace parallelogram\cache\bin;

use Craft;
use craft\services\Plugins;
use craft\web\Application;
use craft\web\View;
use parallelogram\cache\craft\RenderResult;
use parallelogram\cache\Plugin;
use parallelogram\cache\warm\ProjectPaths;
use parallelogram\cache\warm\RenderRequest;
use yii\base\Event;

use function define;
use function defined;
use function error_get_last;
use function fwrite;
use function is_file;
use function ob_end_clean;
use function ob_get_level;
use function ob_start;
use function register_shutdown_function;

use const CRAFT_VENDOR_PATH;
use const STDERR;
use const STDOUT;

/*
 * Renders one page for Parallelogram Cache's warming: boots the Craft
 * project's web application for a GET request to the URL, as a visitor's
 * request through the web server would, so the plugin caches the page the
 * usual way. The page itself is discarded; one result line is printed once
 * Craft has finished, however the request ended.
 *
 * Usage: php render-page.php {project root} '{"url":…,"root":…,"webRoot":…,"pathParam":…}'
 *
 * The root comes first on its own, since reading the JSON needs the
 * project's autoloader.
 */

$root = (string) ($argv[1] ?? '');

if (is_file("{$root}/bootstrap.php")) {
    require "{$root}/bootstrap.php";
}

defined('CRAFT_BASE_PATH') || define('CRAFT_BASE_PATH', $root);
defined('CRAFT_VENDOR_PATH') || define('CRAFT_VENDOR_PATH', "{$root}/vendor");
require_once CRAFT_VENDOR_PATH . '/autoload.php';

$argument = ProjectPaths::fromArgument((string) ($argv[2] ?? ''));

if (null === $argument) {
    fwrite(STDERR, data: "The render script needs a URL and the project's paths as JSON.\n");
    exit(2);
}

[$url, $paths] = $argument;

$request = RenderRequest::fromUrl($url, $paths);

if (null === $request) {
    fwrite(STDERR, data: "It isn't an absolute http or https URL.\n");
    exit(2);
}

$_SERVER = [...$_SERVER, ...$request->server];
$_GET    = $request->get;

Event::on(Plugins::class, Plugins::EVENT_BEFORE_LOAD_PLUGINS, static function () use ($paths): void {
    Craft::$app->getRequest()->setIsConsoleRequest(false);
    Craft::$app->getView()->setTemplateMode(View::TEMPLATE_MODE_SITE);
    Craft::setAlias('@webroot', $paths->webRoot);
});

register_shutdown_function(static function (): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    RenderResult::write(error_get_last(), STDOUT, STDERR, Plugin::getInstance()?->getSettings());
});
ob_start();

/** @var Application $app */
$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/web.php';
$app->run();
