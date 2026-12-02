package dk.sdu.timetable.scheduling.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.scheduling.domain.Session;
import dk.sdu.timetable.scheduling.domain.SessionInfo;
import dk.sdu.timetable.scheduling.domain.SessionMoveInfo;
import dk.sdu.timetable.scheduling.domain.SessionStatus;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Optional;

/**
 * SessionRepository with plain SQL.
 */
public final class JdbcSessionRepository implements SessionRepository {

    private static final String SELECT = "SELECT * FROM session ";
    private static final String ORDER = " ORDER BY start_at";

    private final Database db;

    public JdbcSessionRepository(Database db) {
        this.db = db;
    }

    @Override
    public void createSessions(List<SessionInfo> sessions) {
        db.inTransaction(tx -> {
            for (SessionInfo s : sessions) {
                tx.update("INSERT INTO session (series_id, classroom_id, teacher_id, start_at, end_at) VALUES (?, ?, ?, ?, ?)",
                        s.sessionSeriesId(), s.classroomId(), s.teacherId(), s.startAt(), s.endAt());
            }
            return null;
        });
    }

    @Override
    public Optional<Session> getSessionById(int sessionId) {
        return db.read(tx -> tx.one(SELECT + "WHERE session_id = ?", JdbcSessionRepository::map, sessionId));
    }

    @Override
    public List<Session> getSessionBySessionSeriesId(int sessionSeriesId) {
        return db.read(tx -> tx.list(SELECT + "WHERE series_id = ?" + ORDER, JdbcSessionRepository::map, sessionSeriesId));
    }

    @Override
    public List<Session> getSessionBySemesterId(int semesterId) {
        return db.read(tx -> tx.list(SELECT + "WHERE series_id IN (SELECT series_id FROM session_series WHERE offering_id IN "
                + "(SELECT offering_id FROM course_offering WHERE semester_id = ?))" + ORDER, JdbcSessionRepository::map, semesterId));
    }

    @Override
    public List<Session> getSessionByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to) {
        return db.read(tx -> tx.list(SELECT + "WHERE teacher_id = ? AND start_at >= ? AND start_at < ?" + ORDER,
                JdbcSessionRepository::map, teacherId, from.atStartOfDay(), to.plusDays(1).atStartOfDay()));
    }

    @Override
    public List<Session> getSessionByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to) {
        return db.read(tx -> tx.list(SELECT + "WHERE classroom_id = ? AND start_at >= ? AND start_at < ?" + ORDER,
                JdbcSessionRepository::map, classroomId, from.atStartOfDay(), to.plusDays(1).atStartOfDay()));
    }

    @Override
    public void updateSessionById(int sessionId, SessionMoveInfo move) {
        db.inTransaction(tx -> tx.update(
                "UPDATE session SET start_at = ?, end_at = ?, classroom_id = ?, change_reason = ?, is_modified = TRUE WHERE session_id = ?",
                move.startAt(), move.endAt(), move.classroomId(), move.reason(), sessionId));
    }

    @Override
    public void updateSessionStatusById(int sessionId, SessionStatus status, String reason) {
        db.inTransaction(tx -> tx.update(
                "UPDATE session SET status = ?, change_reason = ?, is_modified = TRUE WHERE session_id = ?", status, reason, sessionId));
    }

    @Override
    public void deleteSessionBySessionSeriesIdAndFromDate(int sessionSeriesId, LocalDate fromDate) {
        db.inTransaction(tx -> tx.update("DELETE FROM session WHERE series_id = ? AND start_at >= ? AND is_modified = FALSE",
                sessionSeriesId, fromDate.atStartOfDay()));
    }

    private static Session map(ResultSet row) throws SQLException {
        return new Session(row.getInt("session_id"), row.getInt("series_id"), row.getInt("classroom_id"), row.getInt("teacher_id"),
                row.getObject("start_at", LocalDateTime.class), row.getObject("end_at", LocalDateTime.class),
                SessionStatus.valueOf(row.getString("status")), row.getBoolean("is_modified"), row.getString("change_reason"));
    }
}
