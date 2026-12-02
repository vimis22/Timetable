package dk.sdu.timetable.course.domain;

/**
 * Input for creating or updating a course.
 */
public record CourseInfo(String code, String name, String department, Double ects) {
}
