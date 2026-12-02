package dk.sdu.timetable.availability.domain;

import java.time.LocalDateTime;

/**
 * A teacher's absence on a specific date.
 */
public record TeacherAbsence(int id, int teacherId, LocalDateTime startAt, LocalDateTime endAt, String reason) {
}
