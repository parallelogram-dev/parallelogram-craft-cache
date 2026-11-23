<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\craft;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use parallelogram\cache\craft\HttpServingProbe;
use parallelogram\cache\diagnostics\ProbeResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * @internal
 */
#[CoversClass(HttpServingProbe::class)]
#[UsesClass(ProbeResponse::class)]
#[Group('unit')]
final class HttpServingProbeTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $cookies = [];

    #[Test]
    public function noticesWhenCloudflareAnsweredFromItsCache(): void
    {
        $response = new Response(200, ['X-P-Cache' => 'hit (php)', 'CF-Cache-Status' => 'hit'], '');

        static::assertTrue($this->probe([$response])->probe('https://a/news')?->fromCloudflare);
    }

    #[Test]
    public function readsTheCacheHeaderAndTheStamp(): void
    {
        $response = new Response(
            200,
            ['X-P-Cache' => ['hit (nginx)', 'miss']],
            '<p>News</p><!-- Cached by Parallelogram Cache, build 1 -->',
        );

        static::assertEquals(
            new ProbeResponse(200, 'hit (nginx), miss', hasStamp: true),
            $this->probe([$response])->probe('https://a/news'),
        );
    }

    #[Test]
    public function reportsAUrlItCantReachAsUnreachable(): void
    {
        $failure = new ConnectException('Could not resolve host', new Request('GET', 'https://a/news'));

        static::assertNull($this->probe([$failure])->probe('https://a/news'));
    }

    #[Test]
    public function sendsTheBypassCookieWhenAsked(): void
    {
        $probe = $this->probe([new Response(200), new Response(200)]);
        $probe->probe('https://a/news', cookie: 'p-cache-bypass');
        $probe->probe('https://a/news');

        static::assertSame(['p-cache-bypass=1', ''], $this->cookies);
    }

    /**
     * @param list<Response|ConnectException> $responses
     */
    private function probe(array $responses): HttpServingProbe
    {
        $mock = new MockHandler($responses);

        /** @param array<array-key, mixed> $options */
        $handler = function (RequestInterface $request, array $options) use ($mock): PromiseInterface {
            $this->cookies[] = $request->getHeaderLine('Cookie');

            return $mock($request, $options);
        };

        return new HttpServingProbe(new Client(['handler' => HandlerStack::create($handler)]));
    }
}
