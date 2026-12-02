<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

/** A walk-in payment or "Make payment" for an appointment (validated input). */
final readonly class PaymentInput
{
    public function __construct(
        public ?int $artistId,
        public ?int $appointmentId,
        public int $customerId,
        public string $design,
        public ?int $placementId,
        public float $price,
        public float $amount,
        public string $method,
        public float $tips,
        public ?string $tipMethod,
        public ?string $date,
        public ?string $notes,
        public bool $sendReceipt,
    ) {}

    /** @param array<string, mixed> $v */
    public static function from(array $v): self
    {
        return new self(
            artistId: isset($v['artistId']) ? (int) $v['artistId'] : null,
            appointmentId: isset($v['appointmentId']) ? (int) $v['appointmentId'] : null,
            customerId: (int) $v['customerId'],
            design: trim((string) $v['design']),
            placementId: isset($v['placementId']) ? (int) $v['placementId'] : null,
            price: (float) $v['price'],
            amount: (float) ($v['amount'] ?? 0),
            method: (string) $v['method'],
            tips: (float) ($v['tips'] ?? 0),
            tipMethod: isset($v['tipMethod']) && $v['tipMethod'] !== '' ? (string) $v['tipMethod'] : null,
            date: $v['date'] ?? null,
            notes: isset($v['notes']) && trim((string) $v['notes']) !== '' ? trim((string) $v['notes']) : null,
            sendReceipt: (bool) ($v['sendReceipt'] ?? true),
        );
    }
}
