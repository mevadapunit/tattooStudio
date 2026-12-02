<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

/** Read-only money endpoints without their own query rules. */
final class MoneyReadRequest extends MoneyRequest {}
