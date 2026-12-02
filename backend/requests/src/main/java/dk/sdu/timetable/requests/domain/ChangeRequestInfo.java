package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.model.WeeklySlot;
import java.util.List;

/**
 * Input for a change request.
 */
public record ChangeRequestInfo(int requirementId, int teacherId, ChangeRequestType requestType, String reason, List<WeeklySlot> requestedTimes) {
}
