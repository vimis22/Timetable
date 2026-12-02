/**
 * Notifications to users. Listens to domain events; other modules never call it directly.
 */
module dk.sdu.timetable.notifications {
    requires dk.sdu.timetable.api;

    opens dk.sdu.timetable.notifications.domain to com.fasterxml.jackson.databind;
    opens dk.sdu.timetable.notifications.web to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.notifications.NotificationsFeature;
}
