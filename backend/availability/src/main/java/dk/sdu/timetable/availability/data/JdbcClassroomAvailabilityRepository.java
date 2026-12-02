package dk.sdu.timetable.availability.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.model.WeeklySlot;
import java.time.LocalTime;
import java.util.List;

/**
 * ClassroomAvailabilityRepository with plain SQL.
 */
public final class JdbcClassroomAvailabilityRepository implements ClassroomAvailabilityRepository {

    private final Database db;

    public JdbcClassroomAvailabilityRepository(Database db) {
        this.db = db;
    }

    @Override
    public List<WeeklySlot> getClassroomAvailabilityByClassroomId(int classroomId) {
        return db.read(tx -> tx.list("SELECT weekday, start_time, end_time FROM classroom_availability WHERE classroom_id = ? ORDER BY weekday, start_time",
                row -> new WeeklySlot(row.getInt("weekday"), row.getObject("start_time", LocalTime.class),
                        row.getObject("end_time", LocalTime.class)), classroomId));
    }

    /** Replaces the whole week. */
    @Override
    public void updateClassroomAvailabilityByClassroomId(int classroomId, List<WeeklySlot> slots) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM classroom_availability WHERE classroom_id = ?", classroomId);
            for (WeeklySlot slot : slots) {
                tx.update("INSERT INTO classroom_availability (classroom_id, weekday, start_time, end_time) VALUES (?, ?, ?, ?)",
                        classroomId, slot.weekday(), slot.startTime(), slot.endTime());
            }
            return null;
        });
    }
}
