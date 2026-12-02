package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.model.WeeklySlot;

/**
 * Input for a requested time.
 */
public record RequestedTimeInfo(int changeRequestId, int priority, WeeklySlot slot) {
}
