<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Trait;

use parallelogram\cache\test\TestAsset\Fake\FakeRequest;
use yii\web\Cookie;
use yii\web\CookieCollection;

/**
 * Fake requests with just the facts caching reads from them.
 *
 * @internal
 */
trait StubsRequestsTrait
{
    private static function cookies(string $name): CookieCollection
    {
        return new CookieCollection([$name => new Cookie(['name' => $name, 'value' => '1'])], ['readOnly' => true]);
    }

    /**
     * @param array<array-key, mixed> $query
     * @param array<string, mixed>    $facts Properties of {@see FakeRequest} to change.
     */
    private static function stubRequest(string $path = 'news', array $query = [], array $facts = []): FakeRequest
    {
        return new FakeRequest(['fakePath' => $path, 'fakeQuery' => $query] + $facts);
    }
}
