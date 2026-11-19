<?php

declare(strict_types=1);

namespace parallelogram\cache\controllers;

use craft\web\Controller;
use parallelogram\cache\capture\CacheHeader;
use parallelogram\cache\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Sends a cached page that nginx couldn't serve itself. The plugin routes
 * requests here (through the app's catch-all route) once it has found a
 * current file for them.
 *
 * @internal
 */
final class PagesController extends Controller
{
    public array|bool|int $allowAnonymous = true;

    public $enableCsrfValidation = false;

    /**
     * @throws NotFoundHttpException When the plugin found no cached page for the request.
     */
    public function actionServe(): Response
    {
        $html = Plugin::getInstance()?->takeServedPage() ?? throw new NotFoundHttpException();

        $this->response->format  = Response::FORMAT_RAW;
        $this->response->content = $html;
        $this->response->getHeaders()->set('Content-Type', value: 'text/html; charset=UTF-8');
        $this->response->getHeaders()->set(CacheHeader::NAME, value: CacheHeader::HIT_PHP);

        return $this->response;
    }
}
