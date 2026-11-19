<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use Override;
use parallelogram\cache\dynamic\CsrfTokenScan;
use parallelogram\cache\dynamic\PageWarnings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(PageWarnings::class)]
#[UsesClass(CsrfTokenScan::class)]
#[Group('unit')]
final class PageWarningsTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $warnings = [];

    #[Test]
    public function saysNothingAboutAPageWithoutAToken(): void
    {
        $this->warnings()->check('https://a/', html: '<p>Hi</p>');

        static::assertSame([], $this->warnings);
    }

    #[Test]
    public function warnsAboutAPageWithAToken(): void
    {
        $this->warnings()->check('https://a/contact', html: '<input name="CRAFT_CSRF_TOKEN" value="x">');

        static::assertSame(
            [
                'https://a/contact was cached with a CSRF token in it, so its forms will fail for other visitors. Use {{ pCache.csrfInput() }} instead of {{ csrfInput() }}.',
            ],
            $this->warnings,
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->warnings = [];
    }

    private function warnings(): PageWarnings
    {
        return new PageWarnings(new CsrfTokenScan('CRAFT_CSRF_TOKEN'), function (string $message): void {
            $this->warnings[] = $message;
        });
    }
}
