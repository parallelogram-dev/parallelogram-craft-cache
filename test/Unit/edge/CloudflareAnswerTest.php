<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\edge;

use GuzzleHttp\Psr7\Response;
use parallelogram\cache\edge\CloudflareAnswer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(CloudflareAnswer::class)]
#[Group('unit')]
final class CloudflareAnswerTest extends TestCase
{
    /**
     * @return array<string, array{int, string, string}>
     */
    public static function provideFailures(): array
    {
        return [
            'an error message'    => [
                400,
                '{"success":false,"errors":[{"code":1,"message":"Invalid tag"}]}',
                'Invalid tag',
            ],
            'a blank message'     => [403, '{"success":false,"errors":[{"message":" "}]}', 'Cloudflare answered 403.'],
            'no errors'           => [500, '{"success":false}', 'Cloudflare answered 500.'],
            'an error not a list' => [400, '{"success":false,"errors":"bad"}', 'Cloudflare answered 400.'],
            'a body that isnt JSON' => [502, '<html>Bad gateway</html>', 'Cloudflare answered 502.'],
        ];
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function provideStatuses(): array
    {
        return [
            'rate limited'      => [429, true],
            'a server error'    => [503, true],
            'a refused request' => [400, false],
            'unauthorised'      => [403, false],
        ];
    }

    /**
     * @return array<string, array{string, int, int}>
     */
    public static function provideWaits(): array
    {
        return [
            'as Retry-After asks'     => ['4', 1, 4],
            'the attempt without one' => ['', 2, 2],
            'never more than 10'      => ['60', 1, 10],
            'at least a second'       => ['0', 0, 1],
        ];
    }

    #[Test]
    public function readsASuccess(): void
    {
        static::assertTrue(CloudflareAnswer::of(new Response(200, [], '{"success":true,"errors":[]}'))->success);
    }

    #[DataProvider('provideFailures')]
    #[Test]
    public function readsWhyARequestFailed(int $status, string $body, string $problem): void
    {
        $answer = CloudflareAnswer::of(new Response($status, [], $body));

        static::assertSame([false, $problem], [$answer->success, $answer->problem]);
    }

    #[DataProvider('provideStatuses')]
    #[Test]
    public function triesAgainOnlyWhenThatCouldHelp(int $status, bool $retryable): void
    {
        static::assertSame($retryable, CloudflareAnswer::of(new Response($status, [], '{}'))->retryable);
    }

    #[DataProvider('provideWaits')]
    #[Test]
    public function waitsAsLongAsCloudflareAsks(string $retryAfter, int $attempt, int $wait): void
    {
        $headers = '' === $retryAfter ? [] : ['Retry-After' => $retryAfter];

        static::assertSame($wait, CloudflareAnswer::of(new Response(429, $headers, '{}'))->wait($attempt));
    }
}
