/** Customer reviews (tattoome-next shared/schemas/bookings.ts). */

/** Word under each star (index = stars). */
export const RATING_LABEL = ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'];

/** Days a review link stays open. */
export const REVIEW_LINK_DAYS = 30;

export const REVIEW_STATUS = {
    waiting: { label: 'Waiting', tone: 'warning' },
    reviewed: { label: 'Reviewed', tone: 'success' },
    expired: { label: 'Expired', tone: 'neutral' },
    no_email: { label: 'No email', tone: 'neutral' },
};

export const REVIEW_TABS = [
    { value: 'all', label: 'All' },
    { value: 'reviewed', label: 'Reviewed' },
    { value: 'waiting', label: 'Waiting' },
    { value: 'expired', label: 'Expired' },
    { value: 'no_email', label: 'No email' },
];

/** "2026-10-29" → Date at local midnight (calendar day, no zone shift). */
export const dayDate = (d) => {
    const [y, m, day] = String(d ?? '').slice(0, 10).split('-').map(Number);
    return y ? new Date(y, m - 1, day) : null;
};
