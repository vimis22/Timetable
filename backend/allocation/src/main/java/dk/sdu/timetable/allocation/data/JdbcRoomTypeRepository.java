package dk.sdu.timetable.allocation.data;

import dk.sdu.timetable.allocation.domain.RoomType;
import dk.sdu.timetable.allocation.domain.RoomTypeInfo;
import dk.sdu.timetable.api.data.Database;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Set;

/**
 * RoomTypeRepository with plain SQL.
 */
public final class JdbcRoomTypeRepository implements RoomTypeRepository {

    private final Database db;

    public JdbcRoomTypeRepository(Database db) {
        this.db = db;
    }

    @Override
    public RoomType createRoomType(RoomTypeInfo info) {
        int id = db.inTransaction(tx -> tx.insert("INSERT INTO room_type (name) VALUES (?)", info.name()));
        return new RoomType(id, info.name());
    }

    @Override
    public List<RoomType> getAllRoomTypes() {
        return db.read(tx -> tx.list("SELECT * FROM room_type ORDER BY name", JdbcRoomTypeRepository::map));
    }

    @Override
    public List<RoomType> getSuitableRoomByCourseTypeId(int courseTypeId) {
        return db.read(tx -> tx.list(
                "SELECT rt.* FROM room_type rt JOIN suitable_room s ON s.room_type_id = rt.room_type_id WHERE s.course_type_id = ?",
                JdbcRoomTypeRepository::map, courseTypeId));
    }

    @Override
    public boolean existsSuitableRoomByRoomTypeIdAndCourseTypeId(int roomTypeId, int courseTypeId) {
        return db.read(tx -> tx.one("SELECT 1 FROM suitable_room WHERE room_type_id = ? AND course_type_id = ?",
                row -> 1, roomTypeId, courseTypeId)).isPresent();
    }

    @Override
    public void updateSuitableRoomByCourseTypeId(int courseTypeId, Set<Integer> roomTypeIds) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM suitable_room WHERE course_type_id = ?", courseTypeId);
            for (int typeId : roomTypeIds) {
                tx.update("INSERT INTO suitable_room (course_type_id, room_type_id) VALUES (?, ?)", courseTypeId, typeId);
            }
            return null;
        });
    }

    @Override
    public void deleteRoomTypeById(int roomTypeId) {
        db.inTransaction(tx -> tx.update("DELETE FROM room_type WHERE room_type_id = ?", roomTypeId));
    }

    private static RoomType map(ResultSet row) throws SQLException {
        return new RoomType(row.getInt("room_type_id"), row.getString("name"));
    }
}
