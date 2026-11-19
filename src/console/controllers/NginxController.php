<?php

declare(strict_types=1);

namespace parallelogram\cache\console\controllers;

use craft\console\Controller;
use Override;
use parallelogram\cache\craft\Services;
use parallelogram\cache\Plugin;
use yii\console\ExitCode;

/**
 * Prints the nginx include that serves cached pages without PHP.
 *
 * @internal
 */
final class NginxController extends Controller
{
    /**
     * Print the `map` for nginx's `http` block, which marks pages served from
     * the cache with `X-P-Cache: hit (nginx)`.
     */
    public bool $http = false;

    /**
     * Print a complete `location /` block instead of setting `$cache_path`
     * for a shared Craft include to serve.
     */
    public bool $standalone = false;

    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin) {
            $this->stderr("Parallelogram Cache isn't installed.\n");

            return ExitCode::UNAVAILABLE;
        }

        $nginx = Services::nginx($plugin->getSettings());

        $this->stdout(match (true) {
            $this->http       => $nginx->forHttpBlock(),
            $this->standalone => $nginx->standalone(),
            default           => $nginx->forSharedInclude(),
        });

        return ExitCode::OK;
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function options($actionID): array
    {
        return [...parent::options($actionID), 'http', 'standalone'];
    }
}
