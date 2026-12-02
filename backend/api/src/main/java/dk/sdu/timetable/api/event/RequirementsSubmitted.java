package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A teacher submitted course requirements. Sent by requests.
 */
public record RequirementsSubmitted(int requirementId, int teacherId, int courseOfferingId, LocalDateTime occurredAt) implements DomainEvent {
}
