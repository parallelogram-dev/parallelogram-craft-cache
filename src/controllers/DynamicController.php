<?php

declare(strict_types=1);

namespace parallelogram\cache\controllers;

use craft\web\Controller;
use parallelogram\cache\craft\DynamicServices;
use parallelogram\cache\dynamic\DynamicRequest;
use parallelogram\cache\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * `/p-cache/dynamic`: the per-visitor parts of cached pages, as JSON. It's
 * never cached, by the plugin, browsers or proxies. `fragments` is always a
 * JSON object, even when empty, as the contract promises.
 *
 * @internal
 */
final class DynamicController extends Controller
{
    public array|bool|int $allowAnonymous = true;

    public $enableCsrfValidation = false;

    /**
     * @throws NotFoundHttpException When the plugin isn't installed.
     */
    public function actionIndex(): Response
    {
        $plugin  = Plugin::getInstance() ?? throw new NotFoundHttpException();
        $request = DynamicRequest::fromQuery(
            $this->request->getQueryParam('fragments'),
            $this->request->getQueryParam('csrf'),
        );

        $body     = DynamicServices::responder($plugin->fragments())->respond($request);
        $response = $this->asJson([...$body, 'fragments' => (object) $body['fragments']]);
        $response->getHeaders()->set('Cache-Control', value: 'no-store, private');
        $response->getHeaders()->set('X-Robots-Tag', value: 'noindex');

        return $response;
    }
}
