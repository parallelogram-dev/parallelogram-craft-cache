<?php

declare(strict_types=1);

namespace parallelogram\cache\console\controllers;

use craft\console\Controller;
use Override;
use parallelogram\cache\craft\Services;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\StorageException;
use Random\RandomException;
use yii\base\Exception;
use yii\console\ExitCode;

/**
 * Purges every cached page when the build stamp has changed since the last
 * deploy. Run it as a deploy step.
 *
 * @internal
 */
final class DeployController extends Controller
{
    /**
     * Purge everything even when the stamp hasn't changed.
     */
    public bool $force = false;

    /**
     * @throws StorageException When the cache folder can't be cleared.
     * @throws RandomException When the build marker can't be written.
     * @throws Exception When project config can't be read for the build stamp.
     */
    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin) {
            $this->stderr("Parallelogram Cache isn't installed.\n");

            return ExitCode::UNAVAILABLE;
        }

        $settings = $plugin->getSettings();
        $stamp    = Services::stamp($settings);
        $purged   = $this->force
            ? Services::deployer($settings)->redeploy($stamp)
            : Services::deployer($settings)->deploy($stamp);

        $this->stdout(
            null === $purged
                ? "Build {$stamp->value} is already deployed; nothing purged.\n"
                : "Build {$stamp->value}: purged {$purged} cached page(s).\n",
        );

        return ExitCode::OK;
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function options($actionID): array
    {
        return [...parent::options($actionID), 'force'];
    }
}
