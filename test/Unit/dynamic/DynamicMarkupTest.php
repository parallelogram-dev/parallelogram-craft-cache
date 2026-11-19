<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use InvalidArgumentException;
use parallelogram\cache\dynamic\DynamicMarkup;
use parallelogram\cache\dynamic\FragmentName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(DynamicMarkup::class)]
#[UsesClass(FragmentName::class)]
#[Group('unit')]
final class DynamicMarkupTest extends TestCase
{
    private const string MARKER = 'data-dynamic-fill-endpoint="/fr/p-cache/dynamic" data-dynamic-fill-status="pending"';

    /**
     * @return array<string, array{?string, string}>
     */
    public static function provideNonces(): array
    {
        return [
            'none'    => [null, '<script>'],
            'empty'   => ['', '<script>'],
            'a nonce' => ['n"1', '<script nonce="n&quot;1">'],
        ];
    }

    private static function markup(): DynamicMarkup
    {
        return new DynamicMarkup('/fr/p-cache/dynamic');
    }

    #[Test]
    public function placesAFragmentInADivWithItsFallback(): void
    {
        static::assertSame(
            '<div data-dynamic-fill="cart" ' . self::MARKER . '><p>Your cart</p></div>',
            self::markup()->fragment('cart', fallback: '<p>Your cart</p>', tag: 'div'),
        );
    }

    #[Test]
    public function placesAnEmptyCsrfField(): void
    {
        static::assertSame(
            '<input type="hidden" name="CRAFT_CSRF_TOKEN" value="" data-dynamic-fill="csrf" ' . self::MARKER . '>',
            self::markup()->csrfInput('CRAFT_CSRF_TOKEN'),
        );
    }

    #[Test]
    public function placesASpanByDefault(): void
    {
        static::assertSame(
            '<span data-dynamic-fill="enquiryCount" ' . self::MARKER . '></span>',
            self::markup()->fragment('enquiryCount'),
        );
    }

    #[Test]
    public function refusesOtherTags(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('span or a div');

        self::markup()->fragment('cart', tag: 'script');
    }

    #[DataProvider('provideNonces')]
    #[Test]
    public function wrapsTheFillingScript(?string $nonce, string $opening): void
    {
        static::assertSame($opening . DynamicMarkup::SCRIPT . '</script>', self::markup()->script($nonce));
    }
}
