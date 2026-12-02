package dk.sdu.timetable.availability.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.availability.domain.ClassroomClosure;
import dk.sdu.timetable.availability.domain.ClassroomClosureInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;

/**
 * ClassroomClosureRepository with plain SQL.
 */
public final class JdbcClassroomClosureRepository implements ClassroomClosureRepository {

    private final Database db;

    public JdbcClassroomClosureRepository(Database db) {
        this.db = db;
    }

    @Override
    public ClassroomClosure createClassroomClosure(ClassroomClosureInfo info) {
        int id = db.inTransaction(tx -> tx.insert("INSERT INTO classroom_closure (classroom_id, start_at, end_at, reason) VALUES (?, ?, ?, ?)",
                info.classroomId(), info.startAt(), info.endAt(), info.reason()));
        return new ClassroomClosure(id, info.classroomId(), info.startAt(), info.endAt(), info.reason());
    }

    @Override
    public List<ClassroomClosure> getClassroomClosureByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to) {
        return db.read(tx -> tx.list("SELECT * FROM classroom_closure WHERE classroom_id = ? AND start_at < ? AND end_at > ? ORDER BY start_at",
                JdbcClassroomClosureRepository::map, classroomId, to.plusDays(1).atStartOfDay(), from.atStartOfDay()));
    }

    @Override
    public void deleteClassroomClosureById(int classroomClosureId) {
        db.inTransaction(tx -> tx.update("DELETE FROM classroom_closure WHERE classroom_closure_id = ?", classroomClosureId));
    }

    private static ClassroomClosure map(ResultSet row) throws SQLException {
        return new ClassroomClosure(row.getInt("classroom_closure_id"), row.getInt("classroom_id"),
                row.getObject("start_at", LocalDateTime.class), row.getObject("end_at", LocalDateTime.class), row.getString("reason"));
    }
}
