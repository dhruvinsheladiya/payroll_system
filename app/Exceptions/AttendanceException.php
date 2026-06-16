<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown for invalid attendance actions (e.g. double clock-in, clock-out
 * without a prior clock-in). The controller surfaces the message to the user.
 */
class AttendanceException extends RuntimeException
{
}
