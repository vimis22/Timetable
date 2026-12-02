package dk.sdu.timetable.allocation.domain;

/**
 * Equipment use cases. Called by: Admin.
 */
public interface EquipmentService {
    EquipmentType createEquipmentType(EquipmentTypeInfo info);
    Equipment createEquipment(EquipmentInfo info);
    void deleteEquipmentById(int equipmentId);
}
