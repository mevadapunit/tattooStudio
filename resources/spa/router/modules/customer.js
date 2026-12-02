// Module: customer. The customer portal under /account, plus the public /paid page.
const AppointmentCancelPage = () => import('@/pages/customer/AppointmentCancelPage.vue');
const AppointmentConfirmPage = () => import('@/pages/customer/AppointmentConfirmPage.vue');
const AppointmentDepositPage = () => import('@/pages/customer/AppointmentDepositPage.vue');
const AppointmentDetailPage = () => import('@/pages/customer/AppointmentDetailPage.vue');
const AppointmentReschedulePage = () => import('@/pages/customer/AppointmentReschedulePage.vue');
const AppointmentsPage = () => import('@/pages/customer/AppointmentsPage.vue');
const ArtistDetailPage = () => import('@/pages/customer/ArtistDetailPage.vue');
const ArtistsPage = () => import('@/pages/customer/ArtistsPage.vue');
const InvoiceDownloadPage = () => import('@/pages/customer/InvoiceDownloadPage.vue');
const InvoicesPage = () => import('@/pages/customer/InvoicesPage.vue');
const PaidPage = () => import('@/pages/customer/PaidPage.vue');
const ProfilePage = () => import('@/pages/customer/ProfilePage.vue');
const QuoteBookPage = () => import('@/pages/customer/QuoteBookPage.vue');
const QuoteDetailPage = () => import('@/pages/customer/QuoteDetailPage.vue');
const QuoteNewPage = () => import('@/pages/customer/QuoteNewPage.vue');
const QuotesPage = () => import('@/pages/customer/QuotesPage.vue');
const SiteLayout = () => import('@/components/public/SiteLayout.vue');

export default {
    top: [
        {
            path: '/paid',
            component: SiteLayout,
            meta: { anyone: true },
            children: [{ path: '', component: PaidPage, meta: { anyone: true, title: 'Payment' } }],
        },
    ],
    account: [
        { path: 'profile', component: ProfilePage, meta: { title: 'My profile' } },
        { path: 'artists', component: ArtistsPage, meta: { title: 'Find an artist' } },
        { path: 'artists/:id', component: ArtistDetailPage, props: true, meta: { title: 'Artist' } },
        { path: 'quotes', component: QuotesPage, meta: { title: 'My quotes' } },
        { path: 'quotes/new', component: QuoteNewPage, meta: { title: 'Request a quote' } },
        { path: 'quotes/:id', component: QuoteDetailPage, props: true, meta: { title: 'Quote' } },
        { path: 'quotes/:id/book', component: QuoteBookPage, props: true, meta: { title: 'Book appointment' } },
        { path: 'appointments', component: AppointmentsPage, meta: { title: 'Appointments' } },
        { path: 'appointments/:id', component: AppointmentDetailPage, props: true, meta: { title: 'Appointment' } },
        { path: 'appointments/:id/deposit', component: AppointmentDepositPage, props: true, meta: { title: 'Pay deposit' } },
        { path: 'appointments/:id/reschedule', component: AppointmentReschedulePage, props: true, meta: { title: 'Reschedule appointment' } },
        { path: 'appointments/:id/cancel', component: AppointmentCancelPage, props: true, meta: { title: 'Cancel appointment' } },
        { path: 'appointments/:id/confirm', component: AppointmentConfirmPage, props: true, meta: { title: 'Confirm appointment' } },
        { path: 'invoices', component: InvoicesPage, meta: { title: 'Invoices' } },
        // Old "download invoice" email links land here: start the PDF, then show the list.
        { path: 'invoices/:id', component: InvoiceDownloadPage, props: true, meta: { title: 'Invoice' } },
    ],
};
