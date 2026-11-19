<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\RequestKind;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(RequestKind::class)]
#[Group('unit')]
final class RequestKindTest extends TestCase
{
    /**
     * @return array<string, array{array{string, bool, bool, bool, bool}, bool, bool}>
     */
    public static function provideRequests(): array
    {
        return [
            'GET page'          => [['GET', true, false, false, false], true, true],
            'HEAD page'         => [['HEAD', true, false, false, false], true, false],
            'POST page'         => [['POST', true, false, false, false], false, false],
            'control panel'     => [['GET', false, false, false, false], false, false],
            'action'            => [['GET', true, true, false, false], false, false],
            'preview or token'  => [['GET', true, false, true, false], false, false],
            'logged-in visitor' => [['GET', true, false, false, true], false, false],
        ];
    }

    /**
     * @param array{string, bool, bool, bool, bool} $facts
     */
    #[DataProvider('provideRequests')]
    #[Test]
    public function servesAndStoresOnlyOrdinaryFrontEndPages(array $facts, bool $canServe, bool $canStore): void
    {
        $kind = new RequestKind(...$facts);

        static::assertSame([$canServe, $canStore], [$kind->canServe(), $kind->canStore()]);
    }
}
