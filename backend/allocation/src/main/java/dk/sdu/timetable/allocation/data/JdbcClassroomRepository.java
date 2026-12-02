package dk.sdu.timetable.allocation.data;

import dk.sdu.timetable.allocation.domain.Classroom;
import dk.sdu.timetable.allocation.domain.ClassroomInfo;
import dk.sdu.timetable.allocation.domain.RoomType;
import dk.sdu.timetable.api.data.Database;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.Set;

/**
 * ClassroomRepository with plain SQL.
 */
public final class JdbcClassroomRepository implements ClassroomRepository {

    private final Database db;

    public JdbcClassroomRepository(Database db) {
        this.db = db;
    }

    @Override
    public Classroom createClassroom(ClassroomInfo info) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO classroom (building_id, room_number, floor, capacity, seat_columns, description) VALUES (?, ?, ?, ?, ?, ?)",
                info.buildingId(), info.roomNumber(), info.floor(), info.capacity(), info.seatColumns(), info.description()));
        return getClassroomById(id).orElseThrow();
    }

    @Override
    public Optional<Classroom> getClassroomById(int classroomId) {
        return db.read(tx -> tx.one("SELECT * FROM classroom WHERE classroom_id = ?", JdbcClassroomRepository::map, classroomId));
    }

    @Override
    public List<Classroom> getAllClassrooms() {
        return db.read(tx -> tx.list("SELECT * FROM classroom ORDER BY room_number", JdbcClassroomRepository::map));
    }

    @Override
    public List<Classroom> getClassroomByBuildingId(int buildingId) {
        return db.read(tx -> tx.list("SELECT * FROM classroom WHERE building_id = ? ORDER BY room_number",
                JdbcClassroomRepository::map, buildingId));
    }

    @Override
    public List<RoomType> getClassroomTypeByClassroomId(int classroomId) {
        return db.read(tx -> tx.list(
                "SELECT rt.* FROM room_type rt JOIN classroom_room_type c ON c.room_type_id = rt.room_type_id "
                        + "WHERE c.classroom_id = ? ORDER BY rt.name",
                row -> new RoomType(row.getInt("room_type_id"), row.getString("name")), classroomId));
    }

    @Override
    public Map<Integer, Integer> getContainsByClassroomId(int classroomId) {
        Map<Integer, Integer> result = new LinkedHashMap<>();
        db.read(tx -> tx.list("SELECT equipment_id, quantity FROM classroom_equipment WHERE classroom_id = ? ORDER BY equipment_id",
                row -> result.put(row.getInt("equipment_id"), row.getInt("quantity")), classroomId));
        return result;
    }

    @Override
    public void updateClassroomById(int classroomId, ClassroomInfo info) {
        db.inTransaction(tx -> tx.update(
                "UPDATE classroom SET building_id = ?, room_number = ?, floor = ?, capacity = ?, seat_columns = ?, description = ? "
                        + "WHERE classroom_id = ?",
                info.buildingId(), info.roomNumber(), info.floor(), info.capacity(), info.seatColumns(), info.description(), classroomId));
    }

    @Override
    public void updateClassroomTypeByClassroomId(int classroomId, Set<Integer> roomTypeIds) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM classroom_room_type WHERE classroom_id = ?", classroomId);
            for (int typeId : roomTypeIds) {
                tx.update("INSERT INTO classroom_room_type (classroom_id, room_type_id) VALUES (?, ?)", classroomId, typeId);
            }
            return null;
        });
    }

    @Override
    public void updateContainsByClassroomId(int classroomId, Map<Integer, Integer> quantityByEquipmentId) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM classroom_equipment WHERE classroom_id = ?", classroomId);
            for (var entry : quantityByEquipmentId.entrySet()) {
                tx.update("INSERT INTO classroom_equipment (classroom_id, equipment_id, quantity) VALUES (?, ?, ?)",
                        classroomId, entry.getKey(), entry.getValue());
            }
            return null;
        });
    }

    @Override
    public void deleteClassroomById(int classroomId) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM classroom_room_type WHERE classroom_id = ?", classroomId);
            tx.update("DELETE FROM classroom_equipment WHERE classroom_id = ?", classroomId);
            return tx.update("DELETE FROM classroom WHERE classroom_id = ?", classroomId);
        });
    }

    private static Classroom map(ResultSet row) throws SQLException {
        return new Classroom(row.getInt("classroom_id"), row.getInt("building_id"), row.getString("room_number"),
                row.getObject("floor", Integer.class), row.getObject("capacity", Integer.class),
                row.getObject("seat_columns", Integer.class), row.getString("description"));
    }
}
