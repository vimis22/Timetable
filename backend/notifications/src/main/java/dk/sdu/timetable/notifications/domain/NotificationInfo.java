package dk.sdu.timetable.notifications.domain;

/**
 * Input for creating a notification.
 */
public record NotificationInfo(int userId, Integer changeRequestId, Integer sessionId, String title, String message, String type) {
}
