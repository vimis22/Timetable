package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A session was cancelled. Sent by scheduling.
 */
public record SessionCancelled(LocalDateTime occurredAt) implements DomainEvent {
}
