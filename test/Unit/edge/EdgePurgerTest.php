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

use function array_map;
use function array_merge;
use function count;
use function range;

/**
 * @internal
 */
#[CoversClass(EdgePurger::class)]
#[UsesClass(EdgePurge::class)]
#[UsesClass(EdgeApiException::class)]
#[Group('unit')]
final class EdgePurgerTest extends TestCase
{
    /**
     * @throws Throwable
     */
    #[Test]
    public function dropsALoneUrlTheEdgeRejects(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(urls: ['https://a/c']));

        (new EdgePurger($pending, new RecordingEdgeApi(rejectedUrls: ['https://a/c'])))->run();

        static::assertSame([], $pending->peek(10)->urls);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function dropsAUrlTheEdgeRejectsAndPurgesTheRest(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(urls: ['https://a/', 'https://a/b', 'https://a/c', 'https://a/d', 'https://a/e']));
        $api     = new RecordingEdgeApi(rejectedUrls: ['https://a/c']);
        $dropped = [];

        (new EdgePurger($pending, $api, dropped: static function (array $urls) use (&$dropped): void {
            $dropped = $urls;
        }))->run();

        static::assertSame(
            [[], ['https://a/c'], ['https://a/', 'https://a/b', 'https://a/d', 'https://a/e']],
            [$pending->peek(10)->urls, $dropped, array_merge(...$api->urls)],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function dropsSeveralRejectedUrls(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(urls: ['https://a/', 'https://a/x', 'https://a/b', 'https://a/y']));
        $api = new RecordingEdgeApi(rejectedUrls: ['https://a/x', 'https://a/y']);

        (new EdgePurger($pending, $api))->run();

        static::assertSame([[], ['https://a/', 'https://a/b']], [$pending->peek(10)->urls, array_merge(...$api->urls)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsEverythingWaitingWhenTheCredentialsAreRefused(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(urls: ['https://a/', 'https://a/b']));
        $api = new RecordingEdgeApi(
            problem: 'Authentication error',
            rejectedUrls: ['https://a/', 'https://a/b'],
        );

        try {
            (new EdgePurger($pending, $api))->run();
            static::fail('Refused credentials should be passed on.');
        } catch (EdgeApiException $exception) {
            static::assertSame(
                ['Cloudflare answered 403.', ['https://a/', 'https://a/b']],
                [$exception->getMessage(), $pending->peek(10)->urls],
            );
        }
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsWaitingWhatFailedForAReasonThatMayPass(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(urls: ['https://a/', 'https://a/b', 'https://a/c', 'https://a/d']));
        $api = new RecordingEdgeApi(
            rejectedUrls: ['https://a/'],
            failingUrls: ['https://a/d'],
        );

        try {
            (new EdgePurger($pending, $api))->run();
            static::fail('A purge that may pass later should be passed on.');
        } catch (EdgeApiException $exception) {
            static::assertSame(
                [false, ['https://a/c', 'https://a/d']],
                [$exception->rejected, $pending->peek(10)->urls],
            );
        }
    }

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

    /**
     * @throws Throwable
     */
    #[Test]
    public function stopsDroppingAfterTenAndKeepsTheRestWaiting(): void
    {
        $urls = array_map(static fn(int $n): string => "https://a/{$n}", range(
            start: 1,
            end: 12,
        ));
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(urls: $urls));
        $dropped = [];

        try {
            (new EdgePurger(
                $pending,
                new RecordingEdgeApi(rejectedUrls: $urls),
                dropped: static function (array $gone) use (&$dropped): void {
                    $dropped = $gone;
                },
            ))->run();
            static::fail('A refusal of everything should be passed on.');
        } catch (EdgeApiException $exception) {
            static::assertSame([true, 2, []], [$exception->rejected, count($pending->peek(100)->urls), $dropped]);
        }
    }
}
