// Module: money. Payments, expenses and reports for ADMIN (/admin) and ARTIST + SALES (/studio). Not front desk.
const Payments = () => import('@/pages/money/PaymentsPage.vue');
const PaymentNew = () => import('@/pages/money/PaymentNewPage.vue');
const PaymentDetail = () => import('@/pages/money/PaymentDetailPage.vue');
const InvoicePrint = () => import('@/pages/money/InvoicePrintPage.vue');
const ReportPrint = () => import('@/pages/money/PaymentReportPrintPage.vue');
const Expenses = () => import('@/pages/money/ExpensesPage.vue');
const ExpensePrint = () => import('@/pages/money/ExpenseReportPrintPage.vue');
const Report1099 = () => import('@/pages/money/Report1099Page.vue');

const routes = (root) => [
    { path: 'payments', component: Payments, meta: { title: 'Payments' } },
    { path: 'payments/new', component: PaymentNew, meta: { title: 'New payment' } },
    { path: 'payments/cc-due', component: ReportPrint, props: { kind: 'cc-due' }, meta: { title: 'CC due report' } },
    { path: 'payments/report', component: ReportPrint, props: { kind: 'report' }, meta: { title: 'Payment report' } },
    { path: 'payments/:id(\\d+)', component: PaymentDetail, props: true, meta: { title: 'Payment' } },
    { path: 'payments/:id(\\d+)/invoice', component: InvoicePrint, props: true, meta: { title: 'Invoice' } },
    { path: 'expenses', component: Expenses, meta: { title: 'Expenses' } },
    { path: 'expenses/print', component: ExpensePrint, meta: { title: 'Expense report' } },
    { path: 'reports/1099', component: Report1099, meta: { title: '1099 report' } },
    // Old SPA path.
    { path: 'reports', redirect: (to) => ({ path: `${root}/reports/1099`, query: to.query }) },
];

export default {
    admin: routes('/admin'),
    studio: routes('/studio'),
};
