// Module: appointments + calendar (admin: all artists; studio: artist, sales, front desk).
const List = () => import('@/pages/appointments/AppointmentsPage.vue');
const Detail = () => import('@/pages/appointments/AppointmentDetailPage.vue');
const Calendar = () => import('@/pages/appointments/CalendarPage.vue');

const routes = (studioAdmin) => [
    { path: 'appointments', component: List, meta: { title: 'Appointments', studioAdmin } },
    { path: 'appointments/:id(\\d+)', component: Detail, meta: { title: 'Appointment', studioAdmin } },
    { path: 'calendar', component: Calendar, meta: { title: 'Calendar', studioAdmin } },
];

export default {
    admin: routes(false),
    studio: routes(true),
};
