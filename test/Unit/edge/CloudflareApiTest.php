<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\edge;

use Closure;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use parallelogram\cache\edge\CloudflareAnswer;
use parallelogram\cache\edge\CloudflareApi;
use parallelogram\cache\edge\EdgeApiException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

use function array_map;
use function array_values;
use function count;

/**
 * Every request goes to a mocked Guzzle handler; nothing reaches Cloudflare.
 *
 * @internal
 */
#[CoversClass(CloudflareApi::class)]
#[UsesClass(CloudflareAnswer::class)]
#[UsesClass(EdgeApiException::class)]
#[Group('unit')]
final class CloudflareApiTest extends TestCase
{
    private const string OK = '{"success":true,"errors":[]}';

    /**
     * @var list<RequestInterface>
     */
    private array $sent = [];

    /**
     * @var list<int>
     */
    private array $waits = [];

    private static function down(): ConnectException
    {
        return new ConnectException('Connection refused', new Request('POST', 'https://api.cloudflare.com/'));
    }

    #[Test]
    public function asksNothingWithoutCredentials(): void
    {
        $api = new CloudflareApi(new Client(), zoneId: '', token: 'secret');

        try {
            $api->purgeTags(['pc-a']);
            static::fail('A purge without credentials should be refused.');
        } catch (EdgeApiException $exception) {
            static::assertSame(
                [$exception->getMessage(), "Cloudflare's zone ID or API token isn't set."],
                [$api->problem(), "Cloudflare's zone ID or API token isn't set."],
            );
        }
    }

    #[Test]
    public function callsABlockPageARejectionToo(): void
    {
        $api = $this->api(
            new Response(403, [], '<!DOCTYPE html><html><body>Sorry, you have been blocked</body></html>'),
        );

        try {
            $api->purgeUrls(['https://a/?page=../../etc/passwd']);
            static::fail('A blocked purge should be passed on.');
        } catch (EdgeApiException $exception) {
            static::assertSame(['Cloudflare answered 403.', true], [$exception->getMessage(), $exception->rejected]);
        }
    }

    #[Test]
    public function checksTheTokenCanReadTheZone(): void
    {
        $api = $this->api(
            new Response(200, [], self::OK),
            new Response(403, [], '{"success":false,"errors":[{"message":"Authentication error"}]}'),
            self::down(),
        );

        static::assertSame(
            [null, 'Authentication error', "Cloudflare couldn't be reached: Connection refused", ['GET', 'GET', 'GET']],
            [$api->problem(), $api->problem(), $api->problem(), $this->methods()],
        );
    }

    #[Test]
    public function doesNotCallATemporaryFailureARejection(): void
    {
        $api = $this->api(new Response(429), new Response(500), new Response(429));

        try {
            $api->purgeUrls(['https://a/']);
            static::fail('A purge that keeps failing should be refused.');
        } catch (EdgeApiException $exception) {
            static::assertFalse($exception->rejected);
        }
    }

    #[Test]
    public function givesUpAfterThreeAttempts(): void
    {
        $api = $this->api(new Response(500), new Response(500), self::down());

        try {
            $api->purgeTags(['pc-a']);
            static::fail('A purge that keeps failing should be refused.');
        } catch (EdgeApiException $exception) {
            static::assertSame(
                ["Cloudflare couldn't be reached: Connection refused", false, [1, 2, 3]],
                [$exception->getMessage(), $exception->rejected, $this->waits],
            );
        }
    }

    /**
     * @throws EdgeApiException
     */
    #[Test]
    public function purgesTagsWithTheZonesToken(): void
    {
        $this->api(new Response(200, [], self::OK))->purgeTags(['pc-a', 'pc-b']);

        static::assertSame(
            [
                [
                    'POST',
                    'https://api.cloudflare.com/client/v4/zones/zone-1/purge_cache',
                    'Bearer secret',
                    '{"tags":["pc-a","pc-b"]}',
                ],
            ],
            array_map(
                /** @return list<string> */
                static fn(RequestInterface $request): array => [
                    $request->getMethod(),
                    (string) $request->getUri(),
                    $request->getHeaderLine('Authorization'),
                    (string) $request->getBody(),
                ],
                $this->sent,
            ),
        );
    }

    /**
     * @throws EdgeApiException
     */
    #[Test]
    public function purgesUrlsAsFiles(): void
    {
        $this->api(new Response(200, [], self::OK))->purgeUrls(['https://a/']);

        static::assertSame(['{"files":["https:\/\/a\/"]}'], $this->bodies());
    }

    #[Test]
    public function stopsAtARequestCloudflareRefused(): void
    {
        $api = $this->api(new Response(400, [], '{"success":false,"errors":[{"message":"Invalid tag"}]}'));

        try {
            $api->purgeTags(['pc a']);
            static::fail('A refused purge should be passed on.');
        } catch (EdgeApiException $exception) {
            static::assertSame(
                ['Invalid tag', true, 1, []],
                [$exception->getMessage(), $exception->rejected, count($this->sent), $this->waits],
            );
        }
    }

    /**
     * @throws EdgeApiException
     */
    #[Test]
    public function triesAgainWhenRateLimited(): void
    {
        $this->api(new Response(429, ['Retry-After' => '3'], '{}'), new Response(200, [], self::OK))->purgeTags([
            'pc-a',
        ]);

        static::assertSame([2, [3]], [count($this->sent), $this->waits]);
    }

    /**
     * @throws EdgeApiException
     */
    #[Test]
    public function waitsForRealWithoutASleeper(): void
    {
        $api = new CloudflareApi(
            new Client(['handler' => $this->handler([new Response(503), new Response(200, [], self::OK)])]),
            zoneId: 'zone-1',
            token: 'secret',
        );

        $api->purgeTags(['pc-a']);

        static::assertCount(2, $this->sent);
    }

    private function api(Response|ConnectException ...$answers): CloudflareApi
    {
        return new CloudflareApi(
            new Client(['handler' => $this->handler(array_values($answers))]),
            zoneId: 'zone-1',
            token: 'secret',
            sleep: function (int $seconds): void {
                $this->waits[] = $seconds;
            },
        );
    }

    /**
     * @return list<string>
     */
    private function bodies(): array
    {
        return array_map(static fn(RequestInterface $request): string => (string) $request->getBody(), $this->sent);
    }

    /**
     * Answers each request in turn, recording it first.
     *
     * @param list<Response|ConnectException> $answers
     */
    private function handler(array $answers): HandlerStack
    {
        return HandlerStack::create(new MockHandler(array_map(
            fn(Response|ConnectException $answer): Closure => (
                /** @throws ConnectException */
                function (RequestInterface $request) use ($answer): Response {
                    $this->sent[] = $request;

                    if ($answer instanceof ConnectException) {
                        throw $answer;
                    }

                    return $answer;
                }
            ),
            $answers,
        )));
    }

    /**
     * @return list<string>
     */
    private function methods(): array
    {
        return array_map(static fn(RequestInterface $request): string => $request->getMethod(), $this->sent);
    }
}
