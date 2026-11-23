<?php

declare(strict_types=1);

namespace parallelogram\cache\controllers;

use Craft;
use craft\helpers\Queue;
use craft\web\Controller;
use DateTimeImmutable;
use parallelogram\cache\craft\EdgePurges;
use parallelogram\cache\craft\EdgeServices;
use parallelogram\cache\craft\Services;
use parallelogram\cache\craft\SweepServices;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\jobs\WarmJob;
use parallelogram\cache\models\Settings;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\StorageException;
use parallelogram\cache\utilities\CacheUtility;
use Random\RandomException;
use yii\base\Exception;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

use function assert;
use function count;
use function is_numeric;

/**
 * The buttons on Utilities → Cache: warming and purging for anyone allowed
 * the utility, and the deploy purge and sweep that fix diagnostics warnings
 * for admins. Queued work shows in Craft's own queue.
 *
 * @internal
 */
final class UtilityController extends Controller
{
    private static function purgeEdge(Settings $settings): void
    {
        if ($settings->edgeCaching) {
            EdgePurges::queueSafely(EdgeServices::purges(), new EdgePurge([EdgeServices::tags($settings)->all()]));
        }
    }

    /**
     * The site chosen to warm, or null for every site.
     */
    private static function siteId(mixed $posted): ?int
    {
        return is_numeric($posted) && (int) $posted > 0 ? (int) $posted : null;
    }

    /**
     * Purges pages from an earlier build, as `p-cache/deploy` does, then
     * warms the cache again.
     *
     * @throws BadRequestHttpException|ForbiddenHttpException|MethodNotAllowedHttpException
     * @throws StorageException When the cache folder can't be cleared.
     * @throws RandomException When the build marker can't be written.
     * @throws Exception When project config can't be read for the build stamp.
     */
    public function actionDeploy(): Response
    {
        [, $settings] = $this->startForAdmin();
        $stamp  = Services::stamp($settings);
        $purged = Services::deployer($settings)->deploy($stamp);

        if (null !== $purged) {
            self::purgeEdge($settings);
            Queue::push(new WarmJob(['batchSize' => $settings->warmBatchSize]));
        }

        $this->setSuccessFlash(
            null === $purged
                ? Craft::t('p-cache', message: 'Build {stamp} was already deployed; nothing purged.', params: [
                    'stamp' => $stamp->value,
                ])
                : Craft::t('p-cache', message: 'Purged {count} pages from earlier builds, and warming again.', params: [
                    'count' => $purged,
                ]),
        );

        return $this->back();
    }

    /**
     * Deletes every cached page, here and at Cloudflare.
     *
     * @throws BadRequestHttpException|ForbiddenHttpException|MethodNotAllowedHttpException
     * @throws StorageException When the cache folder can't be cleared.
     * @throws RandomException When the build marker can't be written back.
     */
    public function actionPurge(): Response
    {
        [, $settings] = $this->start();
        Services::purger($settings)->all();
        self::purgeEdge($settings);
        $this->setSuccessFlash(Craft::t('p-cache', message: 'Purged every cached page.'));

        return $this->back();
    }

    /**
     * Runs the sweep once, as `p-cache/sweep` does from cron.
     *
     * @throws BadRequestHttpException|ForbiddenHttpException|MethodNotAllowedHttpException
     * @throws StorageException When cached files can't be deleted.
     */
    public function actionSweep(): Response
    {
        [$plugin] = $this->startForAdmin();
        $result = SweepServices::run($plugin, new DateTimeImmutable());

        $this->setSuccessFlash(Craft::t(
            'p-cache',
            message: 'Swept: {timed} scheduled entries, {aged} old pages.',
            params: [
                'timed' => $result->timedEntries,
                'aged'  => count($result->agedUrls),
            ],
        ));

        return $this->back();
    }

    /**
     * Queues warming one site, or every site.
     *
     * @throws BadRequestHttpException|ForbiddenHttpException|MethodNotAllowedHttpException
     */
    public function actionWarm(): Response
    {
        [, $settings] = $this->start();

        Queue::push(new WarmJob([
            'batchSize' => $settings->warmBatchSize,
            'siteId'    => self::siteId($this->request->getBodyParam('siteId')),
        ]));
        $this->setSuccessFlash(Craft::t('p-cache', message: 'Warming cached pages.'));

        return $this->back();
    }

    private function back(): Response
    {
        return $this->redirect('utilities/' . CacheUtility::ID);
    }

    /**
     * @return array{Plugin, Settings}
     *
     * @throws BadRequestHttpException|ForbiddenHttpException|MethodNotAllowedHttpException
     */
    private function start(): array
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $this->requirePermission('utility:' . CacheUtility::ID);

        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');

        return [$plugin, $plugin->getSettings()];
    }

    /**
     * Checks an admin-only button's request, as {@see start()} does.
     *
     * @return array{Plugin, Settings}
     *
     * @throws BadRequestHttpException|ForbiddenHttpException|MethodNotAllowedHttpException
     */
    private function startForAdmin(): array
    {
        $started = $this->start();
        $this->requireAdmin(requireAdminChanges: false);

        return $started;
    }
}
