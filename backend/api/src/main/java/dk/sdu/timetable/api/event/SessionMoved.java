package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A session was moved to another time or classroom. Sent by scheduling.
 */
public record SessionMoved(int sessionId, int teacherId, LocalDateTime occurredAt) implements DomainEvent {
}
