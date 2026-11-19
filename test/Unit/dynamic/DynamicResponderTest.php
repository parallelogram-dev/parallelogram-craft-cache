<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use parallelogram\cache\dynamic\CsrfToken;
use parallelogram\cache\dynamic\DynamicRequest;
use parallelogram\cache\dynamic\DynamicResponder;
use parallelogram\cache\dynamic\Fragment;
use parallelogram\cache\dynamic\FragmentKind;
use parallelogram\cache\dynamic\FragmentName;
use parallelogram\cache\dynamic\FragmentRegistry;
use parallelogram\cache\dynamic\FragmentRunner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @internal
 */
#[CoversClass(DynamicResponder::class)]
#[CoversClass(CsrfToken::class)]
#[UsesClass(DynamicRequest::class)]
#[UsesClass(Fragment::class)]
#[UsesClass(FragmentKind::class)]
#[UsesClass(FragmentName::class)]
#[UsesClass(FragmentRegistry::class)]
#[UsesClass(FragmentRunner::class)]
#[Group('unit')]
final class DynamicResponderTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $reports = [];

    #[Test]
    public function fillsKnownFragmentsAndReportsFailingOnes(): void
    {
        $body = $this->responder(csrf: null)->respond(new DynamicRequest(['count', 'broken', 'unknown'], csrf: false));

        static::assertSame(
            [['fragments' => ['count' => ['value' => 3]]], ['The dynamic fragment “broken” failed: no database']],
            [$body, $this->reports],
        );
    }

    #[Test]
    public function givesNullForTheTokenWhenCsrfProtectionIsOff(): void
    {
        static::assertSame(
            ['fragments' => [], 'csrf' => null],
            $this->responder(csrf: null)->respond(new DynamicRequest([], csrf: true)),
        );
    }

    #[Test]
    public function givesTheTokenWhenAsked(): void
    {
        static::assertSame(
            ['fragments' => [], 'csrf' => ['name' => 'CRAFT_CSRF_TOKEN', 'value' => 'abc']],
            $this->responder(new CsrfToken('CRAFT_CSRF_TOKEN', value: 'abc'))->respond(
                new DynamicRequest([], csrf: true),
            ),
        );
    }

    private function responder(?CsrfToken $csrf): DynamicResponder
    {
        return new DynamicResponder(
            FragmentRegistry::of([
                'count'  => Fragment::value(static fn(): int => 3),
                'broken' => Fragment::value(
                    /** @throws RuntimeException */
                    static fn(): never => throw new RuntimeException('no database'),
                ),
            ]),
            new FragmentRunner(static fn(string $template): string => $template),
            static fn(): ?CsrfToken => $csrf,
            function (string $message): void {
                $this->reports[] = $message;
            },
        );
    }
}
