package dk.sdu.timetable.systemlog.domain;

/**
 * Input for creating a log entry. userId is null for actions done by the system.
 */
public record LogEntryInfo(Integer userId, String action, String entityType, Integer entityId, String details) {
}
