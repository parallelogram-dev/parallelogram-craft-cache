<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use Closure;
use Stringable;
use UnexpectedValueException;

use function get_debug_type;
use function is_scalar;
use function is_string;

/**
 * Produces a fragment's content for the endpoint's response.
 *
 * @internal
 */
final readonly class FragmentRunner
{
    /**
     * @param Closure(string, array<string, mixed>): string $renderTemplate Renders a site template with variables.
     */
    public function __construct(
        private Closure $renderTemplate,
    ) {}

    /**
     * @throws UnexpectedValueException
     */
    private static function html(mixed $html): string
    {
        if (is_string($html) || $html instanceof Stringable) {
            return (string) $html;
        }

        throw new UnexpectedValueException('An HTML fragment returned ' . get_debug_type($html) . ', not a string.');
    }

    /**
     * @throws UnexpectedValueException
     */
    private static function value(mixed $value): bool|float|int|string|null
    {
        if (null === $value || is_scalar($value)) {
            return $value;
        }

        throw new UnexpectedValueException(
            'A value fragment returned ' . get_debug_type($value) . ', not a plain value.',
        );
    }

    /**
     * @return array{html: string}|array{value: bool|float|int|string|null}
     *
     * @throws UnexpectedValueException When the fragment returns the wrong kind of thing.
     */
    public function run(Fragment $fragment): array
    {
        return (
            FragmentKind::Html === $fragment->kind
                ? ['html' => self::html($this->produce($fragment))]
                : ['value' => self::value($this->produce($fragment))]
        );
    }

    private function produce(Fragment $fragment): mixed
    {
        return null === $fragment->callback
            ? ($this->renderTemplate)($fragment->template, $fragment->variables)
            : ($fragment->callback)();
    }
}
