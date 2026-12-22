# Changelog

## 1.0.0-rc4 - 2026-12-23

### Fixed
- One URL that Cloudflare rejects no longer fails every purge job. A scanner's address such as `/?page=../../etc/passwd` had been cached under an older release and queued for purging; Cloudflare's firewall answered the batch holding it with a 403 block page, and the queue retried the same batch five times, again and again, so no page in it was ever purged. A purge the API rejects outright, while the token can still read the zone, is now split in halves until the refused URLs are found. The rest are purged, and the refused ones are dropped from the waiting list and logged as a warning (`p-cache` category). At most ten are dropped in one run. A token Cloudflare refuses, a rate limit, or a failure on Cloudflare's side drops nothing: those stay waiting and the job is retried as before.

## 1.0.0-rc3 - 2026-12-22

### Security
- Pages are cached only for the site's own hosts. Craft reads the host from `X-Forwarded-Host` unless `trustedHosts` says otherwise, so a request to a real page with a host of the sender's choosing was cached under that host. Cloudflare refuses to purge a URL outside its zone, so one such page failed every purge job that carried it, and the failure repeated until the page was removed. A trailing-dot host (`example.com.`) did the same. The planner now refuses any host that isn't a site's own, so such a request renders normally but is never stored, tagged or purged. The allowed hosts are those of the sites' base URLs. A site whose base URL is `@web`, which takes its host from the request, is held to `PRIMARY_SITE_URL`, then `DEFAULT_SITE_URL`, then the `warmBaseUrl` setting, and is unchecked when none is set. Updating removes the pages stored under other hosts and the purges waiting for them, and `p-cache/prune` does the same on demand.

### Fixed
- The Craft suite failed on the first run after a fresh install. Plugin install migrations echo their progress, which counts as sent headers in the CLI, so every session opened later in the run threw. The bootstrap now discards that output. It went unnoticed locally because only the first run installs, and it would have made CI red every time, since CI always installs then runs once.

### Fixed
- The warm renderer searched for each ready pipe's index with `array_search()`, which can return `false`. Nothing had gone wrong in practice, but `false` is the key `0`, so a miss would have closed standard output instead of the pipe that finished, and sent that pipe's text to the wrong stream. `stream_select()` already preserves the keys it is given, so the index is now read from the loop and the search is gone.

### Added
- The README explains which host is cached, with the nginx and `trustedHosts` fixes for `X-Forwarded-Host`.
- CI runs the Craft integration suite, the way `craft-images` already does: it needs a `SANDBOX_TOKEN` secret with read access to `parallelogram-dev/parallelogram-craft-sandbox`, and without it the job warns and skips rather than failing.

### Changed
- mago is pinned to 1.62.0, matching the rest of the plugins. The constraint was `^1.59`, so CI's `latest` legs floated: 1.63.0's release binary 404s, which is what had been failing here.

## 1.0.0-rc2 - 2026-12-04

### Added

- The Cache panel tells whether nginx has the include without requesting a page. `php craft p-cache/nginx --http` also prints a map, `$p_cache_include`, that is `1` for a site that has the include; passing it to PHP with `fastcgi_param P_CACHE_INCLUDE $p_cache_include;` in the PHP location shows an "nginx include" check, and the panel's server setup message follows it. The panel used to learn this only by requesting a cached page over its public URL, which fails when a CDN such as Cloudflare challenges the server's own request. Sites that don't pass the flag see an informational line saying how to, and nothing changes for them otherwise.

## 1.0.0-rc1 - 2026-12-03

### Changed
- First release candidate, published publicly on Packagist. No code changes since the previous release.

## 0.1.6 - 2026-12-02

### Fixed

- Pages of a site whose base URL has a path (`https://example.com/en`, `/zh`) are stored under that path. Craft takes the base URL's path off the path it routes with, so `/en/news` and `/zh/news` were both stored as `news/index.html`. Each language overwrote the other's page, the wrong language was served from the cache, and nginx never found a file under `/en` or `/zh`. Page addresses used for purging and warming were also missing the path. Sites without a path in their base URL are unaffected.

## 0.1.5 - 2026-12-01

### Fixed

