<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\helpers\UrlHelper;
use craft\web\Request;
use craft\web\View;
use parallelogram\cache\dynamic\CsrfToken;
use parallelogram\cache\dynamic\CsrfTokenScan;
use parallelogram\cache\dynamic\DynamicMarkup;
use parallelogram\cache\dynamic\DynamicResponder;
use parallelogram\cache\dynamic\FragmentRegistry;
use parallelogram\cache\dynamic\FragmentRunner;
use parallelogram\cache\dynamic\PageWarnings;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Exception;

use function assert;
use function parse_url;

use const PHP_URL_PATH;

/**
 * Builds the dynamic endpoint and its placeholders from Craft's components.
 *
 * @internal
 */
final class DynamicServices
{
    /**
     * The endpoint's path below each site's base URL.
     */
    public const string ROUTE = 'p-cache/dynamic';

    /**
     * The visitor's CSRF token, or null when CSRF protection is off. Asking
     * for it sets Craft's CSRF cookie when the visitor hasn't one yet.
     */
    public static function csrf(mixed $request): ?CsrfToken
    {
        if (! $request instanceof Request || ! $request->enableCsrfValidation) {
            return null;
        }

        return new CsrfToken($request->csrfParam, $request->getCsrfToken());
    }

    /**
     * The name of Craft's CSRF field, from the general config.
     */
    public static function csrfParam(): string
    {
        return Craft::$app->getConfig()->getGeneral()->csrfTokenName;
    }

    /**
     * The endpoint's path for the current site, such as `/p-cache/dynamic`,
     * without a scheme or host so a cached page works however it's reached.
     *
     * @throws Exception When the current site's URL can't be built.
     */
    public static function endpoint(): string
    {
        return (string) parse_url(UrlHelper::siteUrl(self::ROUTE), PHP_URL_PATH);
    }

    /**
     * @throws Exception
     */
    public static function markup(): DynamicMarkup
    {
        return new DynamicMarkup(self::endpoint());
    }

    public static function responder(FragmentRegistry $registry): DynamicResponder
    {
        return new DynamicResponder(
            $registry,
            new FragmentRunner(
                /**
                 * @param array<string, mixed> $variables
                 *
                 * @throws Exception|LoaderError|RuntimeError|SyntaxError
                 */
                static fn(string $template, array $variables): string => self::view()
                    ->renderTemplate(
                        $template,
                        $variables,
                        View::TEMPLATE_MODE_SITE,
                    ),
            ),
            static fn(): ?CsrfToken => self::csrf(Craft::$app->getRequest()),
            static function (string $message): void {
                Craft::warning($message, category: 'p-cache');
            },
        );
    }

    public static function warnings(): PageWarnings
    {
        return new PageWarnings(
            new CsrfTokenScan(self::csrfParam()),
            static function (string $message): void {
                Craft::warning($message, category: 'p-cache');
            },
        );
    }

    private static function view(): View
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view.");

        return $view;
    }
}
