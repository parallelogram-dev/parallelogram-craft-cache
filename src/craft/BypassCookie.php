<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Closure;
use craft\web\Request;
use craft\web\Response;
use yii\web\Cookie;

/**
 * The cookie that makes nginx (and the plugin) skip the cache, set when
 * someone logs in and removed when they log out, so logged-in visitors never
 * get, or leave behind, a cached page.
 *
 * It's set for control panel logins too, since the same session is logged in
 * on the front end. It's a browser-session cookie while a Craft login can
 * outlast it, so a control panel request from someone signed in sets it
 * again when it's gone.
 *
 * @internal
 */
final readonly class BypassCookie
{
    /**
     * @param Closure(): ?Response $response The current web response, if there is one.
     * @param Closure(): bool  $isSecure Whether the request came over HTTPS.
     */
    public function __construct(
        private string $name,
        private Closure $response,
        private Closure $isSecure,
    ) {}

    public static function isSecure(mixed $request): bool
    {
        return $request instanceof Request && $request->getIsSecureConnection();
    }

    /**
     * Whether a request (web or console) came over HTTPS.
     */
    /**
     * Whether the request carries the cookie. Craft signs the cookies it
     * sets, and its raw cookie list leaves signed ones out, so both lists
     * count; nginx and Cloudflare only check that it's there.
     */
    public static function sentWith(Request $request, string $name): bool
    {
        return $request->getCookies()->has($name) || $request->getRawCookies()->has($name);
    }

    /**
     * The response, when it's a web one (console requests have none to set
     * cookies on).
     */
    public static function webResponse(mixed $response): ?Response
    {
        return $response instanceof Response ? $response : null;
    }

    public function remove(): void
    {
        $response = ($this->response)();

        if (null !== $response) {
            $response->getCookies()->remove($this->cookie(), removeFromBrowser: true);
        }
    }

    /**
     * Sets the cookie again for a control panel request from someone signed
     * in that arrived without it.
     *
     * @param Closure(): bool $signedIn Whether someone is signed in; only asked on control panel requests.
     */
    public function restore(mixed $request, Closure $signedIn): void
    {
        if (
            ! $request instanceof Request
            || ! $request->getIsCpRequest()
            || self::sentWith($request, $this->name)
            || ! $signedIn()
        ) {
            return;
        }

        $this->set();
    }

    public function set(): void
    {
        $response = ($this->response)();

        if (null !== $response) {
            $response->getCookies()->add($this->cookie());
        }
    }

    private function cookie(): Cookie
    {
        return new Cookie([
            'name'     => $this->name,
            'value'    => '1',
            'path'     => '/',
            'httpOnly' => true,
            'secure'   => ($this->isSecure)(),
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]);
    }
}
