<?php

declare(strict_types=1);

namespace parallelogram\cache\controllers;

use Craft;
use craft\helpers\Queue;
use craft\web\Controller;
use parallelogram\cache\jobs\WarmJob;
use parallelogram\cache\Plugin;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

/**
 * The button on Utilities → Parallelogram Cache, which queues a full warm;
 * its progress shows in Craft's own queue.
 *
 * @internal
 */
final class UtilityController extends Controller
{
    /**
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     * @throws MethodNotAllowedHttpException
     */
    public function actionWarm(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $this->requirePermission('utility:p-cache-warm');

        $settings = Plugin::getInstance()?->getSettings();
        Queue::push(new WarmJob(['batchSize' => $settings->warmBatchSize ?? 25]));
        $this->setSuccessFlash(Craft::t('p-cache', message: 'Warming cached pages.'));

        return $this->redirect('utilities/p-cache-warm');
    }
}
