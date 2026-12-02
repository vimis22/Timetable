package dk.sdu.timetable.scheduling.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.scheduling.domain.SessionSeries;
import dk.sdu.timetable.scheduling.domain.SessionSeriesInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDate;
import java.time.LocalTime;
import java.util.List;
import java.util.Optional;

/**
 * SessionSeriesRepository with plain SQL.
 */
public final class JdbcSessionSeriesRepository implements SessionSeriesRepository {

    private final Database db;

    public JdbcSessionSeriesRepository(Database db) {
        this.db = db;
    }

    @Override
    public SessionSeries createSessionSeries(SessionSeriesInfo info) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO session_series (offering_id, course_type_id, classroom_id, teacher_id, planner_id, weekday, "
                        + "start_time, end_time, valid_from, valid_to) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                info.courseOfferingId(), info.courseTypeId(), info.classroomId(), info.teacherId(), info.plannerId(),
                info.weekday(), info.startTime(), info.endTime(), info.validFrom(), info.validTo()));
        return getSessionSeriesById(id).orElseThrow();
    }

    @Override
    public Optional<SessionSeries> getSessionSeriesById(int sessionSeriesId) {
        return db.read(tx -> tx.one("SELECT * FROM session_series WHERE series_id = ?", JdbcSessionSeriesRepository::map, sessionSeriesId));
    }

    /** The semester is found through course_offering (a table of the course module, read-only here). */
    @Override
    public List<SessionSeries> getSessionSeriesBySemesterId(int semesterId) {
        return db.read(tx -> tx.list("SELECT * FROM session_series WHERE offering_id IN "
                + "(SELECT offering_id FROM course_offering WHERE semester_id = ?) ORDER BY weekday, start_time",
                JdbcSessionSeriesRepository::map, semesterId));
    }

    @Override
    public void updateSessionSeriesById(int sessionSeriesId, SessionSeriesInfo info) {
        db.inTransaction(tx -> tx.update(
                "UPDATE session_series SET course_type_id = ?, classroom_id = ?, teacher_id = ?, weekday = ?, start_time = ?, "
                        + "end_time = ?, valid_from = ?, valid_to = ? WHERE series_id = ?",
                info.courseTypeId(), info.classroomId(), info.teacherId(), info.weekday(), info.startTime(), info.endTime(),
                info.validFrom(), info.validTo(), sessionSeriesId));
    }

    /** Deletes the series together with all its sessions. */
    @Override
    public void deleteSessionSeriesById(int sessionSeriesId) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM session WHERE series_id = ?", sessionSeriesId);
            return tx.update("DELETE FROM session_series WHERE series_id = ?", sessionSeriesId);
        });
    }

    private static SessionSeries map(ResultSet row) throws SQLException {
        return new SessionSeries(row.getInt("series_id"), row.getInt("offering_id"), row.getInt("course_type_id"),
                row.getInt("classroom_id"), row.getInt("teacher_id"), row.getObject("planner_id", Integer.class),
                row.getInt("weekday"), row.getObject("start_time", LocalTime.class), row.getObject("end_time", LocalTime.class),
                row.getObject("valid_from", LocalDate.class), row.getObject("valid_to", LocalDate.class));
    }
}
