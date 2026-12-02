package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.model.RequestStatus;
import java.time.LocalDateTime;
import java.util.List;

/**
 * A teacher's request to change a submitted requirement.
 */
public record ChangeRequest(int id, int requirementId, Integer plannerId, ChangeRequestType requestType, String reason,
                            RequestStatus status, String adminResponse, LocalDateTime submittedAt, LocalDateTime reviewedAt,
                            List<RequestedTime> requestedTimes) {

    public ChangeRequest withTimes(List<RequestedTime> times) {
        return new ChangeRequest(id, requirementId, plannerId, requestType, reason, status, adminResponse, submittedAt,
                reviewedAt, times);
    }
}
