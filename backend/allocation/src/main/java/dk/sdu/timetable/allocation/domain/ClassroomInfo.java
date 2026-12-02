package dk.sdu.timetable.allocation.domain;

/**
 * Input for creating or updating a classroom.
 */
public record ClassroomInfo(int buildingId, String roomNumber, Integer floor, Integer capacity, Integer seatColumns, String description) {
}
