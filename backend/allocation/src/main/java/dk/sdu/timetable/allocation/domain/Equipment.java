package dk.sdu.timetable.allocation.domain;

/**
 * A piece of equipment: projector, smartboard, ...
 */
public record Equipment(int id, String name, String description, int equipmentTypeId) {
}
