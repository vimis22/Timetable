package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A teacher requested a change. Sent by requests.
 */
public record ChangeRequestSubmitted(int changeRequestId, int teacherId, LocalDateTime occurredAt) implements DomainEvent {
}
