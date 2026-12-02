// Module: notifications. One page, mounted in every panel.
const Notifications = () => import('@/pages/notifications/NotificationsPage.vue');
const meta = { title: 'Notifications', studioAdmin: true };

export default {
    admin: [{ path: 'notifications', component: Notifications, meta }],
    studio: [{ path: 'notifications', component: Notifications, meta }],
    account: [{ path: 'notifications', component: Notifications, meta }],
};
