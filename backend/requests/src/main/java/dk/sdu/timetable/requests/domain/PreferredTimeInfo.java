package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.model.WeeklySlot;

/**
 * Input for a preferred time.
 */
public record PreferredTimeInfo(int requirementId, int priority, WeeklySlot slot) {
}
