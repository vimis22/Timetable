package dk.sdu.timetable.api.event;

/**
 * A timetable was generated for a semester.
 */
public record ScheduleGenerated() implements DomainEvent {
}
