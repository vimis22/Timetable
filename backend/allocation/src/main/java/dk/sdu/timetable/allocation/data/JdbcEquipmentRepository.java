package dk.sdu.timetable.allocation.data;

import dk.sdu.timetable.allocation.domain.Equipment;
import dk.sdu.timetable.allocation.domain.EquipmentInfo;
import dk.sdu.timetable.allocation.domain.EquipmentType;
import dk.sdu.timetable.allocation.domain.EquipmentTypeInfo;
import dk.sdu.timetable.api.data.Database;
import java.util.List;

/**
 * EquipmentRepository with plain SQL.
 */
public final class JdbcEquipmentRepository implements EquipmentRepository {

    private final Database db;

    public JdbcEquipmentRepository(Database db) {
        this.db = db;
    }

    @Override
    public Equipment createEquipment(EquipmentInfo info) {
        int id = db.inTransaction(tx -> tx.insert("INSERT INTO equipment (name, description, equipment_type_id) VALUES (?, ?, ?)",
                info.name(), info.description(), info.equipmentTypeId()));
        return new Equipment(id, info.name(), info.description(), info.equipmentTypeId());
    }

    @Override
    public EquipmentType createEquipmentType(EquipmentTypeInfo info) {
        int id = db.inTransaction(tx -> tx.insert("INSERT INTO equipment_type (name) VALUES (?)", info.name()));
        return new EquipmentType(id, info.name());
    }

    @Override
    public List<Equipment> getAllEquipment() {
        return db.read(tx -> tx.list("SELECT * FROM equipment ORDER BY name", row -> new Equipment(row.getInt("equipment_id"),
                row.getString("name"), row.getString("description"), row.getInt("equipment_type_id"))));
    }

    @Override
    public List<EquipmentType> getAllEquipmentTypes() {
        return db.read(tx -> tx.list("SELECT * FROM equipment_type ORDER BY name",
                row -> new EquipmentType(row.getInt("equipment_type_id"), row.getString("name"))));
    }

    @Override
    public void deleteEquipmentById(int equipmentId) {
        db.inTransaction(tx -> tx.update("DELETE FROM equipment WHERE equipment_id = ?", equipmentId));
    }
}
