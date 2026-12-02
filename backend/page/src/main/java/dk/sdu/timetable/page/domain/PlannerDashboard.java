package dk.sdu.timetable.page.domain;

/**
 * Data for the planner dashboard.
 */
public record PlannerDashboard(String semester, int offeredCourses, int sessions, int conflicts, long pendingChangeRequests) {
}
