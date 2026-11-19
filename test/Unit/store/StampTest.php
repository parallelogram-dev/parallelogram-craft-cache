<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\store;

use parallelogram\cache\store\Stamp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Stamp::class)]
#[Group('unit')]
final class StampTest extends TestCase
{
    #[Test]
    public function keepsTheMarkAValidHtmlComment(): void
    {
        static::assertSame('a-b', (new Stamp('a--b'))->value);
    }

    #[Test]
    public function marksAPageWithItsBuild(): void
    {
        static::assertSame('<!-- Cached by Parallelogram Cache, build 2.3.7 -->', (new Stamp('2.3.7'))->mark());
    }

    #[Test]
    public function recognisesPagesFromItsOwnBuildOnly(): void
    {
        $html = '<p>Hi</p>' . (new Stamp('2.3.7'))->mark();

        static::assertSame([true, false], [(new Stamp('2.3.7'))->isOn($html), (new Stamp('2.3.8'))->isOn($html)]);
    }
}
