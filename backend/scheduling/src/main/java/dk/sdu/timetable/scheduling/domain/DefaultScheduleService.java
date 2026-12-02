package dk.sdu.timetable.scheduling.domain;

import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.event.SchedulePublished;
import dk.sdu.timetable.api.event.ScheduleUnpublished;
import dk.sdu.timetable.api.event.SessionCancelled;
import dk.sdu.timetable.api.event.SessionMoved;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.api.query.ConflictQuery;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.scheduling.data.SessionRepository;
import dk.sdu.timetable.scheduling.data.SessionSeriesRepository;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Optional;
import java.util.Set;
import java.util.function.Supplier;
import java.util.stream.Collectors;

/**
 * Scheduling rules: weekly series, single-session changes and publishing.
 */
public final class DefaultScheduleService implements ScheduleService {

    private final SessionSeriesRepository series;
    private final SessionRepository sessions;
    private final SessionGenerator generator;
    private final Supplier<CourseQuery> courses;
    private final Supplier<Optional<ConflictQuery>> conflicts;
    private final EventBus events;

    public DefaultScheduleService(SessionSeriesRepository series, SessionRepository sessions, SessionGenerator generator,
                                  Supplier<CourseQuery> courses, Supplier<Optional<ConflictQuery>> conflicts, EventBus events) {
        this.series = series;
        this.sessions = sessions;
        this.generator = generator;
        this.courses = courses;
        this.conflicts = conflicts;
        this.events = events;
    }

    @Override
    public SessionSeries createSessionSeries(SessionSeriesInfo info) {
        validate(info);
        SessionSeries created = series.createSessionSeries(info);
        sessions.createSessions(generator.generateSessionBySessionSeriesAndPeriod(created, info.validFrom(), info.validTo()));
        return created;
    }

    @Override
    public void updateSessionSeriesByIdAndFromDate(int sessionSeriesId, SessionSeriesInfo info, LocalDate fromDate) {
        findSeries(sessionSeriesId);
        validate(info);
        series.updateSessionSeriesById(sessionSeriesId, info);
        sessions.deleteSessionBySessionSeriesIdAndFromDate(sessionSeriesId, fromDate);

        // Regenerate, but keep dates that still have a session (the ones changed one by one).
        Set<LocalDate> kept = sessions.getSessionBySessionSeriesId(sessionSeriesId).stream()
                .map(s -> s.startAt().toLocalDate()).collect(Collectors.toSet());
        SessionSeries updated = findSeries(sessionSeriesId);
        sessions.createSessions(generator.generateSessionBySessionSeriesAndPeriod(updated, fromDate, info.validTo()).stream()
                .filter(s -> !kept.contains(s.startAt().toLocalDate())).toList());
    }

    @Override
    public void deleteSessionSeriesById(int sessionSeriesId) {
        findSeries(sessionSeriesId);
        series.deleteSessionSeriesById(sessionSeriesId);
    }

    @Override
    public List<Conflict> moveSessionById(int sessionId, SessionMoveInfo move) {
        Session session = findSession(sessionId);
        if (move.startAt() == null || move.endAt() == null || !move.endAt().isAfter(move.startAt())) {
            throw HttpException.badRequest("The session must end after it starts.");
        }
        sessions.updateSessionById(sessionId, move);
        events.publish(new SessionMoved(sessionId, session.teacherId(), LocalDateTime.now()));

        SessionSeries s = findSeries(session.sessionSeriesId());
        SessionCandidate candidate = new SessionCandidate(sessionId, s.courseOfferingId(), s.courseTypeId(), move.classroomId(),
                session.teacherId(), move.startAt(), move.endAt());
        return conflicts.get().map(q -> q.getConflictBySessionCandidate(candidate)).orElse(List.of());
    }

    @Override
    public void cancelSessionById(int sessionId, String reason) {
        Session session = findSession(sessionId);
        sessions.updateSessionStatusById(sessionId, SessionStatus.CANCELLED, reason);
        events.publish(new SessionCancelled(sessionId, session.teacherId(), LocalDateTime.now()));
    }

    @Override
    public void restoreSessionById(int sessionId) {
        findSession(sessionId);
        sessions.updateSessionStatusById(sessionId, SessionStatus.SCHEDULED, null);
    }

    @Override
    public void publishScheduleBySemesterCode(SemesterCode code) {
        courses.get().getSemesterByCode(code).orElseThrow(() -> HttpException.notFound("Semester not found."));
        int count = conflicts.get().map(q -> q.getConflictBySemesterCode(code).size()).orElse(0);
        if (count > 0) {
            throw HttpException.conflict("The schedule has " + count + " conflict(s). Solve them before publishing.");
        }
        events.publish(new SchedulePublished(code.value(), LocalDateTime.now()));
    }

    @Override
    public void unpublishScheduleBySemesterCode(SemesterCode code) {
        courses.get().getSemesterByCode(code).orElseThrow(() -> HttpException.notFound("Semester not found."));
        events.publish(new ScheduleUnpublished(code.value(), LocalDateTime.now()));
    }

    private void validate(SessionSeriesInfo info) {
        if (!courses.get().existsTeachesByTeacherIdAndCourseOfferingId(info.teacherId(), info.courseOfferingId())) {
            throw HttpException.badRequest("The teacher does not teach this course offering.");
        }
        if (info.weekday() < 1 || info.weekday() > 7) throw HttpException.badRequest("Weekday must be 1 (Monday) to 7 (Sunday).");
        if (info.startTime() == null || info.endTime() == null || !info.endTime().isAfter(info.startTime())) {
            throw HttpException.badRequest("The session must end after it starts.");
        }
        if (info.validFrom() == null || info.validTo() == null || info.validTo().isBefore(info.validFrom())) {
            throw HttpException.badRequest("The series needs a valid date range.");
        }
    }

    private SessionSeries findSeries(int id) {
        return series.getSessionSeriesById(id).orElseThrow(() -> HttpException.notFound("Session series not found."));
    }

    private Session findSession(int id) {
        return sessions.getSessionById(id).orElseThrow(() -> HttpException.notFound("Session not found."));
    }
}
