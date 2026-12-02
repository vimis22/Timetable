package dk.sdu.timetable.api.model;

/**
 * Basic building information shared between modules.
 */
public record BuildingRef(int id, String name, String campus) {
}
