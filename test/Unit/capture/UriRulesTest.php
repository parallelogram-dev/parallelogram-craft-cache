<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\UriPattern;
use parallelogram\cache\capture\UriPatternKind;
use parallelogram\cache\capture\UriRules;
use parallelogram\cache\support\Lists;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(UriRules::class)]
#[UsesClass(UriPattern::class)]
#[UsesClass(UriPatternKind::class)]
#[UsesClass(Lists::class)]
#[Group('unit')]
final class UriRulesTest extends TestCase
{
    #[Test]
    public function allowsIncludedUrisThatAreNotExcluded(): void
    {
        $rules = new UriRules([new UriPattern('^news')], [new UriPattern('^news/draft')]);

        static::assertSame(
            [true, false, false],
            [
                $rules->allows('site', uri: 'news/today'),
                $rules->allows('site', uri: 'news/draft-1'),
                $rules->allows('site', uri: 'about'),
            ],
        );
    }

    #[Test]
    public function allowsNothingWithoutIncludedPatterns(): void
    {
        static::assertFalse((new UriRules([]))->allows('site', uri: 'news'));
    }
}
