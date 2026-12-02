package dk.sdu.timetable.requests.domain;

/**
 * Equipment a requirement needs, with quantity (relationship Needs_Equipment).
 */
public record NeedsEquipment(int requirementId, int equipmentId, int quantity) {
}
