package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A planner approved or rejected a change request. Sent by requests.
 */
public record ChangeRequestDecided(LocalDateTime occurredAt) implements DomainEvent {
}
