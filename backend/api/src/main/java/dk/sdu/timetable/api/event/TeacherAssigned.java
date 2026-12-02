package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A teacher was assigned to a course offering. Sent by course.
 */
public record TeacherAssigned(int teacherId, int courseOfferingId, LocalDateTime occurredAt) implements DomainEvent {
}
