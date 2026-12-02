package dk.sdu.timetable.requests.data;

import java.util.List;
import dk.sdu.timetable.requests.domain.RequestedTime;
import dk.sdu.timetable.requests.domain.RequestedTimeInfo;

/**
 * SQL for requested_time (relationship Requested_Time_List, 1:N).
 */
public interface RequestedTimeRepository {
    RequestedTime createRequestedTime(RequestedTimeInfo info);
    List<RequestedTime> getRequestedTimeByChangeRequestId(int changeRequestId);
}
