<?php

declare(strict_types=1);

namespace parallelogram\cache\purge;

use parallelogram\craftkit\cache\Tag;

use function ctype_digit;
use function in_array;
use function str_starts_with;
use function substr;

/**
 * What a set of invalidated tags reaches: everything (`p::all`, or a tag
 * that stands for everything, such as a global set being saved), whole
 * sites (`p::site:{id}`), or the pages carrying particular tags.
 *
 * @api
 */
final readonly class PurgeScope
{
    /**
     * @param list<int>    $sites
     * @param list<string> $tags
     */
    public function __construct(
        public bool $everything,
        public array $sites = [],
        public array $tags = [],
    ) {}

    /**
     * @param list<string> $tags
     * @param list<string> $everythingTags Tags that purge every page.
     */
    public static function of(array $tags, array $everythingTags = []): self
    {
        $sites = [];
        $rest  = [];

        foreach ($tags as $tag) {
            if (Tag::ALL === $tag || in_array($tag, $everythingTags, strict: true)) {
                return new self(everything: true);
            }

            $siteId = substr($tag, offset: 8);

            if (str_starts_with($tag, 'p::site:') && '' !== $siteId && ctype_digit($siteId)) {
                $sites[] = (int) $siteId;
                continue;
            }

            $rest[] = $tag;
        }

        return new self(false, $sites, $rest);
    }
}
