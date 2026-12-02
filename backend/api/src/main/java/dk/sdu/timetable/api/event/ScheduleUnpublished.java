package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * The schedule of a semester was taken back to draft. Sent by scheduling.
 */
public record ScheduleUnpublished(String semesterCode, LocalDateTime occurredAt) implements DomainEvent {
}
