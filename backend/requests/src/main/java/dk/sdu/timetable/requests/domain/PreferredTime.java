package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.model.WeeklySlot;

/**
 * One preferred time of a requirement (priority 1-3).
 */
public record PreferredTime(int id, int requirementId, int priority, WeeklySlot slot) {
}
