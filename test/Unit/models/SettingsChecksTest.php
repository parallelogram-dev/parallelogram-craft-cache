<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\models;

use parallelogram\cache\capture\UriPattern;
use parallelogram\cache\capture\UriPatternKind;
use parallelogram\cache\models\SettingsChecks;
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
#[CoversClass(SettingsChecks::class)]
#[UsesClass(UriPattern::class)]
#[UsesClass(UriPatternKind::class)]
#[UsesClass(Row::class)]
#[Group('unit')]
final class SettingsChecksTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideFolders(): array
    {
        return [
            'nested'           => ['cache/p-cache', true],
            'empty'            => ['', false],
            'climbs out'       => ['cache/../..', false],
            'Craft resources'  => ['cpresources', false],
            'odd characters'   => ['cache folder', false],
            'the front script' => ['index.php', false],
        ];
    }

    #[DataProvider('provideFolders')]
    #[Test]
    public function acceptsOnlySafeFoldersInsideTheWebRoot(string $folder, bool $isSafe): void
    {
        static::assertSame($isSafe, null === SettingsChecks::folderError($folder));
    }

    #[Test]
    public function readsNamesFromAListOrCommaSeparatedText(): void
    {
        static::assertSame(
            [['page', 'sort'], ['utm_*', 'gclid']],
            [SettingsChecks::names(' page , ,sort'), SettingsChecks::names(['utm_*', ' ', 'gclid'])],
        );
    }

    #[Test]
    public function readsPatternsFromSettingsRowsSkippingEmptyOnes(): void
    {
        static::assertEquals(
            [
                new UriPattern('^news', 'abc'),
                new UriPattern('*'),
                new UriPattern('/shop/*', kind: UriPatternKind::Wildcard),
            ],
            SettingsChecks::patterns([
                ['siteUid' => 'abc', 'pattern' => ' ^news '],
                ['pattern' => ''],
                ['siteUid' => 5, 'pattern' => '*', 'kind' => 'nonsense'],
                ['pattern' => '/shop/*', 'kind' => 'wildcard'],
            ]),
        );
    }

    #[Test]
    public function reportsParameterNamesThatCantBeUsed(): void
    {
        static::assertSame(
            ["“a b” isn't a query parameter name."],
            SettingsChecks::paramErrors(['page', 'utm_*', 'filter[colour]', 'a b']),
        );
    }

    #[Test]
    public function reportsPatternsThatDontCompile(): void
    {
        static::assertSame(
            ["“news(” isn't a valid regular expression.", "“/\xff” isn't a valid page address."],
            SettingsChecks::patternErrors([
                ['pattern' => 'news('],
                ['pattern' => 'news'],
                ['pattern' => '/news(', 'kind' => 'wildcard'],
                ['pattern' => "/\xff", 'kind' => 'wildcard'],
            ]),
        );
    }
}
