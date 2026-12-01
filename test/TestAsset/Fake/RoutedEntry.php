<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use craft\elements\Entry;
use Override;

/**
 * An entry Craft can route to without a section that has URLs, so it can be
 * the URL manager's matched element in tests.
 *
 * @internal
 */
final class RoutedEntry extends Entry
{
    /**
     * @return array{string, array<string, mixed>}
     */
    #[Override]
    protected function route(): array
    {
        return ['templates/render', ['template' => '']];
    }
}
