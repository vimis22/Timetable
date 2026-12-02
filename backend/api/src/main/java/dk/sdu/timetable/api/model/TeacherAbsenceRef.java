package dk.sdu.timetable.api.model;

import java.time.LocalDateTime;

/**
 * A teacher's absence on a specific date, shared between modules.
 */
public record TeacherAbsenceRef(int id, int teacherId, LocalDateTime startAt, LocalDateTime endAt, String reason) {
}
