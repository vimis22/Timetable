package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.model.WeeklySlot;

/**
 * One requested new time of a change request (priority 1-3).
 */
public record RequestedTime(int id, int changeRequestId, int priority, WeeklySlot slot) {
}
