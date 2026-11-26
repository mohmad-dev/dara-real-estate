<?php

namespace App\Domains\Properties\Exceptions;

use RuntimeException;

final class StaleVersionException extends RuntimeException
{
    public function __construct(string $entity = 'record')
    {
        parent::__construct("The {$entity} was modified by another process. Reload and try again.");
    }
}
