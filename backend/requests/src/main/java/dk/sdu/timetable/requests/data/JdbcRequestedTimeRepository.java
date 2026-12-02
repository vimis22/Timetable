package dk.sdu.timetable.requests.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.model.WeeklySlot;
import dk.sdu.timetable.requests.domain.RequestedTime;
import dk.sdu.timetable.requests.domain.RequestedTimeInfo;
import java.time.LocalTime;
import java.util.List;

/**
 * RequestedTimeRepository with plain SQL.
 */
public final class JdbcRequestedTimeRepository implements RequestedTimeRepository {

    private final Database db;

    public JdbcRequestedTimeRepository(Database db) {
        this.db = db;
    }

    @Override
    public RequestedTime createRequestedTime(RequestedTimeInfo info) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO requested_time (change_request_id, priority, weekday, start_time, end_time) VALUES (?, ?, ?, ?, ?)",
                info.changeRequestId(), info.priority(), info.slot().weekday(), info.slot().startTime(), info.slot().endTime()));
        return new RequestedTime(id, info.changeRequestId(), info.priority(), info.slot());
    }

    @Override
    public List<RequestedTime> getRequestedTimeByChangeRequestId(int changeRequestId) {
        return db.read(tx -> tx.list("SELECT * FROM requested_time WHERE change_request_id = ? ORDER BY priority",
                row -> new RequestedTime(row.getInt("requested_time_id"), row.getInt("change_request_id"), row.getInt("priority"),
                        new WeeklySlot(row.getInt("weekday"), row.getObject("start_time", LocalTime.class),
                                row.getObject("end_time", LocalTime.class))),
                changeRequestId));
    }
}
