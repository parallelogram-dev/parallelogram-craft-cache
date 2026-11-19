<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use InvalidArgumentException;
use parallelogram\cache\dynamic\FragmentName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/**
 * @internal
 */
#[CoversClass(FragmentName::class)]
#[Group('unit')]
final class FragmentNameTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function provideBadNames(): array
    {
        return [
            'empty'             => [''],
            'starts with digit' => ['1count'],
            'has a space'       => ['enquiry count'],
            'has a comma'       => ['a,b'],
            'reserved csrf'     => ['csrf'],
            'too long'          => ['a' . str_repeat('b', times: 64)],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideGoodNames(): array
    {
        return [
            'one letter'          => ['a'],
            'camel case'          => ['enquiryCount'],
            'dashes, underscores' => ['cart-summary_2'],
            'longest allowed'     => ['a' . str_repeat('b', times: 63)],
        ];
    }

    #[DataProvider('provideGoodNames')]
    #[Test]
    public function acceptsWellFormedNames(string $name): void
    {
        static::assertSame($name, FragmentName::check($name));
    }

    #[DataProvider('provideBadNames')]
    #[Test]
    public function rejectsBadNames(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("can't name a fragment");

        FragmentName::check($name);
    }
}
