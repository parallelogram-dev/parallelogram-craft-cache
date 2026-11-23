<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use yii\web\Response;

use function is_string;
use function str_starts_with;
use function strtolower;

/**
 * Whether a response is a successful HTML page with its content in hand.
 *
 * @internal
 */
final class HtmlResponse
{
    public static function isPage(Response $response): bool
    {
        $type = $response->getHeaders()->get('content-type');

        return (
            200 === $response->getStatusCode()
                && is_string($type)
                && str_starts_with(strtolower($type), 'text/html')
                && is_string($response->content)
                && '' !== $response->content
        );
    }
}
