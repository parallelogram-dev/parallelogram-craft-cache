<?php

declare(strict_types=1);

namespace parallelogram\cache\utilities;

use Craft;
use craft\base\Utility;
use craft\web\View;
use Override;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Exception;

/**
 * Utilities → Parallelogram Cache: queues warming every page.
 *
 * @api
 */
final class WarmUtility extends Utility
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
        $view = Craft::$app->getView();

        return $view->renderTemplate('p-cache/_utility');
    }

    #[Override]
    public static function displayName(): string
    {
        return Craft::t('p-cache', message: 'Parallelogram Cache');
    }

    #[Override]
    public static function icon(): ?string
    {
        return 'bolt';
    }

    #[Override]
    public static function id(): string
    {
        return 'p-cache-warm';
    }
}
