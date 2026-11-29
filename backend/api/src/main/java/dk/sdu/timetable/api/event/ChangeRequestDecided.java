package dk.sdu.timetable.api.event;

/**
 * An admin approved or rejected a change request.
 */
public record ChangeRequestDecided() implements DomainEvent {
}
