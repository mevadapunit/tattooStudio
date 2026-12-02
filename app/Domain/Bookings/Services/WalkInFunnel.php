<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Services;

use App\Domain\Bookings\DTOs\FunnelFacts;

/**
 * The walk-in journey (tattoome-next walkInFunnel): each stage done / current / upcoming /
 * skipped, plus "step n of 8" for the progress bar on the walk-ins list.
 */
final class WalkInFunnel
{
    private const STEPS = [
        'form' => 'Consent form',
        'tattoo' => 'Tattoo & price',
        'booking' => 'Book a time',
        'payment' => 'Take payment',
        'done' => 'Tattoo finished',
        'aftercare' => 'Aftercare',
        'review' => 'Review',
        'customer' => 'Save as customer',
    ];

    /** @return array{steps: list<array{key: string, label: string, state: string}>, current: ?string, step: int, total: int, complete: bool, label: string} */
    public function for(FunnelFacts $f): array
    {
        $doneBy = [
            'form' => $f->formSigned,
            'tattoo' => $f->hasTattoo,
            'booking' => $f->booked ?: ($f->sameDay ? 'skipped' : false),
            'payment' => $f->paidFull,
            'done' => $f->done,
            'aftercare' => $f->aftercare ?: ($f->done && $f->paidFull && ! $f->canEmail ? 'skipped' : false),
            'review' => $f->review && $f->review !== 'no_email' ? true : ($f->done ? 'skipped' : false),
            'customer' => $f->converted,
        ];
        $current = null;
        $steps = [];
        foreach (self::STEPS as $key => $label) {
            $d = $doneBy[$key];
            $state = $d === 'skipped' ? 'skipped' : ($d ? 'done' : ($current ? 'upcoming' : 'current'));
            if ($state === 'current') {
                $current = $key;
            }
            if ($key === 'review') {
                $label = $f->review === 'reviewed' ? 'Review received' : (in_array($f->review, ['waiting', 'expired'], true) ? 'Review requested' : $label);
            }
            $steps[] = ['key' => $key, 'label' => $label, 'state' => $state];
        }
        $keys = array_keys(self::STEPS);
        $index = $current ? (int) array_search($current, $keys, true) : count($keys);

        return [
            'steps' => $steps,
            'current' => $current,
            'step' => min($index + 1, count($keys)),
            'total' => count($keys),
            'complete' => $current === null,
            'label' => $current ? self::STEPS[$current] : 'All steps done',
        ];
    }
}
