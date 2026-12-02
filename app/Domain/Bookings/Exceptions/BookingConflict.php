<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Exceptions;

use RuntimeException;

/** A bookings rule refused the change (answered as 409 CONFLICT with this message). */
final class BookingConflict extends RuntimeException {}
