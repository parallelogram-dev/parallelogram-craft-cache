<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use craft\console\Request as ConsoleRequest;
use craft\web\Response;
use parallelogram\cache\craft\BypassCookie;
use parallelogram\cache\test\TestAsset\Fake\FakeRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use yii\console\Response as ConsoleResponse;
use yii\web\Cookie;
use yii\web\CookieCollection;

/**
 * @internal
 */
#[CoversClass(BypassCookie::class)]
#[Group('integration')]
#[Group('craft')]
final class BypassCookieTest extends TestCase
{
    /**
     * @return array<string, array{mixed, bool, bool}>
     */
    public static function provideRestores(): array
    {
        $request = static function (bool $isCp, array $cookies): FakeRequest {
            $request = new FakeRequest(['flags' => ['site' => ! $isCp]]);
            $request->setIsCpRequest($isCp);
            $request->fakeCookies = new CookieCollection($cookies, ['readOnly' => true]);

            return $request;
        };
        $bypass = ['bypass' => new Cookie(['name' => 'bypass', 'value' => '1'])];

        return [
            'signed in, cookie lost'  => [
                $request(
                    isCp: true,
                    cookies: [],
                ),
                true,
                true,
            ],
            'signed in, cookie there' => [
                $request(
                    isCp: true,
                    cookies: $bypass,
                ),
                true,
                false,
            ],
            'signed out'              => [
                $request(
                    isCp: true,
                    cookies: [],
                ),
                false,
                false,
            ],
            'a front-end page'        => [
                $request(
                    isCp: false,
                    cookies: [],
                ),
                true,
                false,
            ],
            'the command line'        => [new ConsoleRequest(), true, false],
        ];
    }

    /**
     * @return array<string, array{FakeRequest, bool}>
     */
    public static function provideSentCookies(): array
    {
        $cookies = static fn(string $name): CookieCollection => new CookieCollection(
            [$name => new Cookie(['name' => $name, 'value' => '1'])],
            ['readOnly' => true],
        );

        return [
            'signed by Craft, as the browser sends it back' => [
                new FakeRequest(['fakeSignedCookies' => $cookies('bypass')]),
                true,
            ],
            'unsigned, as nginx tests send it' => [new FakeRequest(['fakeCookies' => $cookies('bypass')]), true],
            'missing'                          => [new FakeRequest(['fakeCookies' => $cookies('other')]), false],
        ];
    }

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

    #[DataProvider('provideSentCookies')]
    #[Test]
    public function seesTheCookieWhetherOrNotCraftSignedIt(FakeRequest $request, bool $sent): void
    {
        static::assertSame($sent, BypassCookie::sentWith($request, name: 'bypass'));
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

    #[DataProvider('provideRestores')]
    #[Test]
    public function setsTheCookieAgainForSignedInEditorsWhoLostIt(mixed $request, bool $signedIn, bool $set): void
    {
        $response = new Response();
        (new BypassCookie('bypass', static fn(): Response => $response, static fn(): bool => true))
            ->restore($request, static fn(): bool => $signedIn);

        static::assertSame($set, $response->getCookies()->has('bypass'));
    }
}
