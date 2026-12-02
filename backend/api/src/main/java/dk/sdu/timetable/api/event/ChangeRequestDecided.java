package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;
import dk.sdu.timetable.api.model.RequestStatus;

/**
 * A planner approved or rejected a change request. Sent by requests.
 */
public record ChangeRequestDecided(int changeRequestId, int teacherId, RequestStatus status, LocalDateTime occurredAt) implements DomainEvent {
}
