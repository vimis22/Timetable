package dk.sdu.timetable.course.domain;

/**
 * A course offered in a semester (Course M:N Semester).
 */
public record CourseOffering(int id, int courseId, int semesterId, Integer studentCount, boolean muted) {
}
