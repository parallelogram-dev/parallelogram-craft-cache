<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\HostRules;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(HostRules::class)]
#[Group('unit')]
final class HostRulesTest extends TestCase
{
    /**
     * @return array<string, array{list<string>, string, bool}>
     */
    public static function provideHosts(): array
    {
        return [
            'listed host'                  => [['example.test'], 'example.test', true],
            'listed from a URL'            => [['https://example.test/'], 'example.test', true],
            'listed from a quoted URL'     => [[' https://Example.test '], 'example.test', true],
            'upper case request'           => [['example.test'], 'EXAMPLE.test', true],
            'port ignored'                 => [['example.test'], 'example.test:8080', true],
            'cache folder port ignored'    => [['example.test'], 'example.test_8080', true],
            'another host'                 => [['example.test'], 'rt.cindy.cat', false],
            'subdomain of a listed host'   => [['example.test'], 'www.example.test', false],
            'trailing dot'                 => [['example.test'], 'example.test.', false],
            'second listed host'           => [['example.test', 'other.test'], 'other.test', true],
            'empty list allows every host' => [[], 'rt.cindy.cat', true],
            'blank entries are not hosts'  => [['', ' '], 'rt.cindy.cat', true],
        ];
    }

    /**
     * @param list<string> $allowed
     */
    #[DataProvider('provideHosts')]
    #[Test]
    public function decidesWhetherAHostMayBeCached(array $allowed, string $host, bool $expected): void
    {
        static::assertSame($expected, (new HostRules($allowed))->allows($host));
    }

    #[Test]
    public function isRestrictedOnlyWhenAHostIsListed(): void
    {
        static::assertSame([false, true], [
            (new HostRules())->isRestricted(),
            (new HostRules(['example.test']))->isRestricted(),
        ]);
    }

    #[Test]
    public function keepsOnlyTheUrlsOfAllowedHosts(): void
    {
        $urls = ['https://example.test/', 'https://rt.cindy.cat/swimmers', 'https://example.test/news'];

        static::assertSame(
            ['https://example.test/', 'https://example.test/news'],
            (new HostRules(['example.test']))->only($urls),
        );
    }

    #[Test]
    public function readsTheHostOfAUrl(): void
    {
        $rules = new HostRules(['example.test']);

        static::assertSame([true, false, false], [
            $rules->allowsUrl('https://example.test/news'),
            $rules->allowsUrl('https://rt.cindy.cat/swimmers'),
            $rules->allowsUrl('https://example.test./'),
        ]);
    }
}
