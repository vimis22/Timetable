package dk.sdu.timetable.conflicts.domain;

import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.api.model.SessionRef;
import dk.sdu.timetable.api.query.AvailabilityQuery;
import dk.sdu.timetable.api.query.ConflictQuery;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RoomQuery;
import dk.sdu.timetable.api.query.ScheduleQuery;
import dk.sdu.timetable.api.module.FeatureContext;
import java.util.List;

/**
 * Runs every ConflictRule. Looks up the other modules each time, so it also works when one is not installed.
 */
public final class ConflictDetector implements ConflictQuery {

    private final List<ConflictRule> rules;
    private final FeatureContext ctx;

    public ConflictDetector(List<ConflictRule> rules, FeatureContext ctx) {
        this.rules = rules;
        this.ctx = ctx;
    }

    @Override
    public List<Conflict> getConflictBySemesterCode(SemesterCode code) {
        ScheduleSnapshot snapshot = snapshot(code);
        return snapshot.sessions().stream()
                .filter(s -> s.status().equals("SCHEDULED"))
                .flatMap(s -> check(toCandidate(s), snapshot).stream())
                // a collision between two sessions is reported once, not once per session
                .filter(c -> c.otherSessionId() == null || c.sessionId() < c.otherSessionId())
                .toList();
    }

    @Override
    public List<Conflict> getConflictBySessionCandidate(SessionCandidate candidate) {
        String semester = ctx.find(CourseQuery.class)
                .flatMap(courses -> courses.getCourseOfferingById(candidate.courseOfferingId()))
                .map(offering -> offering.semesterCode()).orElse(null);
        return semester == null ? List.of() : check(candidate, snapshot(SemesterCode.of(semester)));
    }

    private List<Conflict> check(SessionCandidate candidate, ScheduleSnapshot snapshot) {
        return rules.stream().flatMap(rule -> rule.getConflictBySessionCandidate(candidate, snapshot).stream()).toList();
    }

    private ScheduleSnapshot snapshot(SemesterCode code) {
        List<SessionRef> sessions = ctx.find(ScheduleQuery.class).map(q -> q.getSessionBySemesterCode(code)).orElse(List.of());
        return new ScheduleSnapshot(sessions, ctx.find(AvailabilityQuery.class).orElse(null),
                ctx.find(RoomQuery.class).orElse(null), ctx.find(CourseQuery.class).orElse(null));
    }

    private static SessionCandidate toCandidate(SessionRef s) {
        return new SessionCandidate(s.id(), s.courseOfferingId(), s.courseTypeId(), s.classroomId(), s.teacherId(), s.startAt(), s.endAt());
    }
}
