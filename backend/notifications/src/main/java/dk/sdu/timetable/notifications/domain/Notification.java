package dk.sdu.timetable.notifications.domain;

import java.time.LocalDateTime;

/**
 * A notification to a user.
 */
public record Notification(int id, int userId, Integer changeRequestId, Integer sessionId, String title, String message,
                           String type, boolean read, LocalDateTime createdAt) {
}
