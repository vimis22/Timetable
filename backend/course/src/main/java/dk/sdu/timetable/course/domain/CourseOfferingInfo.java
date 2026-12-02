package dk.sdu.timetable.course.domain;

/**
 * Input for creating or updating a course offering.
 */
public record CourseOfferingInfo(int courseId, int semesterId, Integer studentCount) {
}
