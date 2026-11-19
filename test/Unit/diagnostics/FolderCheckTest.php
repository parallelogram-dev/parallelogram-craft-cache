<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\FolderCheck;
use parallelogram\cache\diagnostics\FolderState;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(FolderCheck::class)]
#[CoversClass(Check::class)]
#[Group('unit')]
final class FolderCheckTest extends TestCase
{
    /**
     * @return array<string, array{FolderState, CheckStatus}>
     */
    public static function provideStates(): array
    {
        return [
            'caching off'  => [FolderState::Off, CheckStatus::Info],
            'writable'     => [FolderState::Writable, CheckStatus::Ok],
            'not writable' => [FolderState::Unwritable, CheckStatus::Error],
        ];
    }

    #[DataProvider('provideStates')]
    #[Test]
    public function reportsWhetherPagesCanBeWritten(FolderState $state, CheckStatus $status): void
    {
        static::assertSame($status, FolderCheck::of($state, folder: '/web/cache/p-cache')->status);
    }
}
