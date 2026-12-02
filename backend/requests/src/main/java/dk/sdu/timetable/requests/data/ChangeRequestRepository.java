package dk.sdu.timetable.requests.data;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.api.model.RequestStatus;
import dk.sdu.timetable.requests.domain.ChangeRequest;
import dk.sdu.timetable.requests.domain.ChangeRequestInfo;
import dk.sdu.timetable.requests.domain.ChangeRequestType;

/**
 * SQL for change_request.
 */
public interface ChangeRequestRepository {
    ChangeRequest createChangeRequest(ChangeRequestInfo info);
    Optional<ChangeRequest> getChangeRequestById(int changeRequestId);
    List<ChangeRequest> getChangeRequestByTeacherId(int teacherId);
    List<ChangeRequest> getChangeRequestByStatus(RequestStatus status);
    boolean existsChangeRequestByRequirementIdAndRequestTypeAndStatus(int requirementId, ChangeRequestType type, RequestStatus status);
    long countChangeRequestByStatus(RequestStatus status);
    void updateChangeRequestStatusById(int changeRequestId, RequestStatus status, int plannerId, String response);
}
