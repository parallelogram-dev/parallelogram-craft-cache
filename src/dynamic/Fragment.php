<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use Closure;

/**
 * A piece of a cached page that's filled in for each visitor, such as an
 * enquiry count or a cart summary.
 *
 * @api
 */
final readonly class Fragment
{
    /**
     * @param array<string, mixed> $variables
     */
    private function __construct(
        public FragmentKind $kind,
        public ?Closure $callback,
        public string $template = '',
        public array $variables = [],
    ) {}

    /**
     * HTML returned by a callable.
     *
     * @param callable(): mixed $render Should return a string or a Stringable; anything else fails when it's filled.
     */
    public static function html(callable $render): self
    {
        return new self(FragmentKind::Html, $render(...));
    }

    /**
     * HTML rendered from a site template.
     *
     * @param array<string, mixed> $variables
     */
    public static function template(string $template, array $variables = []): self
    {
        return new self(FragmentKind::Html, callback: null, template: $template, variables: $variables);
    }

    /**
     * A plain value (a string, number, true or false, or null), shown as
     * text.
     *
     * @param callable(): mixed $read Should return a string, number, boolean or null; anything else fails when it's filled.
     */
    public static function value(callable $read): self
    {
        return new self(FragmentKind::Value, $read(...));
    }
}
