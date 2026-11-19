<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

use JsonException;

use function is_array;
use function is_string;
use function json_decode;
use function json_encode;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * Where the Craft project lives, which the render script needs to boot it
 * for a URL: its root (holding bootstrap.php or vendor/), its web root
 * (holding index.php) and Craft's `pathParam` setting.
 *
 * The render script receives them, with the URL, as one JSON argument.
 *
 * @api
 */
final readonly class ProjectPaths
{
    public function __construct(
        public string $root,
        public string $webRoot,
        public string $pathParam,
    ) {}

    /**
     * The URL and paths from the script's argument, or null when it isn't
     * one.
     *
     * @return array{string, self}|null
     */
    public static function fromArgument(string $json): ?array
    {
        try {
            /** @var mixed $data */
            $data = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (
            ! is_array($data)
            || ! is_string($data['url'] ?? null)
            || ! is_string($data['root'] ?? null)
            || ! is_string($data['webRoot'] ?? null)
            || ! is_string($data['pathParam'] ?? null)
        ) {
            return null;
        }

        return [$data['url'], new self($data['root'], $data['webRoot'], $data['pathParam'])];
    }

    /**
     * @throws JsonException
     */
    public function argument(string $url): string
    {
        return json_encode(
            ['url' => $url, 'root' => $this->root, 'webRoot' => $this->webRoot, 'pathParam' => $this->pathParam],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
        );
    }
}
