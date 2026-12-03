<?php

declare(strict_types=1);

namespace parallelogram\cache\utilities;

use Craft;
use craft\base\Utility;
use craft\web\View;
use DateTimeImmutable;
use Override;
use parallelogram\cache\craft\ConfigOverrides;
use parallelogram\cache\craft\DbSweepState;
use parallelogram\cache\craft\Diagnostics;
use parallelogram\cache\craft\DiagnosticsQueries;
use parallelogram\cache\craft\HttpServingProbe;
use parallelogram\cache\craft\Services;
use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\IncludeCheck;
use parallelogram\cache\diagnostics\ServingCheck;
use parallelogram\cache\jobs\WarmJob;
use parallelogram\cache\Plugin;
use parallelogram\cache\support\Lists;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Exception;

use function assert;
use function getenv;
use function in_array;

/**
 * Utilities → Cache: warming and purging for anyone allowed the utility,
 * and for admins the diagnostics and the nginx setup, each on its own tab.
 *
 * @api
 */
final class CacheUtility extends Utility
{
    public const string ID = 'p-cache';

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

        assert($plugin instanceof Plugin, description: 'The utility is only registered by the plugin.');

        $settings  = $plugin->getSettings();
        $admin     = Craft::$app->getUser()->getIsAdmin();
        $variables = [
            'enabled'    => $settings->enabled,
            'offInFile'  => in_array('enabled', ConfigOverrides::names(), strict: true),
            'configFile' => ConfigOverrides::FILE,
            'sites'      => Craft::$app->getSites()->getAllSites(),
            'pages'      => DiagnosticsQueries::pagesPerSite(),
            'lastWarm'   => (new DbSweepState())->get(WarmJob::LAST_RUN),
            'admin'      => $admin,
        ];

        if ($admin) {
            $nginx  = Services::nginx($settings);
            $checks = (new Diagnostics(
                $settings,
                new HttpServingProbe(Craft::createGuzzleClient()),
                new DateTimeImmutable(),
                includeFlag: self::includeFlag(),
            ))->checks();

            $variables += [
                'checks'     => $checks,
                'nginxInUse' => self::nginxInUse($checks),
                'shared'     => $nginx->forSharedInclude(),
                'standalone' => $nginx->standalone(),
                'http'       => $nginx->forHttpBlock(),
                'cookie'     => $settings->bypassCookie,
            ];
        }

        return $view->renderTemplate('p-cache/_utility', $variables);
    }

    #[Override]
    public static function displayName(): string
    {
        return Craft::t('p-cache', message: 'Cache');
    }

    #[Override]
    public static function icon(): ?string
    {
        return 'bolt';
    }

    #[Override]
    public static function id(): string
    {
        return self::ID;
    }

    /**
     * What nginx passed PHP as `P_CACHE_INCLUDE`, or null when the PHP
     * location doesn't pass it.
     */
    private static function includeFlag(): ?string
    {
        $flag = getenv(IncludeCheck::PARAM);

        return false === $flag ? null : $flag;
    }

    /**
     * Whether nginx has the include: a cached page came back from it without
     * PHP, or it told PHP so with `P_CACHE_INCLUDE`.
     *
     * @param list<Check> $checks
     */
    private static function nginxInUse(array $checks): bool
    {
        return Lists::any(
            $checks,
            static fn(Check $check): bool => (
                in_array($check->title, [ServingCheck::TITLE, IncludeCheck::TITLE], strict: true)
                && CheckStatus::Ok === $check->status
            ),
        );
    }
}
