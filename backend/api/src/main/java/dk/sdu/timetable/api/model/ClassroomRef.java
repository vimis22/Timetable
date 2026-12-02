package dk.sdu.timetable.api.model;

import java.util.List;
import java.util.Map;

/**
 * Basic classroom information shared between modules. equipment = equipment name to quantity.
 */
public record ClassroomRef(int id, String roomNumber, int buildingId, String buildingName, Integer floor,
                           Integer capacity, Integer seatColumns, String description,
                           List<String> roomTypes, Map<String, Integer> equipment) {
}
