package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.model.WeeklySlot;
import java.util.List;
import java.util.Map;

/**
 * Input for creating a requirement. equipment = equipment id to quantity.
 */
public record RequirementInfo(int teacherId, int courseOfferingId, int courseTypeId, Integer roomTypeId, Integer buildingId,
                              Integer minimumCapacity, Integer seatColumns, String specialRequirements,
                              List<WeeklySlot> preferredTimes, Map<Integer, Integer> equipment) {
}
