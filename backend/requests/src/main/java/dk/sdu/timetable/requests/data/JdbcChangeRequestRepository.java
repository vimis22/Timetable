package dk.sdu.timetable.requests.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.model.RequestStatus;
import dk.sdu.timetable.requests.domain.ChangeRequest;
import dk.sdu.timetable.requests.domain.ChangeRequestInfo;
import dk.sdu.timetable.requests.domain.ChangeRequestType;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Optional;

/**
 * ChangeRequestRepository with plain SQL. Returned requests have no requested times (see RequestedTimeRepository).
 */
public final class JdbcChangeRequestRepository implements ChangeRequestRepository {

    private static final String SELECT = "SELECT cr.* FROM change_request cr ";

    private final Database db;

    public JdbcChangeRequestRepository(Database db) {
        this.db = db;
    }

    @Override
    public ChangeRequest createChangeRequest(ChangeRequestInfo info) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO change_request (requirement_id, request_type, reason) VALUES (?, ?, ?)",
                info.requirementId(), info.requestType(), info.reason()));
        return getChangeRequestById(id).orElseThrow();
    }

    @Override
    public Optional<ChangeRequest> getChangeRequestById(int changeRequestId) {
        return db.read(tx -> tx.one(SELECT + "WHERE change_request_id = ?", JdbcChangeRequestRepository::map, changeRequestId));
    }

    @Override
    public List<ChangeRequest> getChangeRequestByTeacherId(int teacherId) {
        return db.read(tx -> tx.list(SELECT + "JOIN requirement r ON r.requirement_id = cr.requirement_id "
                + "WHERE r.teacher_id = ? ORDER BY cr.submitted_at DESC", JdbcChangeRequestRepository::map, teacherId));
    }

    @Override
    public List<ChangeRequest> getChangeRequestByStatus(RequestStatus status) {
        return db.read(tx -> tx.list(SELECT + "WHERE cr.status = ? ORDER BY cr.submitted_at DESC",
                JdbcChangeRequestRepository::map, status));
    }

    @Override
    public boolean existsChangeRequestByRequirementIdAndRequestTypeAndStatus(int requirementId, ChangeRequestType type, RequestStatus status) {
        return db.read(tx -> tx.one("SELECT 1 FROM change_request WHERE requirement_id = ? AND request_type = ? AND status = ?",
                row -> 1, requirementId, type, status)).isPresent();
    }

    @Override
    public long countChangeRequestByStatus(RequestStatus status) {
        return db.read(tx -> tx.one("SELECT count(*) FROM change_request WHERE status = ?", row -> row.getLong(1), status))
                .orElse(0L);
    }

    @Override
    public void updateChangeRequestStatusById(int changeRequestId, RequestStatus status, int plannerId, String response) {
        db.inTransaction(tx -> tx.update(
                "UPDATE change_request SET status = ?, planner_id = ?, admin_response = ?, reviewed_at = CURRENT_TIMESTAMP "
                        + "WHERE change_request_id = ?",
                status, plannerId, response, changeRequestId));
    }

    private static ChangeRequest map(ResultSet row) throws SQLException {
        return new ChangeRequest(row.getInt("change_request_id"), row.getInt("requirement_id"),
                row.getObject("planner_id", Integer.class), ChangeRequestType.valueOf(row.getString("request_type")),
                row.getString("reason"), RequestStatus.valueOf(row.getString("status")), row.getString("admin_response"),
                row.getObject("submitted_at", LocalDateTime.class), row.getObject("reviewed_at", LocalDateTime.class), List.of());
    }
}
