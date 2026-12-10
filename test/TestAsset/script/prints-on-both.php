<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\script;

use function fwrite;

use const STDERR;

fwrite(STDERR, data: 'a deprecation notice');

echo "<html>A page</html>\nP-CACHE-RESULT {\"status\":200,\"cached\":true}\n";
