package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A scheduling conflict was found. Sent by conflicts.
 */
public record ConflictDetected(LocalDateTime occurredAt) implements DomainEvent {
}
