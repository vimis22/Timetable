package dk.sdu.timetable.api.model;

/**
 * Basic course information shared between modules.
 */
public record CourseRef(int id, String code, String name, String department, Double ects) {
}
