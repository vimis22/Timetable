package dk.sdu.timetable.requests.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.requests.domain.NeedsEquipment;
import java.util.List;

/**
 * NeedsEquipmentRepository with plain SQL.
 */
public final class JdbcNeedsEquipmentRepository implements NeedsEquipmentRepository {

    private final Database db;

    public JdbcNeedsEquipmentRepository(Database db) {
        this.db = db;
    }

    @Override
    public void createNeedsEquipmentByRequirementIdAndEquipmentId(int requirementId, int equipmentId, int quantity) {
        db.inTransaction(tx -> tx.update("INSERT INTO requirement_equipment (requirement_id, equipment_id, quantity) VALUES (?, ?, ?)",
                requirementId, equipmentId, quantity));
    }

    @Override
    public List<NeedsEquipment> getNeedsEquipmentByRequirementId(int requirementId) {
        return db.read(tx -> tx.list("SELECT * FROM requirement_equipment WHERE requirement_id = ? ORDER BY equipment_id",
                row -> new NeedsEquipment(row.getInt("requirement_id"), row.getInt("equipment_id"), row.getInt("quantity")),
                requirementId));
    }

    @Override
    public void deleteNeedsEquipmentByRequirementId(int requirementId) {
        db.inTransaction(tx -> tx.update("DELETE FROM requirement_equipment WHERE requirement_id = ?", requirementId));
    }
}
