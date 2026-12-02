package dk.sdu.timetable.scheduling.data;

import java.time.LocalDate;
import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.scheduling.domain.Session;
import dk.sdu.timetable.scheduling.domain.SessionInfo;
import dk.sdu.timetable.scheduling.domain.SessionMoveInfo;
import dk.sdu.timetable.scheduling.domain.SessionStatus;

/**
 * SQL for session.
 */
public interface SessionRepository {
    void createSessions(List<SessionInfo> sessions);
    Optional<Session> getSessionById(int sessionId);
    List<Session> getSessionBySessionSeriesId(int sessionSeriesId);
    List<Session> getSessionBySemesterId(int semesterId);
    List<Session> getSessionByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    List<Session> getSessionByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to);
    void updateSessionById(int sessionId, SessionMoveInfo move);   // sets is_modified = true
    void updateSessionStatusById(int sessionId, SessionStatus status, String reason);
    // Before regenerating "all future": removes only sessions that were NOT changed one by one.
    void deleteSessionBySessionSeriesIdAndFromDate(int sessionSeriesId, LocalDate fromDate);
}
