package dk.sdu.timetable.scheduling.domain;

import java.time.LocalDate;
import java.util.List;

/**
 * Generates the weekly sessions of a series. Pure calculation, no database: easy to unit test.
 */
public interface SessionGenerator {
    List<SessionInfo> generateSessionBySessionSeriesAndPeriod(SessionSeries series, LocalDate from, LocalDate to);
}
