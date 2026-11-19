<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\store;

use Override;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\store\Deployer;
use parallelogram\cache\store\Stamp;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

use function count;

/**
 * @internal
 */
#[CoversClass(Deployer::class)]
#[UsesClass(Purger::class)]
#[UsesClass(Stamp::class)]
#[UsesClass(CachedPage::class)]
#[Group('unit')]
final class DeployerTest extends TestCase
{
    private InMemoryPageFiles $files;

    private InMemoryPageIndex $index;

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesTheCacheAloneForTheSameBuild(): void
    {
        $this->files->marker = '2';

        static::assertSame([null, 1], [$this->deployer()->deploy(new Stamp('2')), count($this->index->all())]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesEverythingForANewBuild(): void
    {
        $this->files->marker = '1';

        static::assertSame([1, '2', []], [
            $this->deployer()->deploy(new Stamp('2')),
            $this->files->marker,
            $this->index->all(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesEverythingWhenRedeployingTheSameBuild(): void
    {
        $this->files->marker = '2';

        static::assertSame([1, true], [$this->deployer()->redeploy(new Stamp('2')), $this->files->cleared]);
    }

    #[Override]
    protected function setUp(): void
    {
        $this->files = new InMemoryPageFiles();
        $this->index = new InMemoryPageIndex();
        $this->index->record(new CachedPage('a/index.html', 'https://a/', 1), ['element::1']);
    }

    private function deployer(): Deployer
    {
        return new Deployer(new Purger($this->index, $this->files), $this->files);
    }
}
