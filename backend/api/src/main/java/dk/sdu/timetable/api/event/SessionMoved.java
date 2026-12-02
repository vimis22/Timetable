package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A session was moved to another time or classroom. Sent by scheduling.
 */
public record SessionMoved(LocalDateTime occurredAt) implements DomainEvent {
}
