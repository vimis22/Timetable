package dk.sdu.timetable.scheduling.domain;

import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SessionRef;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.ScheduleQuery;
import dk.sdu.timetable.scheduling.data.SessionRepository;
import dk.sdu.timetable.scheduling.data.SessionSeriesRepository;
import java.time.LocalDate;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.function.Supplier;

/**
 * Read access to the schedule for other modules.
 */
public final class ScheduleQueryService implements ScheduleQuery {

    private final SessionSeriesRepository series;
    private final SessionRepository sessions;
    private final Supplier<CourseQuery> courses;

    public ScheduleQueryService(SessionSeriesRepository series, SessionRepository sessions, Supplier<CourseQuery> courses) {
        this.series = series;
        this.sessions = sessions;
        this.courses = courses;
    }

    @Override
    public List<SessionRef> getSessionBySemesterCode(SemesterCode code) {
        return courses.get().getSemesterByCode(code)
                .map(semester -> toRefs(sessions.getSessionBySemesterId(semester.id())))
                .orElse(List.of());
    }

    @Override
    public List<SessionRef> getSessionByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to) {
        return toRefs(sessions.getSessionByTeacherIdAndPeriod(teacherId, from, to));
    }

    @Override
    public List<SessionRef> getSessionByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to) {
        return toRefs(sessions.getSessionByClassroomIdAndPeriod(classroomId, from, to));
    }

    private List<SessionRef> toRefs(List<Session> list) {
        Map<Integer, SessionSeries> seriesById = new HashMap<>();
        return list.stream().map(s -> {
            SessionSeries ss = seriesById.computeIfAbsent(s.sessionSeriesId(), id -> series.getSessionSeriesById(id).orElseThrow());
            return new SessionRef(s.id(), ss.id(), ss.courseOfferingId(), ss.courseTypeId(), s.classroomId(), s.teacherId(),
                    s.startAt(), s.endAt(), s.status().name(), s.modified());
        }).toList();
    }
}
