package dk.sdu.timetable.scheduling.domain;

import java.time.LocalDate;
import java.time.LocalTime;

/**
 * The weekly pattern the planner lays out for a semester (weekday 1 = Monday).
 */
public record SessionSeries(int id, int courseOfferingId, int courseTypeId, int classroomId, int teacherId, Integer plannerId,
                            int weekday, LocalTime startTime, LocalTime endTime, LocalDate validFrom, LocalDate validTo) {
}
