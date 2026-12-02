package dk.sdu.timetable.page.domain;

import dk.sdu.timetable.api.model.RequestStatus;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.ConflictQuery;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RequirementQuery;
import dk.sdu.timetable.api.query.ScheduleQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.api.security.Role;
import java.time.LocalDate;

/**
 * Collects dashboard numbers. A module that is not installed simply counts as 0.
 */
public final class DefaultDashboardService implements DashboardService {

    private final FeatureContext ctx;

    public DefaultDashboardService(FeatureContext ctx) {
        this.ctx = ctx;
    }

    @Override
    public AdminDashboard getAdminDashboard() {
        return new AdminDashboard(countUsers(Role.TEACHER), countUsers(Role.PLANNER), pendingChangeRequests());
    }

    @Override
    public PlannerDashboard getPlannerDashboardBySemesterCode(SemesterCode code) {
        int offered = ctx.find(CourseQuery.class).map(q -> q.getCourseOfferingBySemesterCode(code).size()).orElse(0);
        int sessions = ctx.find(ScheduleQuery.class).map(q -> q.getSessionBySemesterCode(code).size()).orElse(0);
        int conflicts = ctx.find(ConflictQuery.class).map(q -> q.getConflictBySemesterCode(code).size()).orElse(0);
        return new PlannerDashboard(code.value(), offered, sessions, conflicts, pendingChangeRequests());
    }

    @Override
    public TeacherDashboard getTeacherDashboardByTeacherIdAndSemesterCode(int teacherId, SemesterCode code) {
        int courses = ctx.find(CourseQuery.class)
                .map(q -> q.getCourseOfferingByTeacherIdAndSemesterCode(teacherId, code).size()).orElse(0);
        LocalDate today = LocalDate.now();
        int sessions = ctx.find(ScheduleQuery.class)
                .map(q -> q.getSessionByTeacherIdAndPeriod(teacherId, today, today.plusWeeks(2)).size()).orElse(0);
        return new TeacherDashboard(code.value(), courses, sessions);
    }

    private int countUsers(Role role) {
        return ctx.find(UserDirectory.class).map(d -> d.getUserByRole(role).size()).orElse(0);
    }

    private long pendingChangeRequests() {
        return ctx.find(RequirementQuery.class).map(q -> q.countChangeRequestByStatus(RequestStatus.PENDING)).orElse(0L);
    }
}
