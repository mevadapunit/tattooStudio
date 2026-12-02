export const TONE_CLASS = {
    neutral: 'bg-muted text-muted-foreground ring-border',
    info: 'bg-primary-soft text-primary ring-primary/15',
    success: 'bg-success-soft text-[oklch(0.48_0.09_168)] ring-success/20 dark:text-success',
    warning: 'bg-warning-soft text-[oklch(0.5_0.12_75)] ring-warning/25 dark:text-warning',
    danger: 'bg-danger-soft text-danger ring-danger/15',
    accent: 'bg-accent-soft text-[oklch(0.55_0.15_50)] ring-accent/20 dark:text-accent',
};

/**
 * Appointment / quote / subscription statuses → [label, tone]. Laravel stores appointment
 * statuses in UPPER_SNAKE and quote statuses in PascalCase; both are listed.
 */
export const STATUS = {
    BOOKED_DEPOSIT_REQUIRED: ['Held · deposit due', 'warning'],
    DEPOSIT_SUBMITTED: ['Deposit sent', 'info'],
    DEPOSIT_VERIFICATION_FAILED: ['Deposit failed', 'danger'],
    DEPOSIT_VERIFIED: ['Booked · deposit paid', 'success'],
    BOOKED_NO_DEPOSIT: ['Booked', 'info'],
    CONFIRMED: ['Confirmed', 'success'],
    RESCHEDULE_REQUESTED: ['Reschedule requested', 'warning'],
    RESCHEDULED: ['Rescheduled', 'info'],
    CANCELLATION_REQUESTED: ['Cancel requested', 'warning'],
    CANCELLED: ['Cancelled', 'neutral'],
    REFUND_INITIATED: ['Refund started', 'accent'],
    REFUND_COMPLETED: ['Refunded', 'neutral'],
    Requested: ['Requested', 'info'],
    PriceProposed: ['Price proposed', 'accent'],
    DiscountOffered: ['Discount offered', 'accent'],
    AppointmentBooked: ['Booked', 'success'],
    Active: ['Active', 'success'],
    Paid: ['Paid', 'success'],
    Renew: ['Renewed', 'success'],
    Limited: ['Limited Access', 'warning'],
    Expired: ['Expired', 'neutral'],
    Cancelled: ['Cancelled', 'neutral'],
    'Processing Payment': ['Processing', 'info'],
};
export const statusTone = (s) => STATUS[s]?.[1] ?? 'neutral';
