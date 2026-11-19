<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use craft\console\Request as ConsoleRequest;
use craft\web\Response;
use parallelogram\cache\craft\BypassCookie;
use parallelogram\cache\test\TestAsset\Fake\FakeRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use yii\console\Response as ConsoleResponse;

/**
 * @internal
 */
#[CoversClass(BypassCookie::class)]
#[Group('integration')]
#[Group('craft')]
final class BypassCookieTest extends TestCase
{
    #[Test]
    public function asksForTheResponseAndSkipsItWhenThereIsNone(): void
    {
        $asked  = 0;
        $cookie = new BypassCookie(
            'bypass',
            static function () use (&$asked): null {
                ++$asked;

                return null;
            },
            static fn(): bool => false,
        );
        $cookie->set();
        $cookie->remove();

        static::assertSame(2, $asked);
    }

    #[Test]
    public function expiresTheCookieInTheBrowser(): void
    {
        $response = new Response();
        (new BypassCookie('bypass', static fn(): Response => $response, static fn(): bool => false))->remove();

        static::assertSame(1, $response->getCookies()->get('bypass')?->expire);
    }

    #[Test]
    public function knowsWebResponsesAndSecureRequests(): void
    {
        $secure = new FakeRequest();
        $plain  = new FakeRequest(['flags' => ['secure' => false]]);
        $web    = new Response();

        static::assertSame(
            [$web, null, true, false, false],
            [
                BypassCookie::webResponse($web),
                BypassCookie::webResponse(new ConsoleResponse()),
                BypassCookie::isSecure($secure),
                BypassCookie::isSecure($plain),
                BypassCookie::isSecure(new ConsoleRequest()),
            ],
        );
    }

    #[Test]
    public function setsALaxHttpOnlyCookieForTheWholeSite(): void
    {
        $response = new Response();
        (new BypassCookie('bypass', static fn(): Response => $response, static fn(): bool => true))->set();
        $cookie = $response->getCookies()->get('bypass');

        static::assertSame(
            ['1', '/', true, true, 'Lax'],
            [$cookie?->value, $cookie?->path, $cookie?->httpOnly, $cookie?->secure, $cookie?->sameSite],
        );
    }
}
