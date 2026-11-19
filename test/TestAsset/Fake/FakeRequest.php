<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use craft\web\Request;
use Override;
use yii\web\CookieCollection;

/**
 * A Craft web request with fixed facts, for the parts of a request that
 * caching reads. It skips Craft's own set-up, which reads the real
 * server variables.
 *
 * @internal
 */
final class FakeRequest extends Request
{
    /**
     * Yes-or-no facts: `action`, `console`, `hadToken`, `preview`, `secure`
     * and `site`.
     *
     * @var array<string, bool>
     */
    public array $flags = [];

    public ?CookieCollection $fakeCookies = null;

    public string $fakeHost = 'Example.test';

    public string $fakeMethod = 'GET';

    public string $fakePath = 'news';

    public int $fakePort = 443;

    public ?string $fakePreviewParam = null;

    /**
     * @var array<array-key, mixed>
     */
    public array $fakeQuery = [];

    #[Override]
    public function getCookies(): CookieCollection
    {
        return $this->fakeCookies ?? new CookieCollection([], ['readOnly' => true]);
    }

    #[Override]
    public function getHadToken(): bool
    {
        return $this->flags['hadToken'] ?? false;
    }

    #[Override]
    public function getHostName(): string
    {
        return $this->fakeHost;
    }

    #[Override]
    public function getIsActionRequest(): bool
    {
        return $this->flags['action'] ?? false;
    }

    #[Override]
    public function getIsConsoleRequest(): bool
    {
        return $this->flags['console'] ?? false;
    }

    #[Override]
    public function getIsPreview(): bool
    {
        return $this->flags['preview'] ?? false;
    }

    #[Override]
    public function getIsSecureConnection(): bool
    {
        return $this->flags['secure'] ?? true;
    }

    #[Override]
    public function getIsSiteRequest(): bool
    {
        return $this->flags['site'] ?? true;
    }

    #[Override]
    public function getMethod(): string
    {
        return $this->fakeMethod;
    }

    #[Override]
    public function getPathInfo(bool $returnRealPathInfo = false): string
    {
        return $this->fakePath;
    }

    #[Override]
    public function getPort(): int
    {
        return $this->fakePort;
    }

    #[Override]
    public function getPreviewParam(): ?string
    {
        return $this->fakePreviewParam;
    }

    /**
     * @return array<array-key, mixed>
     */
    #[Override]
    public function getQueryParamsWithoutPath(): array
    {
        return $this->fakeQuery;
    }

    #[Override]
    public function init(): void {}
}
