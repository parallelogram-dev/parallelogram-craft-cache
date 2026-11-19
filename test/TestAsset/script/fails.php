<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\script;

use function fwrite;
use function implode;

use const STDERR;

/** @var list<string> $argv PHP's command-line arguments, which are always strings. */
fwrite(STDERR, 'Boom: ' . implode(' ', [$argv[1] ?? '', $argv[2] ?? '']));
exit(3);
