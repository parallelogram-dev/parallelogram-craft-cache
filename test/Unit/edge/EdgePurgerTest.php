<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\edge;

use parallelogram\cache\edge\EdgeApiException;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\edge\EdgePurger;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPendingPurges;
use parallelogram\cache\test\TestAsset\Fake\RecordingEdgeApi;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(EdgePurger::class)]
#[UsesClass(EdgePurge::class)]
#[Group('unit')]
final class EdgePurgerTest extends TestCase
{
    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsWaitingWhatTheEdgeRefused(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(['pc-a']));

        try {
            (new EdgePurger($pending, new RecordingEdgeApi(failure: new EdgeApiException('Rate limited'))))->run();
            static::fail('The refusal should be passed on.');
        } catch (EdgeApiException $exception) {
            static::assertSame(['Rate limited', ['pc-a']], [$exception->getMessage(), $pending->peek(10)->tags]);
        }
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesABatchOfTagsAndOfUrls(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(['pc-a', 'pc-b', 'pc-c'], ['https://a/']));
        $api = new RecordingEdgeApi();

        $ran = (new EdgePurger($pending, $api, batch: 2))->run();

        static::assertSame(
            [true, [['pc-a', 'pc-b']], [['https://a/']], ['pc-c'], []],
            [$ran, $api->tags, $api->urls, $pending->peek(10)->tags, $pending->peek(10)->urls],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysWhenNothingWasWaiting(): void
    {
        $api = new RecordingEdgeApi();

        static::assertSame(
            [false, [], []],
            [(new EdgePurger(new InMemoryPendingPurges(), $api))->run(), $api->tags, $api->urls],
        );
    }
}
