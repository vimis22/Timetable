package dk.sdu.timetable.allocation.domain;

/**
 * A classroom in a building.
 */
public record Classroom(int id, int buildingId, String roomNumber, Integer floor, Integer capacity, Integer seatColumns, String description) {
}
