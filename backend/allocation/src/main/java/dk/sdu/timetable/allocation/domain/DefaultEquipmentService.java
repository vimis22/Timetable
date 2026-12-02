package dk.sdu.timetable.allocation.domain;

import dk.sdu.timetable.allocation.data.EquipmentRepository;
import dk.sdu.timetable.api.http.HttpException;

/**
 * Equipment rules.
 */
public final class DefaultEquipmentService implements EquipmentService {

    private final EquipmentRepository equipment;

    public DefaultEquipmentService(EquipmentRepository equipment) {
        this.equipment = equipment;
    }

    @Override
    public EquipmentType createEquipmentType(EquipmentTypeInfo info) {
        if (info.name() == null || info.name().isBlank()) throw HttpException.badRequest("The equipment type needs a name.");
        return equipment.createEquipmentType(info);
    }

    @Override
    public Equipment createEquipment(EquipmentInfo info) {
        if (info.name() == null || info.name().isBlank()) throw HttpException.badRequest("The equipment needs a name.");
        boolean exists = equipment.getAllEquipment().stream().anyMatch(e -> e.name().equalsIgnoreCase(info.name().trim()));
        if (exists) throw HttpException.conflict(info.name() + " already exists.");
        return equipment.createEquipment(info);
    }

    @Override
    public void deleteEquipmentById(int equipmentId) {
        equipment.deleteEquipmentById(equipmentId);
    }
}
