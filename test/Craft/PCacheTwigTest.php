<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\web\View;
use Override;
use parallelogram\cache\dynamic\DynamicMarkup;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use parallelogram\cache\twig\PCacheExtension;
use parallelogram\cache\twig\PCacheVariable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function str_replace;

/**
 * The `pCache` Twig global, rendered by the sandbox site's Twig.
 *
 * @internal
 */
#[CoversClass(PCacheVariable::class)]
#[CoversClass(PCacheExtension::class)]
#[Group('integration')]
#[Group('craft')]
final class PCacheTwigTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string MARKER = 'data-dynamic-fill-endpoint="/p-cache/dynamic" data-dynamic-fill-status="pending"';

    #[Test]
    public function offersTheVariableAsTheTwigGlobal(): void
    {
        $variable = new PCacheVariable(
            static fn(): DynamicMarkup => new DynamicMarkup('/x'),
            static fn(): string => 'TOKEN',
        );

        static::assertSame(['pCache' => $variable], (new PCacheExtension($variable))->getGlobals());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersPlaceholdersAndTheScript(): void
    {
        $view = Craft::$app->getView();
        self::assertInstanceOf(View::class, $view);
        $html = $view->renderString(
            "{{ pCache.csrfInput() }}|{{ pCache.fragment('cart', '<b>Cart</b>', 'div') }}|{{ pCache.dynamicScript('n1') }}",
        );

        static::assertSame(
            '<input type="hidden" name="CRAFT_CSRF_TOKEN" value="" data-dynamic-fill="csrf" '
                . self::MARKER
                . '>|'
                . '<div data-dynamic-fill="cart" '
                . self::MARKER
                . '><b>Cart</b></div>|'
                . '<script nonce="n1">'
                . str_replace(
                    search: 'E=ENDPOINT',
                    replace: 'E="/p-cache/dynamic"',
                    subject: DynamicMarkup::SCRIPT,
                )
                . '</script>',
            $html,
        );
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
