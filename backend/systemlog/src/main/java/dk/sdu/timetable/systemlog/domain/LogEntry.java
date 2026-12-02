package dk.sdu.timetable.systemlog.domain;

import java.time.LocalDateTime;

/**
 * One entry in the log (who did what, when).
 */
public record LogEntry(int id, Integer userId, String action, String entityType, Integer entityId,
                       String details, LocalDateTime createdAt) {
}
