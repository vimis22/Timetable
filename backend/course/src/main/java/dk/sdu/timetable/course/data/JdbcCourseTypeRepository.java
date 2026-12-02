package dk.sdu.timetable.course.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.course.domain.CourseType;
import dk.sdu.timetable.course.domain.CourseTypeInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;

/**
 * CourseTypeRepository with plain SQL.
 */
public final class JdbcCourseTypeRepository implements CourseTypeRepository {

    private final Database db;

    public JdbcCourseTypeRepository(Database db) {
        this.db = db;
    }

    @Override
    public CourseType createCourseType(CourseTypeInfo info) {
        int id = db.inTransaction(tx -> tx.insert("INSERT INTO course_type (name) VALUES (?)", info.name()));
        return new CourseType(id, info.name());
    }

    @Override
    public List<CourseType> getAllCourseTypes() {
        return db.read(tx -> tx.list("SELECT * FROM course_type ORDER BY course_type_id", JdbcCourseTypeRepository::map));
    }

    @Override
    public List<CourseType> getCourseTypeByCourseId(int courseId) {
        return db.read(tx -> tx.list(
                "SELECT ct.* FROM course_type ct JOIN course_has_type h ON h.course_type_id = ct.course_type_id "
                        + "WHERE h.course_id = ? ORDER BY ct.course_type_id",
                JdbcCourseTypeRepository::map, courseId));
    }

    @Override
    public void deleteCourseTypeById(int courseTypeId) {
        db.inTransaction(tx -> tx.update("DELETE FROM course_type WHERE course_type_id = ?", courseTypeId));
    }

    private static CourseType map(ResultSet row) throws SQLException {
        return new CourseType(row.getInt("course_type_id"), row.getString("name"));
    }
}
