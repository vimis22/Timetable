package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A teacher submitted course requirements. Sent by requests.
 */
public record RequirementsSubmitted(LocalDateTime occurredAt) implements DomainEvent {
}
