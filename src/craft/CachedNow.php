<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\models\Site;
use craft\web\Request;
use parallelogram\cache\models\Settings;
use yii\base\Exception;
use yii\base\InvalidConfigException;

/**
 * Whether a request's page has a current cached file, checked by the render
 * script once Craft has answered it.
 *
 * @internal
 */
final class CachedNow
{
    /**
     * @throws InvalidConfigException When the request's path can't be read.
     * @throws Exception When project config can't be read for the build stamp.
     */
    public static function check(Request $request, Site $site, Settings $settings): bool
    {
        if (! $settings->enabled) {
            return false;
        }

        $page = Services::planner($settings)->plan(RequestReader::location($request), (string) $site->uid);
        $html = null === $page ? null : Services::files($settings)->read($page->path);

        return null !== $html && Services::stamp($settings)->isOn($html);
    }
}
