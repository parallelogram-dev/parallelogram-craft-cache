<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\purge;

use parallelogram\cache\purge\PurgeScope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(PurgeScope::class)]
#[Group('unit')]
final class PurgeScopeTest extends TestCase
{
    /**
     * @return array<string, array{list<string>, PurgeScope}>
     */
    public static function provideTags(): array
    {
        return [
            'p::all'               => [['element::1', 'p::all'], new PurgeScope(everything: true)],
            'a tag for everything' => [['global'], new PurgeScope(everything: true)],
            'sites and tags'       => [
                ['p::site:2', 'element::5', 'p::site:', 'p::site:x', 'p::nav:main'],
                new PurgeScope(false, [2], ['element::5', 'p::site:', 'p::site:x', 'p::nav:main']),
            ],
        ];
    }

    /**
     * @param list<string> $tags
     */
    #[DataProvider('provideTags')]
    #[Test]
    public function sortsTagsIntoEverythingSitesAndTags(array $tags, PurgeScope $expected): void
    {
        static::assertEquals($expected, PurgeScope::of($tags, everythingTags: ['global']));
    }
}
