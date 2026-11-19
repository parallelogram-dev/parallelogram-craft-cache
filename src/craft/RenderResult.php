<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\web\Request;
use JsonException;
use parallelogram\cache\models\Settings;
use parallelogram\cache\warm\ChildOutput;
use Throwable;
use yii\web\Response;

use function assert;
use function fwrite;

use const E_COMPILE_ERROR;
use const E_CORE_ERROR;
use const E_ERROR;
use const E_PARSE;

/**
 * What the render script prints once Craft has answered its request, however
 * the request ended: the result line on standard output, or, after a fatal
 * error, the error on standard error (which the warm reports as a failure).
 *
 * @internal
 */
final class RenderResult
{
    private const int FATAL = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;

    /**
     * @param array{type: int, message: string, file: string, line: int}|null $lastError
     * @param resource                                                       $out
     * @param resource                                                       $err
     * @param Settings|null                                                  $settings The plugin's settings, or null when it isn't installed.
     */
    public static function write(?array $lastError, mixed $out, mixed $err, ?Settings $settings): void
    {
        if (null !== $lastError && 0 !== ($lastError['type'] & self::FATAL)) {
            fwrite($err, "{$lastError['message']} in {$lastError['file']}:{$lastError['line']}\n");

            return;
        }

        try {
            fwrite($out, self::line($settings));
        } catch (Throwable $exception) {
            fwrite($err, "{$exception->getMessage()}\n");
        }
    }

    /**
     * @throws JsonException
     * @throws Throwable When the cached file can't be checked.
     */
    private static function line(?Settings $settings): string
    {
        $app      = Craft::$app;
        $request  = $app->getRequest();
        $response = $app->getResponse();
        assert($request instanceof Request, description: 'The render script boots Craft\'s web application.');
        assert($response instanceof Response, description: 'The render script boots Craft\'s web application.');
        $cached = null !== $settings && CachedNow::check($request, $app->getSites()->getCurrentSite(), $settings);

        return ChildOutput::line($response->getStatusCode(), $cached);
    }
}
