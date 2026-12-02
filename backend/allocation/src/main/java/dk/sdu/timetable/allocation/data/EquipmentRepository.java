package dk.sdu.timetable.allocation.data;

import java.util.List;
import dk.sdu.timetable.allocation.domain.Equipment;
import dk.sdu.timetable.allocation.domain.EquipmentInfo;
import dk.sdu.timetable.allocation.domain.EquipmentType;
import dk.sdu.timetable.allocation.domain.EquipmentTypeInfo;

/**
 * SQL for equipment and equipment_type.
 */
public interface EquipmentRepository {
    Equipment createEquipment(EquipmentInfo info);
    EquipmentType createEquipmentType(EquipmentTypeInfo info);
    List<Equipment> getAllEquipment();
    List<EquipmentType> getAllEquipmentTypes();
    void deleteEquipmentById(int equipmentId);
}
