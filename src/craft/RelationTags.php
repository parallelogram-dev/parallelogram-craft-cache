<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\base\ElementInterface;
use craft\elements\db\ElementQuery;
use craft\events\DefineValueEvent;
use yii\base\Event;

use function is_int;

/**
 * Narrows the cache tag of queries that are anchored to one element, from
 * "any element of this type" to that element.
 *
 * Craft tags a query that names no section, type or field with
 * `element::{Type}::*`, which every save of that element type invalidates,
 * so a page showing related entries purged whenever any entry was saved.
 * Two kinds of query only change when their anchor element changes:
 *
 * - A relation field's query (`entry.relatedProjects`) changes when its
 *   source element is saved with different relations.
 * - An ancestors query (`entry.ancestors`) changes when the element moves,
 *   and Craft invalidates every element of the type on any structure move.
 *
 * Both are tagged `element::{id}` of their anchor instead. Changes to the
 * elements they return are covered by the `element::{id}` tag Craft records
 * for each element a template reads. Other queries without a scope
 * (`craft.entries.relatedTo(entry)`, `entry.children`) keep the broad tag,
 * since a new entry could join them.
 *
 * @internal
 */
final class RelationTags
{
    public static function narrow(DefineValueEvent $event): void
    {
        $query = $event->sender;

        if ([] !== $event->value || ! $query instanceof ElementQuery) {
            return;
        }

        $anchor = $query->eagerLoadSourceElement->id ?? self::id($query->ancestorOf);

        if (null !== $anchor) {
            $event->value = ["element::{$anchor}"];
        }
    }

    /**
     * Safe to call more than once: the handler is only attached once.
     */
    public static function register(): void
    {
        Event::off(ElementQuery::class, ElementQuery::EVENT_DEFINE_CACHE_TAGS, [self::class, 'narrow']);
        Event::on(ElementQuery::class, ElementQuery::EVENT_DEFINE_CACHE_TAGS, [self::class, 'narrow']);
    }

    private static function id(ElementInterface|int|false|null $element): ?int
    {
        if ($element instanceof ElementInterface) {
            return $element->id;
        }

        return is_int($element) ? $element : null;
    }
}
