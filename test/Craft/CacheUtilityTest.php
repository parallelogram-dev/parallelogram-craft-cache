<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\elements\User;
use craft\web\View;
use Override;
use parallelogram\cache\craft\Services;
use parallelogram\cache\test\Trait\RendersPagesTrait;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use parallelogram\cache\utilities\CacheUtility;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\InvalidValueException;

use function putenv;
use function str_contains;

/**
 * Utilities → Cache, rendered in the control panel with nothing cached (so
 * no page is requested over HTTP).
 *
 * @internal
 */
#[CoversClass(CacheUtility::class)]
#[Group('integration')]
#[Group('craft')]
final class CacheUtilityTest extends TestCase
{
    use RendersPagesTrait;
    use UsesCraftAppTrait;

    private string $templateMode = View::TEMPLATE_MODE_SITE;

    /**
     * @throws InvalidValueException
     */
    private static function signInAsAdmin(): void
    {
        $user = User::find()->admin(true)->one();
        Craft::$app->getUser()->setIdentity($user instanceof User ? $user : null);
    }

    private static function view(): View
    {
        $view = Craft::$app->getView();

        return $view instanceof View ? $view : static::fail('The suite needs a web view.');
    }

    #[Test]
    public function describesItself(): void
    {
        static::assertSame(
            ['Cache', 'bolt', 'p-cache'],
            [CacheUtility::displayName(), CacheUtility::icon(), CacheUtility::id()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysNginxHasTheIncludeWhenItTellsPhpSo(): void
    {
        self::signInAsAdmin();
        putenv('P_CACHE_INCLUDE=1');

        try {
            $html = CacheUtility::contentHtml();
        } finally {
            putenv('P_CACHE_INCLUDE');
        }

        static::assertSame([true, false], [
            str_contains($html, 'nginx has the include and serves cached pages without PHP'),
            str_contains($html, 'nginx isn’t serving cached pages yet'),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsAdminsTheStatusAndServerSetupToo(): void
    {
        self::signInAsAdmin();

        $html = CacheUtility::contentHtml();

        static::assertSame([true, true, true, true], [
            str_contains($html, 'p-cache/utility/warm'),
            str_contains($html, 'data-status="info"'),
            str_contains($html, 'map $uri $p_cache_hit'),
            str_contains($html, 'nginx isn’t serving cached pages yet'),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsOthersOnlyWarmingAndPurging(): void
    {
        Craft::$app->getUser()->setIdentity(null);

        $html = CacheUtility::contentHtml();

        static::assertSame([true, true, false], [
            str_contains($html, 'p-cache/utility/warm'),
            str_contains($html, 'p-cache/utility/purge'),
            str_contains($html, 'p-cache-status'),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        self::prepareWebRoot($this->webRoot);
        Services::index()->clear();
        $this->templateMode = self::view()->getTemplateMode();
        self::view()->setTemplateMode(View::TEMPLATE_MODE_CP);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        self::view()->setTemplateMode($this->templateMode);
        Craft::$app->getUser()->setIdentity(null);
        $this->tearDownCraft();
    }
}
