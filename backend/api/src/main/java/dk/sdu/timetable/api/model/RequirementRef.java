package dk.sdu.timetable.api.model;

import java.util.List;
import java.util.Map;

/**
 * A teacher's requirement, shared between modules. preferredTimes are in priority order; equipment = equipment id to quantity.
 */
public record RequirementRef(int id, int teacherId, int courseOfferingId, int courseTypeId, Integer roomTypeId,
                             Integer buildingId, Integer minimumCapacity, Integer seatColumns,
                             List<WeeklySlot> preferredTimes, Map<Integer, Integer> equipment) {
}
