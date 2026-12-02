package dk.sdu.timetable.page.domain;

/**
 * Data for the teacher dashboard.
 */
public record TeacherDashboard(String semester, int courses, int sessionsNextTwoWeeks) {
}
