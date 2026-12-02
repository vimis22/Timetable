package dk.sdu.timetable.course.domain;

/**
 * A teacher teaching a course offering (relationship Teaches).
 */
public record Teaches(int teacherId, int courseOfferingId) {
}
