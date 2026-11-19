<?php

declare(strict_types=1);

namespace parallelogram\cache\twig;

use Closure;
use InvalidArgumentException;
use parallelogram\cache\dynamic\DynamicMarkup;
use Twig\Markup;

/**
 * The `pCache` Twig global: placeholders for the per-visitor parts of a
 * cached page, and the script that fills them without ParallelogramJS.
 *
 * @api
 */
final class PCacheVariable
{
    private ?DynamicMarkup $markup = null;

    /**
     * @param Closure(): DynamicMarkup $makeMarkup Builds the markup when it's first needed.
     * @param Closure(): string        $csrfParam
     */
    public function __construct(
        private readonly Closure $makeMarkup,
        private readonly Closure $csrfParam,
    ) {}

    private static function safe(string $html): Markup
    {
        return new Markup($html, charset: 'UTF-8');
    }

    /**
     * A CSRF field to use instead of `csrfInput()` on cached pages: empty
     * until the visitor's token is filled in.
     */
    public function csrfInput(): Markup
    {
        return self::safe($this->markup()->csrfInput(($this->csrfParam)()));
    }

    /**
     * The script that fills placeholders, for sites without ParallelogramJS.
     */
    public function dynamicScript(?string $nonce = null): Markup
    {
        return self::safe($this->markup()->script($nonce));
    }

    /**
     * A placeholder for a registered fragment, showing the fallback HTML
     * until it's filled.
     *
     * @throws InvalidArgumentException When the name or tag isn't allowed.
     */
    public function fragment(string $name, string $fallback = '', string $tag = 'span'): Markup
    {
        return self::safe($this->markup()->fragment($name, $fallback, $tag));
    }

    private function markup(): DynamicMarkup
    {
        return $this->markup ??= ($this->makeMarkup)();
    }
}
