package dk.sdu.timetable.page.domain;

import dk.sdu.timetable.api.model.SemesterCode;

/**
 * Collects dashboard data through the shared API interfaces.
 */
public interface DashboardService {
    AdminDashboard getAdminDashboard();   // courses, semesters, users
    PlannerDashboard getPlannerDashboardBySemesterCode(SemesterCode code);   // conflicts, pending requests
    TeacherDashboard getTeacherDashboardByTeacherIdAndSemesterCode(int teacherId, SemesterCode code);
}
