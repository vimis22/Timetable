package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * Scheduling conflicts were found. Sent by conflicts.
 */
public record ConflictDetected(String semesterCode, int count, LocalDateTime occurredAt) implements DomainEvent {
}
