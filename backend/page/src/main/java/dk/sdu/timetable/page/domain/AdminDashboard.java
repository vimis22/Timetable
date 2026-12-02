package dk.sdu.timetable.page.domain;

/**
 * Data for the admin dashboard.
 */
public record AdminDashboard(int teachers, int planners, long pendingChangeRequests) {
}
