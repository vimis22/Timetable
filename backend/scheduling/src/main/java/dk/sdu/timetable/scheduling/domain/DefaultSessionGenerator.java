package dk.sdu.timetable.scheduling.domain;

import java.time.LocalDate;
import java.util.ArrayList;
import java.util.List;

/**
 * One session on every matching weekday between from and to (both included), within the series' valid dates.
 */
public final class DefaultSessionGenerator implements SessionGenerator {

    @Override
    public List<SessionInfo> generateSessionBySessionSeriesAndPeriod(SessionSeries series, LocalDate from, LocalDate to) {
        LocalDate start = from.isAfter(series.validFrom()) ? from : series.validFrom();
        LocalDate end = to.isBefore(series.validTo()) ? to : series.validTo();
        List<SessionInfo> sessions = new ArrayList<>();
        for (LocalDate day = start; !day.isAfter(end); day = day.plusDays(1)) {
            if (day.getDayOfWeek().getValue() == series.weekday()) {
                sessions.add(new SessionInfo(series.id(), series.classroomId(), series.teacherId(),
                        day.atTime(series.startTime()), day.atTime(series.endTime())));
            }
        }
        return sessions;
    }
}
