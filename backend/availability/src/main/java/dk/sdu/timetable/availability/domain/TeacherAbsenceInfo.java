package dk.sdu.timetable.availability.domain;

import java.time.LocalDateTime;

/**
 * Input for registering a teacher absence.
 */
public record TeacherAbsenceInfo(int teacherId, LocalDateTime startAt, LocalDateTime endAt, String reason) {
}
