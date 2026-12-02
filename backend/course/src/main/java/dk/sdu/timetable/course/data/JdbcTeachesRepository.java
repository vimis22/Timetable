package dk.sdu.timetable.course.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.course.domain.Teaches;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;

/**
 * TeachesRepository with plain SQL.
 */
public final class JdbcTeachesRepository implements TeachesRepository {

    private final Database db;

    public JdbcTeachesRepository(Database db) {
        this.db = db;
    }

    @Override
    public void createTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId) {
        db.inTransaction(tx -> tx.update("INSERT INTO teaches (teacher_id, offering_id) VALUES (?, ?)", teacherId, courseOfferingId));
    }

    @Override
    public boolean existsTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId) {
        return db.read(tx -> tx.one("SELECT 1 FROM teaches WHERE teacher_id = ? AND offering_id = ?",
                row -> 1, teacherId, courseOfferingId)).isPresent();
    }

    @Override
    public List<Teaches> getTeachesByCourseOfferingId(int courseOfferingId) {
        return db.read(tx -> tx.list("SELECT * FROM teaches WHERE offering_id = ? ORDER BY teacher_id",
                JdbcTeachesRepository::map, courseOfferingId));
    }

    @Override
    public List<Teaches> getTeachesByTeacherIdAndSemesterId(int teacherId, int semesterId) {
        return db.read(tx -> tx.list(
                "SELECT t.* FROM teaches t JOIN course_offering o ON o.offering_id = t.offering_id "
                        + "WHERE t.teacher_id = ? AND o.semester_id = ?",
                JdbcTeachesRepository::map, teacherId, semesterId));
    }

    @Override
    public void deleteTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId) {
        db.inTransaction(tx -> tx.update("DELETE FROM teaches WHERE teacher_id = ? AND offering_id = ?", teacherId, courseOfferingId));
    }

    private static Teaches map(ResultSet row) throws SQLException {
        return new Teaches(row.getInt("teacher_id"), row.getInt("offering_id"));
    }
}
