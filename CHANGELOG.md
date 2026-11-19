# Changelog

## 0.1.0 - Unreleased

### Added

- Front-end `GET` pages that return `200` with HTML are stored as static files under `cache/p-cache/{scheme}/{host}/{path}/`, written atomically and stamped with the build.
- Each page records the cache tags it used while rendering. That includes those Craft collects for elements, element queries and replayed `{% cache %}` blocks, and those other Parallelogram plugins add through craft-kit.
- Saving an element purges the pages carrying its tags. A global set save or `p::all` purges everything, and `p::site:{id}` purges one site. `EVENT_AFTER_PURGE` lists the URLs that went.
- Query strings:
  - ignored tracking parameters still get the page's file
  - allowlisted parameters get their own variant, served by PHP
  - anything else isn't cached
- Included and excluded URI patterns, written as Blitz writes them.
- A `p-cache-bypass` cookie, set on login and cleared on logout, which skips the cache.
- The `p-cache/nginx` command prints the include that serves cached pages without PHP. By default it sets `$cache_path` for a shared Craft include; `--standalone` prints its own `location /` instead.
- The `p-cache/deploy` command purges everything when the build stamp changes.
- Turning caching off, disabling the plugin or uninstalling it deletes the cache.
