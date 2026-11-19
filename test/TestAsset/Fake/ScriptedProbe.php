<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\diagnostics\ProbeResponse;
use parallelogram\cache\diagnostics\ServingProbeInterface;

/**
 * Answers the diagnostics page's requests with set responses, one for a
 * plain visitor and one for a visitor with a cookie, and remembers the URLs
 * it was asked for.
 *
 * @internal
 */
final class ScriptedProbe implements ServingProbeInterface
{
    /**
     * @var list<string>
     */
    public array $urls = [];

    public function __construct(
        private readonly ?ProbeResponse $plain = null,
        private readonly ?ProbeResponse $withCookie = null,
    ) {}

    #[Override]
    public function probe(string $url, ?string $cookie = null): ?ProbeResponse
    {
        $this->urls[] = $url;

        return null === $cookie ? $this->plain : $this->withCookie;
    }
}
