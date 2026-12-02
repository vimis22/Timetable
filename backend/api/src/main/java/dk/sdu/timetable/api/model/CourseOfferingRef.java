package dk.sdu.timetable.api.model;

/**
 * A course in a semester, shared between modules.
 */
public record CourseOfferingRef(int id, int courseId, String courseCode, String courseName,
                                int semesterId, String semesterCode, Integer studentCount, boolean muted) {
}
