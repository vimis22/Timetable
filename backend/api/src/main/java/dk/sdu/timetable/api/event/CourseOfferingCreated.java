package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A course was offered in a semester. Sent by course.
 */
public record CourseOfferingCreated(int courseOfferingId, LocalDateTime occurredAt) implements DomainEvent {
}
