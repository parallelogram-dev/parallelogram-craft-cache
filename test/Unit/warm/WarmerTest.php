<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\warm;

use parallelogram\cache\test\TestAsset\Fake\ScriptedRenderer;
use parallelogram\cache\warm\ProjectPaths;
use parallelogram\cache\warm\RenderRequest;
use parallelogram\cache\warm\Warmer;
use parallelogram\cache\warm\WarmOutcome;
use parallelogram\cache\warm\WarmStatus;
use parallelogram\cache\warm\WarmTally;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Warmer::class)]
#[UsesClass(RenderRequest::class)]
#[UsesClass(ProjectPaths::class)]
#[UsesClass(WarmOutcome::class)]
#[UsesClass(WarmTally::class)]
#[Group('unit')]
final class WarmerTest extends TestCase
{
    #[Test]
    public function carriesOnPastAUrlThatFails(): void
    {
        $renderer = new ScriptedRenderer([
            'https://example.test/broken' => WarmOutcome::failed('https://example.test/broken', detail: 'Boom.'),
        ]);

        $tally = (new Warmer($renderer))->warm(['https://example.test/broken', 'https://example.test/about']);

        static::assertSame([1, 1], [$tally->count(WarmStatus::Cached), $tally->count(WarmStatus::Failed)]);
    }

    #[Test]
    public function rejectsUrlsWithoutASchemeAndHostWithoutRenderingThem(): void
    {
        $renderer = new ScriptedRenderer();

        $outcome = (new Warmer($renderer))->one('/about');

        static::assertSame([WarmStatus::Failed, []], [$outcome->status, $renderer->rendered()]);
    }

    #[Test]
    public function rendersAbsoluteUrls(): void
    {
        $renderer = new ScriptedRenderer();

        (new Warmer($renderer))->one('https://example.test/about');

        static::assertSame(['https://example.test/about'], $renderer->rendered());
    }

    #[Test]
    public function reportsEachOutcomeAsItGoes(): void
    {
        $seen = [];

        (new Warmer(new ScriptedRenderer()))->warm(
            ['https://example.test/', '/relative'],
            static function (WarmOutcome $outcome) use (&$seen): void {
                $seen[] = $outcome->status;
            },
        );

        static::assertSame([WarmStatus::Cached, WarmStatus::Failed], $seen);
    }
}
