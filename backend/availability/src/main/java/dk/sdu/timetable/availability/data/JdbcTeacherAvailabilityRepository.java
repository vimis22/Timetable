package dk.sdu.timetable.availability.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.model.WeeklySlot;
import java.time.LocalTime;
import java.util.List;

/**
 * TeacherAvailabilityRepository with plain SQL.
 */
public final class JdbcTeacherAvailabilityRepository implements TeacherAvailabilityRepository {

    private final Database db;

    public JdbcTeacherAvailabilityRepository(Database db) {
        this.db = db;
    }

    @Override
    public List<WeeklySlot> getTeacherAvailabilityByTeacherId(int teacherId) {
        return db.read(tx -> tx.list("SELECT weekday, start_time, end_time FROM teacher_availability WHERE teacher_id = ? ORDER BY weekday, start_time",
                row -> new WeeklySlot(row.getInt("weekday"), row.getObject("start_time", LocalTime.class),
                        row.getObject("end_time", LocalTime.class)), teacherId));
    }

    /** Replaces the whole week. */
    @Override
    public void updateTeacherAvailabilityByTeacherId(int teacherId, List<WeeklySlot> slots) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM teacher_availability WHERE teacher_id = ?", teacherId);
            for (WeeklySlot slot : slots) {
                tx.update("INSERT INTO teacher_availability (teacher_id, weekday, start_time, end_time) VALUES (?, ?, ?, ?)",
                        teacherId, slot.weekday(), slot.startTime(), slot.endTime());
            }
            return null;
        });
    }
}
