<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\QueryDecision;
use parallelogram\cache\capture\QueryKind;
use parallelogram\cache\capture\QueryRules;
use parallelogram\cache\support\Lists;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(QueryRules::class)]
#[CoversClass(QueryDecision::class)]
#[UsesClass(Lists::class)]
#[Group('unit')]
final class QueryRulesTest extends TestCase
{
    /**
     * @return array<string, array{array<array-key, mixed>, QueryDecision}>
     */
    public static function provideQueries(): array
    {
        return [
            'none'                        => [[], new QueryDecision(QueryKind::Base)],
            'only tracking parameters'    => [
                ['utm_source' => 'news', 'gclid' => 'x', 'fbclid' => 'y'],
                new QueryDecision(QueryKind::Base),
            ],
            'allowlisted, sorted by name' => [
                ['sort' => 'name', 'page' => '2', 'utm_medium' => 'email'],
                new QueryDecision(QueryKind::Variant, 'page=2&sort=name'),
            ],
            'encoded values'              => [['page' => 'a b'], new QueryDecision(QueryKind::Variant, 'page=a%20b')],
            'an unknown parameter'        => [['page' => '2', 'q' => 'chairs'], new QueryDecision(QueryKind::Bypass)],
            'an array value'              => [['page' => ['2']], new QueryDecision(QueryKind::Bypass)],
            'a numeric name'              => [[0 => 'x'], new QueryDecision(QueryKind::Bypass)],
        ];
    }

    #[Test]
    public function defaultsToNoVariantsAndCommonTrackingParameters(): void
    {
        $rules = new QueryRules();

        static::assertEquals(
            [new QueryDecision(QueryKind::Base), new QueryDecision(QueryKind::Bypass)],
            [$rules->decide(['utm_campaign' => 'x', 'gclid' => 'y']), $rules->decide(['page' => '3'])],
        );
    }

    /**
     * @param array<array-key, mixed> $query
     */
    #[DataProvider('provideQueries')]
    #[Test]
    public function sortsParametersIntoIgnoredAllowedAndUnknown(array $query, QueryDecision $expected): void
    {
        static::assertEquals(
            $expected,
            (new QueryRules(['page', 'sort'], ['utm_*', 'gclid', 'fbclid']))->decide($query),
        );
    }
}
