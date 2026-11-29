package dk.sdu.timetable.api.event;

/**
 * A scheduling conflict was found.
 */
public record ConflictDetected() implements DomainEvent {
}
