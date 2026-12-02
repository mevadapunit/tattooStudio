// Module: customer. Where the customer is in "idea → price → time → deposit → booked" (reference booking-journey).

const PAID = ['DEPOSIT_VERIFIED', 'CONFIRMED', 'RESCHEDULED', 'BOOKED_NO_DEPOSIT', 'RESCHEDULE_REQUESTED'];

/** Journey for an appointment (deposit and confirmation states). */
export function apptJourney(a, artist = 'the artist') {
    const noDeposit = !(a.deposit > 0);
    if (a.heldExpired) return { step: 'deposit', problem: true, hint: `This held time passed without a deposit, so it wasn't booked. Contact ${artist} or request a new quote.` };
    if (a.status === 'DEPOSIT_VERIFICATION_FAILED') return { step: 'deposit', problem: true, hint: `${artist} couldn't find your payment. Please check it and send it again.` };
    if (a.canPay) return { step: 'deposit', hint: 'Your time is held, but not booked yet. Pay the deposit to book it.' };
    if (a.status === 'DEPOSIT_SUBMITTED') return { step: 'deposit', hint: `Payment sent. ${artist} is checking it, usually within a day; then you're booked. We'll email you.` };
    if (a.status && PAID.includes(a.status)) return { step: 'booked', done: true, noDeposit, hint: "You're booked! We'll remind you before your tattoo day." };
    return { step: 'time', noDeposit, hint: 'Pick a day and time that works for you.' };
}

/** Journey for a quote (before and after booking). */
export function quoteJourney(q, artist = 'the artist') {
    if (q.appointment) return apptJourney({ status: q.appointment.status, deposit: q.deposit, canPay: q.appointment.status === 'BOOKED_DEPOSIT_REQUIRED' }, artist);
    if (q.status === 'REQUESTED') return { step: 'price', hint: `${artist} is looking at your idea and will send you a price. We'll email you.` };
    if (q.status === 'PRICE_PROPOSED' || q.status === 'DISCOUNT_OFFERED') return { step: 'time', noDeposit: !(q.deposit > 0), hint: 'Your price is ready! Pick a day and time to book.' };
    return { step: 'describe', problem: true, hint: 'This request was closed. You can send a new one to the artist.' };
}
