package dk.sdu.timetable.api.model;

import java.time.LocalTime;

/**
 * A weekday (1 = Monday ... 7 = Sunday) with a start and end time, flexible to the minute.
 */
public record WeeklySlot(int weekday, LocalTime startTime, LocalTime endTime) {
}
