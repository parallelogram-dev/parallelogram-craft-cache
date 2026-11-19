<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\DbPageTags;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(DbPageTags::class)]
#[Group('integration')]
#[Group('craft')]
final class DbPageTagsTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsBackTheTagsAPageUsed(): void
    {
        $siteId = (int) Craft::$app->getSites()->getPrimarySite()->id;
        (new DbPageIndex())->record(
            new CachedPage('https/a/index.html', 'https://a/', $siteId),
            [
                'p::nav:main',
                'element::3',
            ],
        );

        static::assertSame(
            [['element::3', 'p::nav:main'], []],
            [(new DbPageTags())->tagsFor('https/a/index.html'), (new DbPageTags())->tagsFor('https/b/index.html')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        (new DbPageIndex())->clear();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
