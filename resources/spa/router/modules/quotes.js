// Module: quotes (quotes, walk-ins, consent / medical form, artwork comments).
const Quotes = () => import('@/pages/quotes/QuotesPage.vue');
const QuoteDetail = () => import('@/pages/quotes/QuoteDetailPage.vue');
const WalkIns = () => import('@/pages/quotes/WalkInsPage.vue');
const WalkInNew = () => import('@/pages/quotes/WalkInNewPage.vue');
const MedicalForm = () => import('@/pages/quotes/MedicalFormPage.vue');
const Customers = () => import('@/pages/customers/CustomersPage.vue');
const ConsentForm = () => import('@/pages/quotes/ConsentFormPage.vue');
const ConsentLayout = () => import('@/components/quotes/ConsentLayout.vue');

const panel = (extra = {}) => [
    { path: 'quotes', component: Quotes, meta: { title: 'Quotes', ...extra } },
    { path: 'quotes/:id(\\d+)', component: QuoteDetail, props: true, meta: { title: 'Quote', ...extra } },
    { path: 'walk-ins', component: WalkIns, meta: { title: 'Walk-ins', studioAdmin: true } },
    { path: 'walk-ins/new', component: WalkInNew, meta: { title: 'New walk-in', studioAdmin: true } },
    { path: 'medical-forms/:id(\\d+)', component: MedicalForm, props: true, meta: { title: 'Medical form' } },
    // Folded like tattoome-next: archives are a filter on the list, comments a tab of Artworks.
    { path: 'quotes/archive', redirect: (to) => ({ path: to.path.replace(/\/archive$/, ''), query: { ...to.query, archived: '1' } }) },
    { path: 'walk-ins/archive', redirect: (to) => ({ path: to.path.replace(/\/archive$/, ''), query: { ...to.query, archived: '1' } }) },
    { path: 'comments', redirect: (to) => ({ path: to.path.replace(/\/comments$/, '/artworks'), query: { ...to.query, tab: 'comments' } }) },
];

// Admin › Walk-in customers: the customers list limited to walk-ins (tattoome-next CustomersList walkInsOnly).
const walkInCustomers = {
    path: 'walk-in-customers',
    component: Customers,
    props: { walkInsOnly: true },
    meta: { title: 'Walk-in customers' },
    beforeEnter: (to) => (to.query.type === 'walkin' ? true : { path: to.path, query: { ...to.query, type: 'walkin' }, replace: true }),
};

export default {
    admin: [...panel(), walkInCustomers],
    // The client profile moved to the customer page (/studio/customers/:id).
    studio: [...panel(), { path: 'clients/:id(\\d+)', redirect: (to) => `/studio/customers/${to.params.id}` }],
    top: [
        {
            path: '/consent',
            component: ConsentLayout,
            meta: { anyone: true },
            children: [
                { path: 'thanks', component: ConsentForm, props: { done: true }, meta: { title: 'Thank you', anyone: true } },
                // Old guessable links: always the "expired link, ask your artist" state.
                { path: ':userId(\\d+)/:artistId(\\d+)/:dbid(\\d+)', component: ConsentForm, props: (r) => ({ ...r.params, legacy: true }), meta: { title: 'Informed consent & medical history', anyone: true } },
                { path: ':token([A-Za-z0-9_.-]{10,})', component: ConsentForm, props: true, meta: { title: 'Informed consent & medical history', anyone: true } },
            ],
        },
    ],
};
