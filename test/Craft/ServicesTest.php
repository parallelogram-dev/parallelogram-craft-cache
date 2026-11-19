<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use Override;
use parallelogram\cache\capture\Location;
use parallelogram\cache\craft\Services;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function is_file;
use function str_contains;

/**
 * @internal
 */
#[CoversClass(Services::class)]
#[Group('integration')]
#[Group('craft')]
final class ServicesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function buildsTheRestFromTheSettings(): void
    {
        $settings = $this->plugin()->getSettings();

        static::assertSame(
            [false, null, true],
            [
                Services::capture($settings)->isCapturing(),
                Services::planner($settings)->plan(
                    new Location('https', 'a', 'x', ['q' => '1']),
                    siteUid: 's',
                ),
                str_contains(Services::nginx($settings)->forSharedInclude(), '/cache/p-cache/'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function fallsBackToTheProjectsWebFolderWithoutAWebRoot(): void
    {
        Craft::setAlias('@webroot', path: null);

        static::assertNull(Services::files($this->plugin()->getSettings())->read('missing/index.html'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesAndDeploysThroughTheIndexAndFiles(): void
    {
        $settings = $this->plugin()->getSettings();

        static::assertSame([[], 0], [
            Services::purger($settings)->all(),
            Services::deployer($settings)->redeploy(Services::stamp($settings)),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function writesPagesIntoTheCacheFolderUnderTheWebRoot(): void
    {
        Services::files($this->plugin()->getSettings())->write('a/index.html', contents: 'A');

        static::assertTrue(is_file("{$this->webRoot}/cache/p-cache/a/index.html"));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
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
