package dk.sdu.timetable.course.domain;

import java.time.LocalDate;
import java.time.LocalDateTime;

/**
 * Input for creating or updating a semester.
 */
public record SemesterInfo(String term, int year, LocalDate startDate, LocalDate endDate, LocalDateTime requirementsDeadline) {
}
