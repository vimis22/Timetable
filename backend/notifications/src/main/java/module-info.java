/**
 * Notifications to users.
 */
module dk.sdu.timetable.notifications {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.notifications.NotificationsFeature;
}
