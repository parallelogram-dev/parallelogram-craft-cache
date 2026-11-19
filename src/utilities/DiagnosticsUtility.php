<?php

declare(strict_types=1);

namespace parallelogram\cache\utilities;

use Craft;
use craft\base\Utility;
use craft\web\View;
use DateTimeImmutable;
use Override;
use parallelogram\cache\craft\Diagnostics;
use parallelogram\cache\craft\HttpServingProbe;
use parallelogram\cache\craft\Services;
use parallelogram\cache\Plugin;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Exception;

/**
 * Utilities → Cache diagnostics: whether pages are being cached, served by
 * nginx, purged on schedule and warmed again, with the nginx include to
 * install. Only admins see the checks.
 *
 * @api
 */
final class DiagnosticsUtility extends Utility
{
    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    #[Override]
    public static function contentHtml(): string
    {
        /** @var View $view Craft's view is always its web view, in console requests too. */
        $view   = Craft::$app->getView();
        $plugin = Plugin::getInstance();

        if (null === $plugin || ! Craft::$app->getUser()->getIsAdmin()) {
            return $view->renderTemplate('p-cache/_diagnostics', ['allowed' => false]);
        }

        $settings = $plugin->getSettings();
        $nginx    = Services::nginx($settings);

        return $view->renderTemplate('p-cache/_diagnostics', [
            'allowed'    => true,
            'checks'     => (new Diagnostics(
                $settings,
                new HttpServingProbe(Craft::createGuzzleClient()),
                new DateTimeImmutable(),
            ))->checks(),
            'shared'     => $nginx->forSharedInclude(),
            'standalone' => $nginx->standalone(),
            'http'       => $nginx->forHttpBlock(),
            'cookie'     => $settings->bypassCookie,
        ]);
    }

    #[Override]
    public static function displayName(): string
    {
        return Craft::t('p-cache', message: 'Cache diagnostics');
    }

    #[Override]
    public static function icon(): ?string
    {
        return 'stethoscope';
    }

    #[Override]
    public static function id(): string
    {
        return 'p-cache-diagnostics';
    }
}
