package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * A teacher registered an absence. Sent by availability.
 */
public record TeacherAbsenceRegistered(int teacherAbsenceId, int teacherId, LocalDateTime occurredAt) implements DomainEvent {
}
