package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A teacher requested a change. Sent by requests.
 */
public record ChangeRequestSubmitted(LocalDateTime occurredAt) implements DomainEvent {
}
