# Parallelogram Cache

Full-page static caching for Craft CMS 5. Each page is stored as a plain HTML file that nginx serves without starting PHP, and is deleted the moment anything it used changes.

> **Status:** 0.1.0 in development. This release covers storing, tagging and purging pages, the bypass cookie and the nginx include. Re-warming, the dynamic-content endpoint, the sweep command, diagnostics and Cloudflare edge caching follow.

## Requirements

- PHP 8.3 or later
- Craft CMS 5.6 or later
- nginx, to serve cached pages without PHP. Without it, PHP still serves them, but it has to boot Craft to do so.

## How it works

1. **Capture.** When a front-end page renders, the plugin records every cache tag the page touched. Craft supplies these: the element the URL matched, every element query, every `{% cache %}` block replayed from cache, and anything other Parallelogram plugins (Nav, SEO, Images) add through [craft-kit](https://github.com/parallelogram-dev/parallelogram-craft-kit). A successful HTML response is then written to the cache folder, and the page and its tags go into an index table.
2. **Serve.** nginx tries the cached file before passing the request to PHP. PHP serves the files nginx can't find itself, such as pages with an allowlisted query string.
3. **Purge.** Saving an element raises Craft's own tag invalidation. The plugin deletes the files of every page carrying any of those tags, straight away, so the next visitor gets a fresh render.

### What gets cached

Only front-end `GET` requests that return `200` with HTML. None of these are ever cached:

- POST requests
- the control panel and action requests
- previews and token requests
- visitors carrying the bypass cookie

### Query strings

| Query string | Result |
|---|---|
| None, or only ignored parameters (`utm_*`, `gclid`, `fbclid` by default) | The page's own file is served. |
| Only allowlisted parameters (`page` by default) | Each combination gets its own file, which PHP serves. |
| Anything else | Not cached; Craft renders it every time. |

### Which pages a save purges

Purges use Craft's own tags, so they cover what Craft's `{% cache %}` tag would.

| What happens | What's purged |
|---|---|
| An entry is saved | Pages that showed it (`element::{id}`), plus listing pages whose queries named its section or entry type (`element::craft\elements\Entry::section:{id}`), so a new product appears on its listing page. |
| A global set is saved | Every page. |
| A plugin invalidates `p::all` | Every page. |
| A plugin invalidates `p::site:{id}` | Every page on that site. |
| A plugin invalidates `p::nav:main` and similar | Pages that showed that menu, and the like. |

After each purge the plugin fires `Plugin::EVENT_AFTER_PURGE` with a `PagesPurgedEvent` listing the URLs that went, so they can be warmed again.

### Files

Pages are written under `{web root}/cache/p-cache/{scheme}/{host}/{path}/`:

- `index.html` holds the page.
- `index~{sha1 of the query string}.html` holds each allowlisted query variant.

The host carries any port other than 80 or 443 (`example.test_8080`). The scheme follows Craft, so `X-Forwarded-Proto: https` from Cloudflare counts. A plain-HTTP request to the origin therefore can't fill the cache with `http://` URLs for HTTPS visitors.

Each file ends with an HTML comment carrying the build stamp:

```html
<!-- Cached by Parallelogram Cache, build 2.3.7 -->
```

The stamp is the `VERSION` environment variable, or another variable named in the settings. When that's empty, it's the time project config last changed. PHP never serves a file from an earlier build.

## nginx

Print the include for your site's server block:

```bash
php craft p-cache/nginx
```

The default include sets `$cache_path`, which a shared Craft include serves first, such as:

```nginx
location / {
    try_files $cache_path $uri $uri/ /index.php?$query_string;
}
```

This is how the Blitz-era `craftcms.conf` on Parallelogram's servers already works. Include the generated file in the site's `server {}` block after the shared include. It replaces Blitz's `$cache_path` for that site only.

For a site without a shared include, print a standalone version with its own `location /`:

```bash
php craft p-cache/nginx --standalone
```

nginx serves a cached page only when all of these are true:

- the method is `GET` or `HEAD`
- the query string is empty, or holds only ignored parameters
- the visitor has no bypass cookie

Everything else falls through to PHP, which applies the same rules plus the ones nginx can't check, such as the allowlisted variants and the build stamp.

Regenerate the include whenever the cache folder or the ignored parameters change.

## Logged-in visitors

Logging in sets a `p-cache-bypass` cookie, and logging out removes it. While it's present, nginx and the plugin skip the cache entirely, so logged-in visitors never see a cached page or leave one behind. Control panel logins set it too, since the same session is logged in on the front end.

## Deploying

Run this as a deploy step:

```bash
php craft p-cache/deploy
```

It purges everything when the build stamp has changed since the last deploy, then records the new stamp and queues warming the cache again. `--force` purges whatever the stamp says, and `--no-warm` skips the warm.

Console commands and the queue only know the web root when `CRAFT_WEB_ROOT` is set in `.env`. Without it, the plugin assumes `@root/web`.

## Warming

Pages are warmed by Craft itself, without crawling the site over HTTP. Each page is rendered in its own short-lived PHP process that boots the site's web application for a `GET` request to the URL, exactly as a visitor's request through the web server would. The plugin then caches it the usual way, with the same tags. Craft can only handle a web request properly inside its web application, which a queue worker isn't, and one process can only run one web application, hence a process per page.

- **After a change:** the purged pages' files are deleted straight away, so the next visitor gets a fresh render. Their URLs go on a waiting list, and a refresh job warms them after **Refresh delay** seconds (10 by default). A burst of saves adds to the same list and is warmed by one job: only the first purge since the last job started queues a new one. Each job warms up to **Pages per warming job** URLs and queues another while URLs are still waiting.
- **Everything:** `php craft p-cache/warm` renders every URL registered URL providers list, such as Parallelogram SEO's sitemap. Without a provider it uses each site's live entries and categories that have URLs. Pages that already have a current file are left alone. Options: `--site={handle}`, `--limit={n}`, and `--queue` to queue the warm instead of running it in the terminal. The command exits with an error when any page failed. Utilities → Parallelogram Cache queues the same warm, with progress in Craft's queue.

A page is warmed for the scheme and host in its URL: a purged page for the one it was cached under, and a provider's URL as the provider lists it. Behind Cloudflare that's `https`, matching the cache path visitors get through `X-Forwarded-Proto`. A URL that isn't absolute `http` or `https` can't be warmed and is reported. If the site's base URL is `@web`, set the `@web` alias for console requests (for example in `config/general.php` from `PRIMARY_SITE_URL`), or URL providers may list relative URLs.

Renders use the command-line PHP that runs the queue. When the queue runs inside the web server (Craft's automatic queue runner, under PHP-FPM), they fall back to `php` on the `PATH`; set **PHP binary** if that's the wrong one. A page that takes longer than **Render timeout** is stopped and reported. Failures are logged as warnings and don't stop the rest.

## Turning it off

Turning **Cache pages** off in the settings deletes every cached page. Disabling or uninstalling the plugin does the same. When Blitz is installed alongside it for a comparison, turn Blitz's caching off and remove its nginx rules first.

## Settings

All settings deploy with project config, or can be set in `config/p-cache.php`:

| Setting | Default | Meaning |
|---|---|---|
| `enabled` | `true` | Store and serve pages. Turning it off deletes the cache. |
| `cacheFolder` | `cache/p-cache` | Inside the web root. |
| `includedUris` | `[['siteUid' => '', 'pattern' => '*']]` | Blitz-style patterns, explained below. |
| `excludedUris` | `[]` | Never cached, even when included. |
| `queryParams` | `['page']` | Cached as their own variants. |
| `ignoredParams` | `['utm_*', 'gclid', 'fbclid']` | Still get the page's own file. |
| `maxAge` | `7` | Days before the sweep deletes a page. The sweep arrives in a later release. |
| `stampVariable` | `VERSION` | The environment variable holding the build stamp. |
| `bypassCookie` | `p-cache-bypass` | Name of the logged-in cookie. |
| `refreshPurged` | `true` | Warm purged pages again after a change. |
| `refreshDelay` | `10` | Seconds to wait after a purge before warming. |
| `warmBatchSize` | `25` | Pages each warming job renders. |
| `warmTimeout` | `60` | Seconds a page may take to render while warming. |
| `phpBinary` | `''` | The PHP command-line binary for warming renders. Empty uses the running one, or `php` on the `PATH` under PHP-FPM. |

URI patterns work as in Blitz, so they import unchanged:

- A pattern is a regular expression without delimiters, matched anywhere in the URI.
- The URI has no leading slash, and is empty for the home page.
- `*` on its own matches everything.
- A row with an empty site UID applies to every site.

## Development

```bash
composer install
composer check
```

The Craft integration suite runs from the sandbox project, under the `pca_` table prefix in `craft_images_test`:

```bash
cd ../parallelogram-craft-sandbox
bash ../parallelogram-craft-cache/test/Craft/install-test-db.sh
vendor/bin/phpunit -c ../parallelogram-craft-cache/phpunit.craft.xml
```
