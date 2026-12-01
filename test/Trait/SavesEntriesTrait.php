<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Trait;

use Craft;
use craft\db\Table;
use craft\elements\Entry;
use Throwable;
use yii\base\Exception;

use function implode;

/**
 * Saves entries in the sandbox's Pages section with a chosen URI, inside the
 * test's rolled-back transaction ({@see UsesCraftAppTrait}).
 *
 * @internal
 */
trait SavesEntriesTrait
{
    /**
     * @throws Throwable
     */
    private function saveEntry(string $title, ?string $uri): Entry
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('pages') ?? throw new Exception(
            'The sandbox has no Pages section.',
        );
        $entry            = new Entry();
        $entry->sectionId = $section->id;
        $entry->typeId    = (int) ($section->getEntryTypes()[0]->id ?? 0);
        $entry->title     = $title;

        if (! Craft::$app->getElements()->saveElement($entry)) {
            throw new Exception('The test entry could not be saved: ' . implode(' ', $entry->getFirstErrors()));
        }

        Craft::$app->getDb()
            ->createCommand()
            ->update(Table::ELEMENTS_SITES, ['uri' => $uri], ['elementId' => $entry->id, 'siteId' => $entry->siteId])
            ->execute();
        $entry->uri = $uri;

        return $entry;
    }
}
