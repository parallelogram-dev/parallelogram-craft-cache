<?php

declare(strict_types=1);

namespace parallelogram\cache\controllers;

use craft\web\Controller;
use parallelogram\cache\craft\EdgeServices;
use parallelogram\cache\Plugin;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

use function assert;
use function is_string;

/**
 * The settings page's Test connection button: whether the zone ID and API
 * token as typed (environment variables included) can read the zone, the
 * same check the Cache utility's status runs.
 *
 * @internal
 */
final class SettingsController extends Controller
{
    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * @throws BadRequestHttpException|ForbiddenHttpException|MethodNotAllowedHttpException
     */
    public function actionTestCloudflare(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $this->requireAdmin(requireAdminChanges: false);

        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');

        $settings                     = clone $plugin->getSettings();
        $settings->cloudflareZoneId   = $this->posted('zoneId');
        $settings->cloudflareApiToken = $this->posted('apiToken');
        $problem                      = EdgeServices::api($settings)->problem();

        return $this->asJson([
            'ok'      => null === $problem,
            'message' => $problem ?? 'Connected: the token can read the zone.',
        ]);
    }

    private function posted(string $name): string
    {
        return self::text($this->request->getBodyParam($name));
    }
}
