<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\warm;

use parallelogram\cache\warm\ProjectPaths;
use parallelogram\cache\warm\RenderRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(RenderRequest::class)]
#[UsesClass(ProjectPaths::class)]
#[Group('unit')]
final class RenderRequestTest extends TestCase
{
    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function servers(): array
    {
        return [
            'https home page'     => [
                'https://example.test',
                ['HTTP_HOST' => 'example.test', 'SERVER_PORT' => '443', 'HTTPS' => 'on', 'REQUEST_URI' => '/'],
            ],
            'plain http'          => [
                'http://example.test/about',
                ['HTTP_HOST' => 'example.test', 'SERVER_PORT' => '80', 'HTTPS' => 'off', 'REQUEST_URI' => '/about'],
            ],
            'http with a port'    => [
                'http://localhost:8094/news/',
                ['HTTP_HOST' => 'localhost:8094', 'SERVER_PORT' => '8094', 'HTTPS' => 'off', 'REQUEST_URI' => '/news/'],
            ],
            'with a query string' => [
                'https://Example.test/news?page=2',
                [
                    'HTTP_HOST'   => 'Example.test',
                    'SERVER_PORT' => '443',
                    'HTTPS'       => 'on',
                    'REQUEST_URI' => '/news?page=2',
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unrenderable(): array
    {
        return [
            'a relative path' => ['/about'],
            'no host'         => ['https:///about'],
            'another scheme'  => ['ftp://example.test/about'],
            'not a URL'       => ['http://'],
        ];
    }

    private static function paths(): ProjectPaths
    {
        return new ProjectPaths(
            root: '/project',
            webRoot: '/project/web',
            pathParam: 'p',
        );
    }

    #[Test]
    public function acceptsAbsoluteUrls(): void
    {
        static::assertTrue(RenderRequest::accepts('HTTPS://example.test/about'));
    }

    #[Test]
    public function addsThePathParameterToTheQueryParameters(): void
    {
        $request = RenderRequest::fromUrl('https://example.test/news/item?page=2&utm_source=x', self::paths());

        static::assertSame(['page' => '2', 'utm_source' => 'x', 'p' => 'news/item'], $request?->get);
    }

    #[Test]
    public function pointsAtTheWebRootsIndexFile(): void
    {
        $request = RenderRequest::fromUrl('https://example.test/', self::paths());

        static::assertSame(
            ['GET', '/index.php', '/project/web/index.php', ''],
            [
                $request?->server['REQUEST_METHOD'] ?? '',
                $request?->server['SCRIPT_NAME'] ?? '',
                $request?->server['SCRIPT_FILENAME'] ?? '',
                $request?->server['QUERY_STRING'] ?? '',
            ],
        );
    }

    #[Test]
    #[DataProvider('unrenderable')]
    public function rejectsUrlsItCantRequest(string $url): void
    {
        static::assertNull(RenderRequest::fromUrl($url, self::paths()));
    }

    /**
     * @param array<string, string> $expected
     */
    #[Test]
    #[DataProvider('servers')]
    public function setsTheServerVariablesForTheUrl(string $url, array $expected): void
    {
        $server = RenderRequest::fromUrl($url, self::paths())->server ?? [];

        static::assertSame($expected, [
            'HTTP_HOST'   => $server['HTTP_HOST'] ?? '',
            'SERVER_PORT' => $server['SERVER_PORT'] ?? '',
            'HTTPS'       => $server['HTTPS'] ?? '',
            'REQUEST_URI' => $server['REQUEST_URI'] ?? '',
        ]);
    }
}
