package dk.sdu.timetable.course.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.course.domain.CourseOffering;
import dk.sdu.timetable.course.domain.CourseOfferingInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Optional;

/**
 * CourseOfferingRepository with plain SQL.
 */
public final class JdbcCourseOfferingRepository implements CourseOfferingRepository {

    private final Database db;

    public JdbcCourseOfferingRepository(Database db) {
        this.db = db;
    }

    @Override
    public CourseOffering createCourseOffering(CourseOfferingInfo info) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO course_offering (course_id, semester_id, student_count) VALUES (?, ?, ?)",
                info.courseId(), info.semesterId(), info.studentCount()));
        return getCourseOfferingById(id).orElseThrow();
    }

    @Override
    public Optional<CourseOffering> getCourseOfferingById(int courseOfferingId) {
        return db.read(tx -> tx.one("SELECT * FROM course_offering WHERE offering_id = ?",
                JdbcCourseOfferingRepository::map, courseOfferingId));
    }

    @Override
    public Optional<CourseOffering> getCourseOfferingByCourseIdAndSemesterId(int courseId, int semesterId) {
        return db.read(tx -> tx.one("SELECT * FROM course_offering WHERE course_id = ? AND semester_id = ?",
                JdbcCourseOfferingRepository::map, courseId, semesterId));
    }

    @Override
    public List<CourseOffering> getCourseOfferingBySemesterIdAndIsMuted(int semesterId, boolean isMuted) {
        return db.read(tx -> tx.list("SELECT * FROM course_offering WHERE semester_id = ? AND is_muted = ? ORDER BY course_id",
                JdbcCourseOfferingRepository::map, semesterId, isMuted));
    }

    @Override
    public void updateCourseOfferingById(int courseOfferingId, CourseOfferingInfo info) {
        db.inTransaction(tx -> tx.update("UPDATE course_offering SET student_count = ? WHERE offering_id = ?",
                info.studentCount(), courseOfferingId));
    }

    @Override
    public void updateCourseOfferingIsMutedById(int courseOfferingId, boolean isMuted) {
        db.inTransaction(tx -> tx.update("UPDATE course_offering SET is_muted = ? WHERE offering_id = ?", isMuted, courseOfferingId));
    }

    private static CourseOffering map(ResultSet row) throws SQLException {
        return new CourseOffering(row.getInt("offering_id"), row.getInt("course_id"), row.getInt("semester_id"),
                row.getObject("student_count", Integer.class), row.getBoolean("is_muted"));
    }
}
