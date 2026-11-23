<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\ProbeResponse;
use parallelogram\cache\diagnostics\ServingCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ServingCheck::class)]
#[CoversClass(ProbeResponse::class)]
#[CoversClass(Check::class)]
#[Group('unit')]
final class ServingCheckTest extends TestCase
{
    /**
     * @return array<string, array{ProbeResponse|null, ProbeResponse|null, CheckStatus}>
     */
    public static function provideEdgeResponses(): array
    {
        $php    = new ProbeResponse(200, 'hit (php)', hasStamp: true);
        $bypass = new ProbeResponse(200, 'bypass', hasStamp: false);

        return [
            'php serves, bypass skips'          => [$php, $bypass, CheckStatus::Ok],
            'cloudflare serves, bypass skips'   => [
                new ProbeResponse(200, 'hit (php)', true, fromCloudflare: true),
                $bypass,
                CheckStatus::Ok,
            ],
            'php serves, cloudflare ignores it' => [
                $php,
                new ProbeResponse(200, 'hit (php)', true, fromCloudflare: true),
                CheckStatus::Error,
            ],
            'php serves, bypass ignored'        => [$php, $php, CheckStatus::Error],
            'nginx serves'                      => [
                new ProbeResponse(200, 'hit (nginx)', true),
                $bypass,
                CheckStatus::Warning,
            ],
            'served without the header'         => [new ProbeResponse(200, '', true), null, CheckStatus::Warning],
            'not from the cache'                => [new ProbeResponse(403, '', false), null, CheckStatus::Warning],
            'unreachable'                       => [null, null, CheckStatus::Warning],
        ];
    }

    /**
     * @return array<string, array{ProbeResponse|null, ProbeResponse|null, CheckStatus}>
     */
    public static function provideResponses(): array
    {
        $nginx = new ProbeResponse(200, 'hit (nginx)', hasStamp: true);

        return [
            'nginx serves, bypass skips'     => [$nginx, new ProbeResponse(200, 'bypass', false), CheckStatus::Ok],
            'cloudflare serves the bypass'   => [
                $nginx,
                new ProbeResponse(200, 'hit (php)', true, fromCloudflare: true),
                CheckStatus::Error,
            ],
            'nginx serves, bypass unreached' => [$nginx, null, CheckStatus::Ok],
            'nginx serves, bypass ignored'   => [$nginx, $nginx, CheckStatus::Error],
            'php serves'                     => [new ProbeResponse(200, 'hit (php)', true), null, CheckStatus::Warning],
            'served without the header'      => [new ProbeResponse(200, '', true), null, CheckStatus::Warning],
            'not from the cache'             => [new ProbeResponse(403, '', false), null, CheckStatus::Warning],
            'unreachable'                    => [null, null, CheckStatus::Warning],
        ];
    }

    #[Test]
    public function asksForTheEdgeIncludeWhenNginxServesPagesWithEdgeCaching(): void
    {
        $check = ServingCheck::edge('https://a/news', new ProbeResponse(200, 'hit (nginx)', true), bypassed: null);

        static::assertStringContainsString('Cache-Tag', $check->message);
    }

    #[Test]
    public function cantTestServingWithNothingCached(): void
    {
        static::assertSame(CheckStatus::Info, ServingCheck::nothingCached()->status);
    }

    #[DataProvider('provideResponses')]
    #[Test]
    public function judgesWhoServedTheCachedPage(
        ?ProbeResponse $plain,
        ?ProbeResponse $bypassed,
        CheckStatus $status,
    ): void {
        static::assertSame($status, ServingCheck::of('https://a/news', $plain, $bypassed)->status);
    }

    #[DataProvider('provideEdgeResponses')]
    #[Test]
    public function judgesWhoServedTheCachedPageWithEdgeCaching(
        ?ProbeResponse $plain,
        ?ProbeResponse $bypassed,
        CheckStatus $status,
    ): void {
        static::assertSame($status, ServingCheck::edge('https://a/news', $plain, $bypassed)->status);
    }

    #[Test]
    public function namesCloudflareWhenItServesTheBypassCookie(): void
    {
        $check = ServingCheck::of(
            'https://a/news',
            new ProbeResponse(200, 'hit (nginx)', hasStamp: true),
            new ProbeResponse(200, 'hit (php)', hasStamp: true, fromCloudflare: true),
        );

        static::assertStringContainsString('Cloudflare Cache Rule', $check->message);
    }
}
