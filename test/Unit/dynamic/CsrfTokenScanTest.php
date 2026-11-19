<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use parallelogram\cache\dynamic\CsrfTokenScan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(CsrfTokenScan::class)]
#[Group('unit')]
final class CsrfTokenScanTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function providePages(): array
    {
        return [
            'Craft\'s csrfInput()'     => ['<input type="hidden" name="CRAFT_CSRF_TOKEN" value="a1b2">', true],
            'single quotes, any order' => ["<INPUT value='x' name='CRAFT_CSRF_TOKEN'>", true],
            'a csrf-token meta tag'    => ['<meta name="csrf-token" content="a1b2">', true],
            'the empty placeholder'    => [
                '<input type="hidden" name="CRAFT_CSRF_TOKEN" value="" data-dynamic-fill="csrf">',
                false,
            ],
            'an empty meta tag'        => ['<meta name="csrf-token" content="">', false],
            'another field'            => ['<input name="email" value="a@b.test">', false],
            'a similar name'           => ['<input name="CRAFT_CSRF_TOKEN_2" value="x">', false],
            'no tags at all'           => ['<p>CRAFT_CSRF_TOKEN</p>', false],
        ];
    }

    #[DataProvider('providePages')]
    #[Test]
    public function findsARealTokenOnly(string $html, bool $found): void
    {
        static::assertSame($found, (new CsrfTokenScan('CRAFT_CSRF_TOKEN'))->found($html));
    }
}
