package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A session was cancelled. Sent by scheduling.
 */
public record SessionCancelled(int sessionId, int teacherId, LocalDateTime occurredAt) implements DomainEvent {
}
