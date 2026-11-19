<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\index;

use parallelogram\cache\index\TagKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function sha1;
use function str_repeat;

/**
 * @internal
 */
#[CoversClass(TagKey::class)]
#[Group('unit')]
final class TagKeyTest extends TestCase
{
    #[Test]
    public function keepsTagsThatFitAndHashesLongerOnes(): void
    {
        $long = str_repeat('x', times: 256);

        static::assertSame(
            ['element::12', 'sha1:' . sha1($long)],
            TagKey::ofAll(['element::12', $long, 'element::12']),
        );
    }
}
