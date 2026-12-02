package dk.sdu.timetable.page.web;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.Request;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.page.domain.DashboardService;
import java.time.LocalDate;

/**
 * HTTP endpoints of the page module (/api/page/...).
 */
public final class DashboardHandlers {

    private final DashboardService service;

    public DashboardHandlers(DashboardService service) {
        this.service = service;
    }

    public void register(Router router) {
        router.get("/admin", Access.roles(Role.ADMIN), request -> service.getAdminDashboard());
        router.get("/planner", Access.roles(Role.PLANNER), request -> service.getPlannerDashboardBySemesterCode(semester(request)));
        router.get("/teacher", Access.roles(Role.TEACHER), request ->
                service.getTeacherDashboardByTeacherIdAndSemesterCode(request.user().id(), semester(request)));
    }

    /** The requested semester, or the current one (August onwards = autumn). */
    private static SemesterCode semester(Request request) {
        LocalDate today = LocalDate.now();
        return request.query("semester").map(SemesterCode::of)
                .orElse(SemesterCode.of(today.getMonthValue() >= 8 ? "Autumn" : "Winter", today.getYear()));
    }
}
