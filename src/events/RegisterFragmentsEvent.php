<?php

declare(strict_types=1);

namespace parallelogram\cache\events;

use parallelogram\cache\dynamic\Fragment;
use yii\base\Event;

/**
 * Lets modules and plugins register the fragments the dynamic endpoint can
 * fill, keyed by name.
 *
 * @api
 */
final class RegisterFragmentsEvent extends Event
{
    /**
     * @var array<string, Fragment>
     */
    public array $fragments = [];
}
