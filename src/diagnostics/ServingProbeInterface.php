<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * Requests a URL over HTTP, as a visitor would.
 *
 * @api
 */
interface ServingProbeInterface
{
    /**
     * @param string|null $cookie A cookie name to send, such as the bypass cookie.
     *
     * @return ProbeResponse|null Null when the URL couldn't be reached.
     */
    public function probe(string $url, ?string $cookie = null): ?ProbeResponse;
}
