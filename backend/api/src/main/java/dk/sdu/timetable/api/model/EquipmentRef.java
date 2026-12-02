package dk.sdu.timetable.api.model;

/**
 * A piece of equipment (projector, ...), shared between modules.
 */
public record EquipmentRef(int id, String name, String type) {
}
