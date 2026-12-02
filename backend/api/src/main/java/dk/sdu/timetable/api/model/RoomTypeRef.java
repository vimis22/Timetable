package dk.sdu.timetable.api.model;

/**
 * A room type (lecture hall, laboratory, ...), shared between modules.
 */
public record RoomTypeRef(int id, String name) {
}
