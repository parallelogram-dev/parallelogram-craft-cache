<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\models;

use parallelogram\cache\capture\UriPatternKind;
use parallelogram\cache\models\UriRows;
use parallelogram\cache\support\Row;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(UriRows::class)]
#[UsesClass(Row::class)]
#[UsesClass(UriPatternKind::class)]
#[Group('unit')]
final class UriRowsTest extends TestCase
{
    /**
     * @return array<string, array{mixed}>
     */
    public static function provideOtherValues(): array
    {
        return [
            'saved rows' => [[['siteUid' => '', 'pattern' => '*', 'kind' => 'wildcard']]],
            'text'       => ['*'],
        ];
    }

    #[Test]
    public function emptiesAListWhoseRowsWereAllRemoved(): void
    {
        static::assertSame([], UriRows::fromForm(['form' => '1', 'regex' => 'not a list']));
    }

    #[DataProvider('provideOtherValues')]
    #[Test]
    public function leavesAnythingElseAsItIs(mixed $value): void
    {
        static::assertSame($value, UriRows::fromForm($value));
    }

    #[Test]
    public function readsEachKindsPostedRows(): void
    {
        static::assertSame(
            [
                ['siteUid' => '', 'pattern' => '^news', 'kind' => 'regex'],
                ['siteUid' => 'uid-1', 'pattern' => '/shop/*', 'kind' => 'wildcard'],
            ],
            UriRows::fromForm([
                'form'     => '1',
                'wildcard' => [['siteUid' => 'uid-1', 'pattern' => '/shop/*'], 'not a row'],
                'regex'    => [['pattern' => '^news']],
            ]),
        );
    }
}
