<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use function preg_match;
use function preg_match_all;
use function preg_quote;

/**
 * Finds a real CSRF token in rendered HTML: a form field with the token's
 * name and a value, or a `csrf-token` meta tag with content. A cached page
 * holding one would give every visitor the same, soon stale, token, so
 * their forms would fail.
 *
 * The placeholders {@see DynamicMarkup} writes have empty values, so they
 * don't count.
 *
 * @internal
 */
final readonly class CsrfTokenScan
{
    public function __construct(
        private string $param,
    ) {}

    private static function hasValue(string $tag, string $attribute): bool
    {
        return 1 === preg_match("/\\s{$attribute}\\s*=\\s*([\"'])(?!\\1)./i", $tag);
    }

    public function found(string $html): bool
    {
        $tags = [];
        preg_match_all('/<(?:input|meta)\b[^>]*>/i', $html, $tags);

        foreach ($tags[0] ?? [] as $tag) {
            if ($this->isTokenField($tag) || $this->isTokenMeta($tag)) {
                return true;
            }
        }

        return false;
    }

    private function isTokenField(string $tag): bool
    {
        $name = '/\sname\s*=\s*(["\'])' . preg_quote($this->param, delimiter: '/') . '\1/i';

        return 1 === preg_match($name, $tag) && self::hasValue($tag, attribute: 'value');
    }

    private function isTokenMeta(string $tag): bool
    {
        return (
            1 === preg_match('/\sname\s*=\s*(["\'])csrf-token\1/i', $tag) && self::hasValue($tag, attribute: 'content')
        );
    }
}
