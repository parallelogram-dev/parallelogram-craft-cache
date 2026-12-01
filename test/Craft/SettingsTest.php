<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use parallelogram\cache\capture\UriPattern;
use parallelogram\cache\capture\UriPatternKind;
use parallelogram\cache\capture\UriRules;
use parallelogram\cache\models\Settings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_keys;

/**
 * @internal
 */
#[CoversClass(Settings::class)]
#[Group('integration')]
#[Group('craft')]
final class SettingsTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    public static function provideInvalidSettings(): array
    {
        return [
            'folder outside the web root' => [['cacheFolder' => '../cache'], ['cacheFolder']],
            'odd cookie name'             => [['bypassCookie' => 'by pass'], ['bypassCookie']],
            'no maximum age'              => [['maxAge' => 0], ['maxAge']],
            'a negative refresh delay'    => [['refreshDelay' => -1], ['refreshDelay']],
            'empty warming batches'       => [['warmBatchSize' => 0], ['warmBatchSize']],
            'no render time'              => [['warmTimeout' => 0], ['warmTimeout']],
            'cached parameter'            => [['queryParams' => 'page, a b'], ['queryParams']],
            'ignored parameter'           => [['ignoredParams' => ['utm_*', 'a?']], ['ignoredParams']],
            'included pattern'            => [['includedUris' => [['pattern' => 'news(']]], ['includedUris']],
            'excluded pattern'            => [['excludedUris' => [['pattern' => 'news(']]], ['excludedUris']],
            'edge caching without a zone' => [
                ['edgeCaching' => true, 'cloudflareApiToken' => '$TOKEN'],
                ['cloudflareZoneId'],
            ],
            'no edge lifetime'            => [['edgeMaxAge' => 0], ['edgeMaxAge']],
            'an edge prefix with a dash'  => [['edgeTagPrefix' => 'p-c'], ['edgeTagPrefix']],
        ];
    }

    /**
     * @return array<string, array{list<string>, string, list<string>}>
     */
    public static function providePageTriggers(): array
    {
        return [
            'paged by path'                  => [['sort'], 'p', ['sort']],
            'paged by query string'          => [['sort'], '?page=', ['sort', 'page']],
            'page parameter already allowed' => [['page'], '?page=', ['page']],
        ];
    }

    #[Test]
    public function acceptsTheDefaultsAndTidiesListsAndTheFolder(): void
    {
        $settings = new Settings(['cacheFolder' => '/cache/p-cache/', 'queryParams' => 'page, sort']);

        static::assertSame(
            [true, 'cache/p-cache', ['page', 'sort']],
            [$settings->validate(), $settings->cacheFolder, $settings->queryParams],
        );
    }

    /**
     * @param list<string> $queryParams
     * @param list<string> $expected
     */
    #[DataProvider('providePageTriggers')]
    #[Test]
    public function allowsThePageParameterOnlyWhenCraftPagesByQueryString(
        array $queryParams,
        string $pageTrigger,
        array $expected,
    ): void {
        $settings = new Settings(['queryParams' => $queryParams]);

        static::assertSame($expected, $settings->queryRules($pageTrigger)->allowed);
    }

    #[Test]
    public function buildsUriAndQueryRules(): void
    {
        $settings = new Settings(['excludedUris' => [['siteUid' => 's', 'pattern' => '^admin']]]);

        static::assertEquals(
            [
                new UriRules(
                    [new UriPattern('*', kind: UriPatternKind::Wildcard)],
                    [new UriPattern('^admin', 's')],
                ),
                [],
                ['utm_*', 'gclid', 'fbclid'],
            ],
            [$settings->uriRules(), $settings->queryRules('p')->allowed, $settings->queryRules('p')->ignored],
        );
    }

    #[Test]
    public function readsUriRowsAsTheFormPostsThem(): void
    {
        $settings = new Settings();
        $settings->setAttributes(
            ['excludedUris' => ['form' => '1', 'wildcard' => [['siteUid' => '', 'pattern' => '/cart']]]],
            safeOnly: false,
        );

        static::assertSame(
            [true, [['siteUid' => '', 'pattern' => '/cart', 'kind' => 'wildcard']]],
            [$settings->validate(), $settings->excludedUris],
        );
    }

    /**
     * @param array<string, mixed> $values
     * @param list<string>         $attributes
     */
    #[DataProvider('provideInvalidSettings')]
    #[Test]
    public function rejectsSettingsThatCantWork(array $values, array $attributes): void
    {
        $settings = new Settings($values);
        $settings->validate();

        static::assertSame($attributes, array_keys($settings->getErrors()));
    }
}
