package dk.sdu.timetable.requests.domain;

import java.util.List;
import dk.sdu.timetable.api.model.RequestStatus;

/**
 * Change request use cases.
 */
public interface ChangeRequestService {
    // called by: Teacher
    ChangeRequest createChangeRequest(ChangeRequestInfo info);   // also creates its Requested_Time rows
    List<ChangeRequest> getChangeRequestByTeacherId(int teacherId);

    // called by: Planner
    List<ChangeRequest> getChangeRequestByStatus(RequestStatus status);
    void approveChangeRequestById(int changeRequestId, int plannerId, String response);
    void rejectChangeRequestById(int changeRequestId, int plannerId, String response);
}
