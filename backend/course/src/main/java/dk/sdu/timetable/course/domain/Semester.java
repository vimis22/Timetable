package dk.sdu.timetable.course.domain;

import java.time.LocalDate;
import java.time.LocalDateTime;

/**
 * A semester, e.g. Autumn-F26.
 */
public record Semester(int id, String code, String term, int year, LocalDate startDate, LocalDate endDate,
                       LocalDateTime requirementsDeadline, ScheduleStatus scheduleStatus) {
}
