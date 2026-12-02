package dk.sdu.timetable.scheduling.data;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.scheduling.domain.SessionSeries;
import dk.sdu.timetable.scheduling.domain.SessionSeriesInfo;

/**
 * SQL for session_series.
 */
public interface SessionSeriesRepository {
    SessionSeries createSessionSeries(SessionSeriesInfo info);
    Optional<SessionSeries> getSessionSeriesById(int sessionSeriesId);
    List<SessionSeries> getSessionSeriesBySemesterId(int semesterId);
    void updateSessionSeriesById(int sessionSeriesId, SessionSeriesInfo info);
    void deleteSessionSeriesById(int sessionSeriesId);
}
