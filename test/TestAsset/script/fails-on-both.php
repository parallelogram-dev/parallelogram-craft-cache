<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\script;

use function fwrite;

use const STDERR;

echo '<html>An error page</html>';

fwrite(STDERR, data: 'the real reason');
exit(3);
