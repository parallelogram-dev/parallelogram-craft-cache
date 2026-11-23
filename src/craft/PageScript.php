<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\web\Request;
use JsonException;
use parallelogram\cache\dynamic\DynamicMarkup;
use yii\base\Event;
use yii\base\Exception;
use yii\web\Response;

/**
 * Adds the fill script to every site page Craft renders, before the page
 * is stored, so per-visitor placeholders and Craft's `<craft-csrf-input>`
 * elements are filled whether a page is loaded or swapped in by a router.
 *
 * @internal
 */
final readonly class PageScript
{
    public function __construct(
        private DynamicMarkup $markup,
    ) {}

    /**
     * Adds the script to the response of a site page request once it's
     * prepared. Action requests are left alone.
     *
     * @throws Exception When the current site's URL can't be built.
     */
    public static function listen(Request $request): void
    {
        if (! $request->getIsSiteRequest() || $request->getIsActionRequest()) {
            return;
        }

        $script = new self(DynamicServices::markup());
        Craft::$app->getResponse()->on(
            Response::EVENT_AFTER_PREPARE,
            /** @throws JsonException */
            static function (Event $event) use ($script): void {
                if ($event->sender instanceof Response) {
                    $script->add($event->sender);
                }
            },
        );
    }

    /**
     * @throws JsonException When the endpoint can't be written as JSON.
     */
    public function add(Response $response): void
    {
        if (HtmlResponse::isPage($response)) {
            $response->content = $this->markup->withScript((string) $response->content);
        }
    }
}
