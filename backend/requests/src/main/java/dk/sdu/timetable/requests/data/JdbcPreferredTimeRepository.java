package dk.sdu.timetable.requests.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.model.WeeklySlot;
import dk.sdu.timetable.requests.domain.PreferredTime;
import dk.sdu.timetable.requests.domain.PreferredTimeInfo;
import java.time.LocalTime;
import java.util.List;

/**
 * PreferredTimeRepository with plain SQL.
 */
public final class JdbcPreferredTimeRepository implements PreferredTimeRepository {

    private final Database db;

    public JdbcPreferredTimeRepository(Database db) {
        this.db = db;
    }

    @Override
    public PreferredTime createPreferredTime(PreferredTimeInfo info) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO preferred_time (requirement_id, priority, weekday, start_time, end_time) VALUES (?, ?, ?, ?, ?)",
                info.requirementId(), info.priority(), info.slot().weekday(), info.slot().startTime(), info.slot().endTime()));
        return new PreferredTime(id, info.requirementId(), info.priority(), info.slot());
    }

    @Override
    public List<PreferredTime> getPreferredTimeByRequirementId(int requirementId) {
        return db.read(tx -> tx.list("SELECT * FROM preferred_time WHERE requirement_id = ? ORDER BY priority",
                row -> new PreferredTime(row.getInt("preferred_time_id"), row.getInt("requirement_id"), row.getInt("priority"),
                        new WeeklySlot(row.getInt("weekday"), row.getObject("start_time", LocalTime.class),
                                row.getObject("end_time", LocalTime.class))),
                requirementId));
    }

    @Override
    public void deletePreferredTimeByRequirementId(int requirementId) {
        db.inTransaction(tx -> tx.update("DELETE FROM preferred_time WHERE requirement_id = ?", requirementId));
    }
}
