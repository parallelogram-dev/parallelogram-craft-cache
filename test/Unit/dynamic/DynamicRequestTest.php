<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use parallelogram\cache\dynamic\DynamicRequest;
use parallelogram\cache\dynamic\FragmentName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;
use function implode;
use function range;

/**
 * @internal
 */
#[CoversClass(DynamicRequest::class)]
#[UsesClass(FragmentName::class)]
#[Group('unit')]
final class DynamicRequestTest extends TestCase
{
    /**
     * @return array<string, array{mixed, mixed, DynamicRequest}>
     */
    public static function provideQueries(): array
    {
        return [
            'nothing asked'          => [null, null, new DynamicRequest([], csrf: false)],
            'a comma-separated list' => ['count, cart', '1', new DynamicRequest(['count', 'cart'], csrf: true)],
            'an array of names'      => [['count', 3, 'cart'], '0', new DynamicRequest(['count', 'cart'], csrf: false)],
            'duplicates and bad names' => ['count,count,csrf,,1x', null, new DynamicRequest(['count'], csrf: false)],
            'not a list'               => [42, 1, new DynamicRequest([], csrf: false)],
        ];
    }

    #[Test]
    public function keepsAtMostTheLimit(): void
    {
        $names = array_map(static fn(int $number): string => "f{$number}", range(
            start: 1,
            end: 25,
        ));

        static::assertCount(
            DynamicRequest::LIMIT,
            DynamicRequest::fromQuery(implode(',', $names), csrf: null)->fragments,
        );
    }

    #[DataProvider('provideQueries')]
    #[Test]
    public function readsWhatThePageAskedFor(mixed $fragments, mixed $csrf, DynamicRequest $expected): void
    {
        static::assertEquals($expected, DynamicRequest::fromQuery($fragments, $csrf));
    }
}
