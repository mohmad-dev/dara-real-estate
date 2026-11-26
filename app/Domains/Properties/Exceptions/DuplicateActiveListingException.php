<?php

namespace App\Domains\Properties\Exceptions;

use RuntimeException;

final class DuplicateActiveListingException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Only one published active listing is allowed per property and offer type.');
    }
}
