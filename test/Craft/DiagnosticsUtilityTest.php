<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\elements\User;
use craft\web\View;
use Override;
use parallelogram\cache\craft\Services;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use parallelogram\cache\utilities\DiagnosticsUtility;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function str_contains;

/**
 * Utilities → Cache diagnostics, rendered in the control panel with nothing
 * cached (so no page is requested over HTTP).
 *
 * @internal
 */
#[CoversClass(DiagnosticsUtility::class)]
#[Group('integration')]
#[Group('craft')]
final class DiagnosticsUtilityTest extends TestCase
{
    use UsesCraftAppTrait;

    private string $templateMode = View::TEMPLATE_MODE_SITE;

    private static function view(): View
    {
        $view = Craft::$app->getView();

        return $view instanceof View ? $view : static::fail('The suite needs a web view.');
    }

    #[Test]
    public function describesItself(): void
    {
        static::assertSame(
            ['Cache diagnostics', 'stethoscope', 'p-cache-diagnostics'],
            [DiagnosticsUtility::displayName(), DiagnosticsUtility::icon(), DiagnosticsUtility::id()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsAdminsTheChecksAndTheNginxInclude(): void
    {
        $user = User::find()->admin(true)->one();
        Craft::$app->getUser()->setIdentity($user instanceof User ? $user : null);

        $html = DiagnosticsUtility::contentHtml();

        static::assertSame([true, true, true], [
            str_contains($html, 'data-status="info"'),
            str_contains($html, 'map $uri $p_cache_hit'),
            str_contains($html, 'p-cache-bypass'),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsOthersNoChecks(): void
    {
        Craft::$app->getUser()->setIdentity(null);

        static::assertStringContainsString('Only admins', DiagnosticsUtility::contentHtml());
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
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
