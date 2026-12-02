package dk.sdu.timetable.course.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.course.domain.Course;
import dk.sdu.timetable.course.domain.CourseInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Optional;
import java.util.Set;

/**
 * CourseRepository with plain SQL.
 */
public final class JdbcCourseRepository implements CourseRepository {

    private final Database db;

    public JdbcCourseRepository(Database db) {
        this.db = db;
    }

    @Override
    public Course createCourse(CourseInfo info) {
        int id = db.inTransaction(tx -> tx.insert("INSERT INTO course (code, name, department, ects) VALUES (?, ?, ?, ?)",
                info.code(), info.name(), info.department(), info.ects()));
        return getCourseById(id).orElseThrow();
    }

    @Override
    public Optional<Course> getCourseById(int courseId) {
        return db.read(tx -> tx.one("SELECT * FROM course WHERE course_id = ?", JdbcCourseRepository::map, courseId));
    }

    @Override
    public Optional<Course> getCourseByCode(String code) {
        return db.read(tx -> tx.one("SELECT * FROM course WHERE upper(code) = upper(?)", JdbcCourseRepository::map, code));
    }

    @Override
    public List<Course> getAllCourses() {
        return db.read(tx -> tx.list("SELECT * FROM course ORDER BY code", JdbcCourseRepository::map));
    }

    @Override
    public void updateCourseById(int courseId, CourseInfo info) {
        db.inTransaction(tx -> tx.update("UPDATE course SET code = ?, name = ?, department = ?, ects = ? WHERE course_id = ?",
                info.code(), info.name(), info.department(), info.ects(), courseId));
    }

    @Override
    public void updateHasTypeByCourseId(int courseId, Set<Integer> courseTypeIds) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM course_has_type WHERE course_id = ?", courseId);
            for (int typeId : courseTypeIds) {
                tx.update("INSERT INTO course_has_type (course_id, course_type_id) VALUES (?, ?)", courseId, typeId);
            }
            return null;
        });
    }

    @Override
    public void deleteCourseById(int courseId) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM course_has_type WHERE course_id = ?", courseId);
            return tx.update("DELETE FROM course WHERE course_id = ?", courseId);
        });
    }

    private static Course map(ResultSet row) throws SQLException {
        return new Course(row.getInt("course_id"), row.getString("code"), row.getString("name"),
                row.getString("department"), row.getObject("ects") == null ? null : row.getDouble("ects"));
    }
}
