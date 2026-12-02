package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * The schedule of a semester was published. Sent by scheduling.
 */
public record SchedulePublished(LocalDateTime occurredAt) implements DomainEvent {
}
