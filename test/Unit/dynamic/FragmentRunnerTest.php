<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use Override;
use parallelogram\cache\dynamic\Fragment;
use parallelogram\cache\dynamic\FragmentKind;
use parallelogram\cache\dynamic\FragmentRunner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Stringable;
use UnexpectedValueException;

use function array_keys;
use function implode;

/**
 * @internal
 */
#[CoversClass(FragmentRunner::class)]
#[CoversClass(Fragment::class)]
#[UsesClass(FragmentKind::class)]
#[Group('unit')]
final class FragmentRunnerTest extends TestCase
{
    /**
     * @return array<string, array{Fragment, array<string, mixed>}>
     */
    public static function provideFragments(): array
    {
        $stringable = new class implements Stringable {
            #[Override]
            public function __toString(): string
            {
                return '<b>Hi</b>';
            }
        };

        return [
            'HTML from a callable'   => [Fragment::html(static fn(): string => '<p>3</p>'), ['html' => '<p>3</p>']],
            'HTML from a Stringable' => [
                Fragment::html(static fn(): Stringable => $stringable),
                ['html' => '<b>Hi</b>'],
            ],
            'a template'             => [
                Fragment::template('_count', ['n' => 2]),
                ['html' => '_count n'],
            ],
            'a number'               => [Fragment::value(static fn(): int => 3), ['value' => 3]],
            'nothing'                => [Fragment::value(static fn(): null => null), ['value' => null]],
        ];
    }

    /**
     * @return array<string, array{Fragment}>
     */
    public static function provideWrongResults(): array
    {
        return [
            'HTML that is a number'  => [Fragment::html(static fn(): int => 3)],
            'a value that is a list' => [Fragment::value(
                /** @return array<string, int> */
                static fn(): array => ['one' => 1],
            )],
        ];
    }

    private static function runner(): FragmentRunner
    {
        return new FragmentRunner(
            /** @param array<string, mixed> $variables */
            static fn(string $template, array $variables): string => (
                "{$template} " . implode(',', array_keys($variables))
            ),
        );
    }

    /**
     * @param array<string, mixed> $expected
     *
     * @throws UnexpectedValueException
     */
    #[DataProvider('provideFragments')]
    #[Test]
    public function producesTheFragmentsContent(Fragment $fragment, array $expected): void
    {
        static::assertSame($expected, self::runner()->run($fragment));
    }

    /**
     * @throws UnexpectedValueException
     */
    #[DataProvider('provideWrongResults')]
    #[Test]
    public function rejectsTheWrongKindOfResult(Fragment $fragment): void
    {
        $this->expectException(UnexpectedValueException::class);

        self::runner()->run($fragment);
    }
}
