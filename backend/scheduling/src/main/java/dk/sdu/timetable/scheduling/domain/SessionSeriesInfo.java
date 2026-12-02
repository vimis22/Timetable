package dk.sdu.timetable.scheduling.domain;

import java.time.LocalDate;
import java.time.LocalTime;

/**
 * Input for creating or updating a session series.
 */
public record SessionSeriesInfo(int courseOfferingId, int courseTypeId, int classroomId, int teacherId, Integer plannerId,
                                int weekday, LocalTime startTime, LocalTime endTime, LocalDate validFrom, LocalDate validTo) {
}
