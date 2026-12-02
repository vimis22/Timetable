package dk.sdu.timetable.requests.data;

import java.util.List;
import dk.sdu.timetable.requests.domain.NeedsEquipment;

/**
 * SQL for requirement_equipment (relationship Needs_Equipment, M:N).
 */
public interface NeedsEquipmentRepository {
    void createNeedsEquipmentByRequirementIdAndEquipmentId(int requirementId, int equipmentId, int quantity);
    List<NeedsEquipment> getNeedsEquipmentByRequirementId(int requirementId);
    void deleteNeedsEquipmentByRequirementId(int requirementId);
}
