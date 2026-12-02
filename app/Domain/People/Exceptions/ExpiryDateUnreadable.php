<?php

declare(strict_types=1);

namespace App\Domain\People\Exceptions;

use RuntimeException;

/** The certificate's expiry date couldn't be read; the message is safe to show to the user. */
final class ExpiryDateUnreadable extends RuntimeException {}
