package dk.sdu.timetable.requests.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.requests.domain.Requirement;
import dk.sdu.timetable.requests.domain.RequirementInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Optional;

/**
 * RequirementRepository with plain SQL. Returned requirements have no preferred times or equipment;
 * those come from PreferredTimeRepository and NeedsEquipmentRepository.
 */
public final class JdbcRequirementRepository implements RequirementRepository {

    private static final String SELECT = "SELECT * FROM requirement ";
    // The semester of a requirement is found through course_offering (a table of the course module, read-only here).
    private static final String IN_SEMESTER = "offering_id IN (SELECT offering_id FROM course_offering WHERE semester_id = ?)";

    private final Database db;

    public JdbcRequirementRepository(Database db) {
        this.db = db;
    }

    @Override
    public Requirement createRequirement(RequirementInfo info) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO requirement (teacher_id, offering_id, course_type_id, room_type_id, building_id, minimum_capacity, "
                        + "seat_columns, special_requirements) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                info.teacherId(), info.courseOfferingId(), info.courseTypeId(), info.roomTypeId(), info.buildingId(),
                info.minimumCapacity(), info.seatColumns(), info.specialRequirements()));
        return getRequirementById(id).orElseThrow();
    }

    @Override
    public Optional<Requirement> getRequirementById(int requirementId) {
        return db.read(tx -> tx.one(SELECT + "WHERE requirement_id = ?", JdbcRequirementRepository::map, requirementId));
    }

    @Override
    public Optional<Requirement> getRequirementByTeacherIdAndCourseOfferingIdAndCourseTypeId(int teacherId, int courseOfferingId, int courseTypeId) {
        return db.read(tx -> tx.one(SELECT + "WHERE teacher_id = ? AND offering_id = ? AND course_type_id = ?",
                JdbcRequirementRepository::map, teacherId, courseOfferingId, courseTypeId));
    }

    @Override
    public List<Requirement> getRequirementByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId) {
        return db.read(tx -> tx.list(SELECT + "WHERE teacher_id = ? AND offering_id = ? ORDER BY course_type_id",
                JdbcRequirementRepository::map, teacherId, courseOfferingId));
    }

    @Override
    public List<Requirement> getRequirementByTeacherIdAndSemesterId(int teacherId, int semesterId) {
        return db.read(tx -> tx.list(SELECT + "WHERE teacher_id = ? AND " + IN_SEMESTER,
                JdbcRequirementRepository::map, teacherId, semesterId));
    }

    @Override
    public List<Requirement> getRequirementByCourseOfferingId(int courseOfferingId) {
        return db.read(tx -> tx.list(SELECT + "WHERE offering_id = ?", JdbcRequirementRepository::map, courseOfferingId));
    }

    @Override
    public List<Requirement> getRequirementBySemesterId(int semesterId) {
        return db.read(tx -> tx.list(SELECT + "WHERE " + IN_SEMESTER, JdbcRequirementRepository::map, semesterId));
    }

    @Override
    public void updateRequirementById(int requirementId, RequirementInfo info) {
        db.inTransaction(tx -> tx.update(
                "UPDATE requirement SET room_type_id = ?, building_id = ?, minimum_capacity = ?, seat_columns = ?, "
                        + "special_requirements = ? WHERE requirement_id = ?",
                info.roomTypeId(), info.buildingId(), info.minimumCapacity(), info.seatColumns(), info.specialRequirements(),
                requirementId));
    }

    private static Requirement map(ResultSet row) throws SQLException {
        return new Requirement(row.getInt("requirement_id"), row.getInt("teacher_id"), row.getInt("offering_id"),
                row.getInt("course_type_id"), row.getObject("room_type_id", Integer.class), row.getObject("building_id", Integer.class),
                row.getObject("minimum_capacity", Integer.class), row.getObject("seat_columns", Integer.class),
                row.getString("special_requirements"), row.getObject("submitted_at", LocalDateTime.class), List.of(), List.of());
    }
}
