<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use Override;
use parallelogram\cache\dynamic\CsrfTokenScan;
use parallelogram\cache\dynamic\PageWarnings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(PageWarnings::class)]
#[UsesClass(CsrfTokenScan::class)]
#[Group('unit')]
final class PageWarningsTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $warnings = [];

    /**
     * @return array<string, array{string}>
     */
    public static function provideStorableCacheControls(): array
    {
        return [
            'none'           => [''],
            'public max-age' => ['public, max-age=60'],
            's-maxage'       => ['s-maxage=300'],
            'no-transform'   => ['no-transform'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideUnstorableCacheControls(): array
    {
        return [
            "Craft's no-cache headers" => ['no-cache, no-store, must-revalidate, post-check=0, pre-check=0'],
            'no-store alone'           => ['no-store'],
            'private'                  => ['private, max-age=0'],
            'upper case'               => ['Max-Age=0, NO-CACHE'],
            'no-cache with fields'     => ['no-cache="Set-Cookie"'],
        ];
    }

    #[DataProvider('provideStorableCacheControls')]
    #[Test]
    public function allowsAPageWithoutATokenOrAnythingForbiddingIt(string $cacheControl): void
    {
        static::assertSame(
            [true, []],
            [$this->warnings()->allows('https://a/', html: '<p>Hi</p>', cacheControl: $cacheControl), $this->warnings],
        );
    }

    #[Test]
    public function namesTheTokenRatherThanTheHeaderWhenAPageHasBoth(): void
    {
        $this->warnings()->allows(
            'https://a/contact',
            html: '<input name="CRAFT_CSRF_TOKEN" value="x">',
            cacheControl: 'no-cache, no-store',
        );

        static::assertStringContainsString('holds a CSRF token', $this->warnings[0] ?? '');
    }

    #[DataProvider('provideUnstorableCacheControls')]
    #[Test]
    public function refusesAPageWhoseResponseForbidsStoringIt(string $cacheControl): void
    {
        $allowed = $this->warnings()->allows('https://a/form', html: '<p>Hi</p>', cacheControl: " {$cacheControl} ");

        static::assertSame(
            [false, ["https://a/form wasn't cached: its response says “Cache-Control: {$cacheControl}”."]],
            [$allowed, $this->warnings],
        );
    }

    #[Test]
    public function refusesAPageWithAToken(): void
    {
        $allowed = $this->warnings()->allows('https://a/contact', html: '<input name="CRAFT_CSRF_TOKEN" value="x">');

        static::assertSame(
            [
                false,
                [
                    "https://a/contact wasn't cached: it holds a CSRF token, so its forms would fail for other visitors. Turn on Craft's asyncCsrfInputs, or use {{ pCache.csrfInput() }} instead of {{ csrfInput() }}.",
                ],
            ],
            [$allowed, $this->warnings],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->warnings = [];
    }

    private function warnings(): PageWarnings
    {
        return new PageWarnings(new CsrfTokenScan('CRAFT_CSRF_TOKEN'), function (string $message): void {
            $this->warnings[] = $message;
        });
    }
}
