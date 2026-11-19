<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use InvalidArgumentException;

use function preg_match;

/**
 * The rules for a fragment's name: a letter, then letters, digits, `_` or
 * `-`, up to 64 characters. `csrf` is reserved for the CSRF token.
 *
 * @api
 */
final class FragmentName
{
    public const string CSRF = 'csrf';

    /**
     * @throws InvalidArgumentException When the name breaks the rules.
     */
    public static function check(string $name): string
    {
        if (! self::isValid($name)) {
            throw new InvalidArgumentException(
                "“{$name}” can't name a fragment: use a letter, then letters, digits, _ or -, and not “csrf”.",
            );
        }

        return $name;
    }

    public static function isValid(string $name): bool
    {
        return self::CSRF !== $name && 1 === preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $name);
    }
}
