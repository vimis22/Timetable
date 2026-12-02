package dk.sdu.timetable.api.model;

import java.time.LocalDate;
import java.time.LocalDateTime;

/**
 * Basic semester information shared between modules.
 */
public record SemesterRef(int id, String code, String term, int year, LocalDate startDate, LocalDate endDate,
                          LocalDateTime requirementsDeadline, String scheduleStatus) {
}
