package dk.sdu.timetable.course.domain;

/**
 * A course in the catalog.
 */
public record Course(int id, String code, String name, String department, Double ects) {
}
