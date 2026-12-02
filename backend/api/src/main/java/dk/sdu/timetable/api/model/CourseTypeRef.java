package dk.sdu.timetable.api.model;

/**
 * A kind of teaching (lecture, exercise, experiment, ...), shared between modules.
 */
public record CourseTypeRef(int id, String name) {
}
