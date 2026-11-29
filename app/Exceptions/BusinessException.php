<?php

namespace App\Exceptions;

use RuntimeException;

/** A rule violation that should be shown to the user (insufficient stock, credit limit, ...). */
class BusinessException extends RuntimeException
{
}
