package dk.sdu.timetable.availability.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.availability.domain.TeacherAbsence;
import dk.sdu.timetable.availability.domain.TeacherAbsenceInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Optional;

/**
 * TeacherAbsenceRepository with plain SQL.
 */
public final class JdbcTeacherAbsenceRepository implements TeacherAbsenceRepository {

    private final Database db;

    public JdbcTeacherAbsenceRepository(Database db) {
        this.db = db;
    }

    @Override
    public TeacherAbsence createTeacherAbsence(TeacherAbsenceInfo info) {
        int id = db.inTransaction(tx -> tx.insert("INSERT INTO teacher_absence (teacher_id, start_at, end_at, reason) VALUES (?, ?, ?, ?)",
                info.teacherId(), info.startAt(), info.endAt(), info.reason()));
        return new TeacherAbsence(id, info.teacherId(), info.startAt(), info.endAt(), info.reason());
    }

    @Override
    public Optional<TeacherAbsence> getTeacherAbsenceById(int teacherAbsenceId) {
        return db.read(tx -> tx.one("SELECT * FROM teacher_absence WHERE teacher_absence_id = ?",
                JdbcTeacherAbsenceRepository::map, teacherAbsenceId));
    }

    /** Absences that touch the period (from 00:00 to the end of the to-day). */
    @Override
    public List<TeacherAbsence> getTeacherAbsenceByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to) {
        return db.read(tx -> tx.list("SELECT * FROM teacher_absence WHERE teacher_id = ? AND start_at < ? AND end_at > ? ORDER BY start_at",
                JdbcTeacherAbsenceRepository::map, teacherId, to.plusDays(1).atStartOfDay(), from.atStartOfDay()));
    }

    @Override
    public void deleteTeacherAbsenceById(int teacherAbsenceId) {
        db.inTransaction(tx -> tx.update("DELETE FROM teacher_absence WHERE teacher_absence_id = ?", teacherAbsenceId));
    }

    private static TeacherAbsence map(ResultSet row) throws SQLException {
        return new TeacherAbsence(row.getInt("teacher_absence_id"), row.getInt("teacher_id"),
                row.getObject("start_at", LocalDateTime.class), row.getObject("end_at", LocalDateTime.class), row.getString("reason"));
    }
}
