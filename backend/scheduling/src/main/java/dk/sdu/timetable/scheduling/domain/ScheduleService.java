package dk.sdu.timetable.scheduling.domain;

import java.time.LocalDate;
import java.util.List;
import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SemesterCode;

/**
 * Scheduling use cases. Called by: Planner.
 */
public interface ScheduleService {
    // Weekly pattern for the whole semester; generates one Session per week.
    SessionSeries createSessionSeries(SessionSeriesInfo info);
    // "All future sessions": changes the pattern from a date; sessions changed one by one are kept.
    void updateSessionSeriesByIdAndFromDate(int sessionSeriesId, SessionSeriesInfo info, LocalDate fromDate);
    void deleteSessionSeriesById(int sessionSeriesId);

    // "Only this time" (also used by drag and drop). Returns the conflicts after the move.
    List<Conflict> moveSessionById(int sessionId, SessionMoveInfo move);
    void cancelSessionById(int sessionId, String reason);
    void restoreSessionById(int sessionId);

    // Only possible when the semester has no conflicts.
    void publishScheduleBySemesterCode(SemesterCode code);
    void unpublishScheduleBySemesterCode(SemesterCode code);
}
