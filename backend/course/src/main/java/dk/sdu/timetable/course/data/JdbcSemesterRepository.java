package dk.sdu.timetable.course.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.course.domain.ScheduleStatus;
import dk.sdu.timetable.course.domain.Semester;
import dk.sdu.timetable.course.domain.SemesterInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.Comparator;
import java.util.List;
import java.util.Optional;

/**
 * SemesterRepository with plain SQL. The code (e.g. Autumn-F26) is made from term and year.
 */
public final class JdbcSemesterRepository implements SemesterRepository {

    private final Database db;

    public JdbcSemesterRepository(Database db) {
        this.db = db;
    }

    @Override
    public Semester createSemester(SemesterInfo info) {
        String code = SemesterCode.of(info.term(), info.year()).value();
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO semester (code, term, year, start_date, end_date, requirements_deadline) VALUES (?, ?, ?, ?, ?, ?)",
                code, info.term(), info.year(), info.startDate(), info.endDate(), info.requirementsDeadline()));
        return getSemesterById(id).orElseThrow();
    }

    @Override
    public Optional<Semester> getSemesterById(int semesterId) {
        return db.read(tx -> tx.one("SELECT * FROM semester WHERE semester_id = ?", JdbcSemesterRepository::map, semesterId));
    }

    @Override
    public Optional<Semester> getSemesterByCode(SemesterCode code) {
        return db.read(tx -> tx.one("SELECT * FROM semester WHERE code = ?", JdbcSemesterRepository::map, code.value()));
    }

    /** Oldest first (Winter before Autumn within a year). */
    @Override
    public List<Semester> getAllSemesters() {
        return db.read(tx -> tx.list("SELECT * FROM semester", JdbcSemesterRepository::map)).stream()
                .sorted(Comparator.comparingInt(s -> SemesterCode.of(s.code()).ordinal()))
                .toList();
    }

    @Override
    public void updateSemesterById(int semesterId, SemesterInfo info) {
        db.inTransaction(tx -> tx.update(
                "UPDATE semester SET start_date = ?, end_date = ?, requirements_deadline = ? WHERE semester_id = ?",
                info.startDate(), info.endDate(), info.requirementsDeadline(), semesterId));
    }

    @Override
    public void updateSemesterScheduleStatusById(int semesterId, ScheduleStatus status) {
        db.inTransaction(tx -> tx.update("UPDATE semester SET schedule_status = ? WHERE semester_id = ?", status, semesterId));
    }

    private static Semester map(ResultSet row) throws SQLException {
        return new Semester(row.getInt("semester_id"), row.getString("code"), row.getString("term"), row.getInt("year"),
                row.getObject("start_date", LocalDate.class), row.getObject("end_date", LocalDate.class),
                row.getObject("requirements_deadline", LocalDateTime.class),
                ScheduleStatus.valueOf(row.getString("schedule_status")));
    }
}