- Other spellings of an entry's page are no longer stored. Craft finds a URI whatever its letter case, so `/NEWS/p69` and `/News/p69` rendered the same page as `/news/p69`, and each was cached, tagged and warmed again after every purge. A scanner trying every spelling could fill the cache and keep the refresh queue busy. These requests still render; only the spelling that matches the entry's URI is stored. Pages from custom routes, which have no entry to compare with, are unchanged.
- `?page=` is no longer cached by default. `queryParams` defaulted to `['page']`, so on a site paging by path (Craft's default `pageTrigger`, `p`) every `?page=N` was stored as its own copy of the same page. `queryParams` now defaults to none, and when `pageTrigger` pages by query string (such as `?page`) its parameter is cached as a variant automatically. Sites that set `queryParams` themselves keep their list.

### Added

- `php craft p-cache/prune` deletes stored pages that wouldn't be stored today: other spellings of an entry's page, and query strings with parameters that are neither allowlisted nor ignored. It says how many it removed. Pruned pages aren't warmed again.
- The update runs the prune once (`php craft up`), so pages stored by earlier versions are cleared out.

## 0.1.4 - 2026-11-27

### Fixed

- Refreshing cached pages no longer fails on a page address longer than 255 characters. The job showed the address as its progress label, which Craft's queue table can't hold, so the job failed and its remaining pages weren't warmed.
- Two requests caching pages in the same new folder no longer fail with `mkdir(): File exists`.
- A page and its tags are recorded in one transaction, so two requests caching the same page at once no longer fail with a foreign key error on `pcache_pagetags`.

## 0.1.3 - 2026-11-25

### Fixed

- Each page of a paginated listing (`/news/p2`, `/news/p3`) is cached as its own file. Craft takes the page segment off the path it routes with, so every page of a listing was stored and served as the first one cached, usually page 1. Query-string pagination (`pageTrigger` starting with `?`) was not affected.

## 0.1.2 - 2026-11-24

### Fixed

- A page holding a real CSRF token, or whose response says `Cache-Control: no-store`, `no-cache` or `private`, is no longer cached; a warning names the URL. Before, the page was cached with one visitor's token, a warning was logged, and its forms failed for everyone else (Freeform and Formie forms included).

### Added

- The filling script is added to every site page Craft renders, and fills Craft's `<craft-csrf-input>` elements (written when `asyncCsrfInputs` is on) as well as the plugin's placeholders. It keeps watching the page, so forms that arrive later, such as on a page a router swaps in, get the visitor's token too. Turning on `asyncCsrfInputs` is now the way to keep form pages cached.
- Placeholders are marked `loading` while their request is out.

## 0.1.1 - 2026-11-23

### Fixed

- The edge caching nginx include raises nginx's FastCGI buffers (`fastcgi_buffer_size 32k; fastcgi_buffers 16 16k;`). A page's `Cache-Tag` header can reach Cloudflare's 16 KB limit, and with the default 4 or 8 KB buffer nginx answered 502 for pages with many tags, such as one showing a few hundred images.

## 0.1.0 - 2026-11-23

### Added

- A control panel request from someone signed in sets the bypass cookie again when it's gone, since it lasts a browser session while a Craft login can last longer. Before, an editor who stayed signed in could quietly start seeing cached pages.
- The serving check names Cloudflare when Cloudflare served its cached copy to a request with the bypass cookie, and says which Cache Rule to add, instead of pointing at the nginx include.
- One **Cache** utility with three tabs. Warm and purge (counts, last warm, site choice, Warm now, Purge everything) is open to anyone with the utility's permission. Status (the diagnostics, with buttons that run the deploy purge or the sweep) and Server setup (the nginx snippets with Copy buttons, and whether nginx is serving cached pages) are for admins. It replaces the separate warm and diagnostics utilities; whoever had either of their permissions needs `utility:p-cache` instead.
- Settings in tabs (General, Pages, Warming, Cloudflare), with technical options under Advanced, a switch beside Save. A setting that `config/p-cache.php` sets says so.
- URI patterns are rows with a site picker. Plain wildcards (`/shop/*`, `/` for the home page) are the default; regular expressions, as imported from Blitz, have their own list under Advanced. Each row stores its `kind`, and rows without one are regular expressions.
- Query parameters are entered as chips; the Cloudflare zone ID, API token and command-line site URL suggest environment variables; Cloudflare has a Test connection button.
- Front-end `GET` pages that return `200` with HTML are stored as static files under `cache/p-cache/{scheme}/{host}/{path}/`, written atomically and stamped with the build.
- Each page records the cache tags it used while rendering. That includes those Craft collects for elements, element queries and replayed `{% cache %}` blocks, and those other Parallelogram plugins add through craft-kit.
- Saving an element purges the pages carrying its tags. A global set save or `p::all` purges everything, and `p::site:{id}` purges one site. `EVENT_AFTER_PURGE` lists the URLs that went.
- A relation field's query is tagged with its source element rather than Craft's tag for every element of its type, so saving an unrelated entry no longer purges every page that shows related entries or assets.
- The `warmBaseUrl` setting gives `@web` a value on the command line (by default `DEFAULT_SITE_URL`, or the primary site's URL), so warming, sweeping and queue runners work for sites whose base URL is `@web` without extra config.
- Query strings:
  - ignored tracking parameters still get the page's file
  - allowlisted parameters get their own variant, served by PHP
  - anything else isn't cached
- Included and excluded URI patterns, written as Blitz writes them.
- A `p-cache-bypass` cookie, set on login and cleared on logout, which skips the cache.
- The `p-cache/nginx` command prints the include that serves cached pages without PHP. By default it sets `$cache_path` for a shared Craft include; `--standalone` prints its own `location /` instead. The `X-P-Cache` header for nginx hits needs the `--http` map once per server, and `add_header X-P-Cache $p_cache_hit;` once in the shared include (the standalone form adds it itself).
- The `p-cache/deploy` command purges everything when the build stamp changes.
- Turning caching off, disabling the plugin or uninstalling it deletes the cache.
- Purged pages are warmed again after a change. Their URLs wait on a list, and one delayed refresh job warms each burst of purges.
- Warming renders each page in its own PHP process that boots the site's web application for that URL, so pages are cached exactly as a visitor's request would cache them, without crawling over HTTP.
- The `p-cache/warm` command warms every URL registered providers list (such as Parallelogram SEO's sitemap), or each site's live entries and categories. It takes `--site`, `--limit` and `--queue`. Utilities → Parallelogram Cache queues the same warm.
- `p-cache/deploy` queues a warm after purging, unless given `--no-warm`.
- Settings for warming: `refreshPurged`, `refreshDelay`, `warmBatchSize`, `warmTimeout` and `phpBinary`.
- The `/p-cache/dynamic` endpoint returns the visitor's CSRF token and registered fragments as JSON, never cached.
- `EVENT_REGISTER_FRAGMENTS` registers fragments as plain values, HTML from a callable, or a site template.
- `pCache.csrfInput()`, `pCache.fragment()` and `pCache.dynamicScript()` place per-visitor content on cached pages and fill it without ParallelogramJS.
- A page about to be cached with a real CSRF token in it is still cached, and logs a warning naming its URL.
- The `p-cache/sweep` command, for cron: purges entries that went live or expired since the last run, deletes pages older than `maxAge` (and warms them again), and at most hourly removes orphaned index rows, stray files and stale temporary files.
- An `X-P-Cache` response header: `hit (nginx)`, `hit (php)`, `miss` or `bypass`.
- `p-cache/nginx --http` prints the `map` for nginx's `http` block that sets `X-P-Cache: hit (nginx)`, and both includes add the header.
- Optional Cloudflare edge caching, off by default:
  - cached pages are sent with `Cache-Control: public, max-age=0, s-maxage={edgeMaxAge}` and a `Cache-Tag` of short hashed tags, plus the install's and site's tags; every other HTML response is `private, no-store`
  - with it on, the nginx include sends every page to PHP, which serves cached pages with their tags
  - purges queue their edge tags and URLs, and one delayed `EdgePurgeJob` sends them to Cloudflare's purge API, 100 at a time, retrying when rate limited
  - `p-cache/deploy` purges the install's `all` tag from Cloudflare too
  - settings `edgeCaching`, `cloudflareZoneId`, `cloudflareApiToken`, `edgeMaxAge` and `edgeTagPrefix`
  - a Cloudflare check on the diagnostics page
- `PagesPurgedEvent` carries the invalidated `tags` as well as the `urls`.
- Utilities → Cache diagnostics, for admins: cache folder, build stamp, cached pages per site, pages past the max age, the sweep's last run, purged pages waiting for the queue, pages without element tags, and a live serving check over HTTP, plus the nginx include and map to copy.

### Fixed

- Purged URLs for hosts on a non-standard port now read `host:port`, not the cache folder's `host_port`.
