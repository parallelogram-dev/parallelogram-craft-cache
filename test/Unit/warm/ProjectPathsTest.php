<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\warm;

use JsonException;
use parallelogram\cache\warm\ProjectPaths;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ProjectPaths::class)]
#[Group('unit')]
final class ProjectPathsTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function invalidArguments(): array
    {
        return [
            'not JSON'          => ['{'],
            'not an object'     => ['"https://example.test/"'],
            'a missing path'    => ['{"url":"https://example.test/","root":"/p","webRoot":"/p/web"}'],
            'a value not text'  => ['{"url":"https://example.test/","root":"/p","webRoot":"/p/web","pathParam":1}'],
            'an empty argument' => [''],
        ];
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function readsBackTheArgumentItWrites(): void
    {
        $paths = new ProjectPaths(
            root: '/project',
            webRoot: '/project/web',
            pathParam: 'p',
        );

        static::assertEquals(
            ['https://example.test/a/b', $paths],
            ProjectPaths::fromArgument($paths->argument(
                'https://example.test/a/b',
            )),
        );
    }

    #[Test]
    #[DataProvider('invalidArguments')]
    public function rejectsAnArgumentWithoutEverythingItNeeds(string $json): void
    {
        static::assertNull(ProjectPaths::fromArgument($json));
    }
}
