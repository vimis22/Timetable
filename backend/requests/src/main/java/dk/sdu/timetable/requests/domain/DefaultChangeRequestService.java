package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.event.ChangeRequestDecided;
import dk.sdu.timetable.api.event.ChangeRequestSubmitted;
import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.model.RequestStatus;
import dk.sdu.timetable.api.model.WeeklySlot;
import dk.sdu.timetable.requests.data.ChangeRequestRepository;
import dk.sdu.timetable.requests.data.PreferredTimeRepository;
import dk.sdu.timetable.requests.data.RequestedTimeRepository;
import dk.sdu.timetable.requests.data.RequirementRepository;
import java.time.LocalDateTime;
import java.util.List;

/**
 * Change request rules. Approving a time change replaces the requirement's preferred times.
 */
public final class DefaultChangeRequestService implements ChangeRequestService {

    private final ChangeRequestRepository changeRequests;
    private final RequestedTimeRepository requestedTimes;
    private final RequirementRepository requirements;
    private final PreferredTimeRepository preferredTimes;
    private final EventBus events;

    public DefaultChangeRequestService(ChangeRequestRepository changeRequests, RequestedTimeRepository requestedTimes,
                                       RequirementRepository requirements, PreferredTimeRepository preferredTimes, EventBus events) {
        this.changeRequests = changeRequests;
        this.requestedTimes = requestedTimes;
        this.requirements = requirements;
        this.preferredTimes = preferredTimes;
        this.events = events;
    }

    @Override
    public ChangeRequest createChangeRequest(ChangeRequestInfo info) {
        Requirement requirement = requirements.getRequirementById(info.requirementId())
                .filter(r -> r.teacherId() == info.teacherId())
                .orElseThrow(() -> HttpException.badRequest("You must submit your course requirements before requesting a change."));
        if (info.requestType() == null || info.reason() == null || info.reason().trim().length() < 5) {
            throw HttpException.badRequest("Please choose a request type and explain why you need the change.");
        }
        List<WeeklySlot> times = info.requestType() == ChangeRequestType.TIME_CHANGE
                ? info.requestedTimes() : List.of();
        if (info.requestType() == ChangeRequestType.TIME_CHANGE) {
            DefaultRequirementService.validateTimes(times, "Please select exactly three new preferred teaching times.");
        }
        if (changeRequests.existsChangeRequestByRequirementIdAndRequestTypeAndStatus(requirement.id(), info.requestType(), RequestStatus.PENDING)) {
            throw HttpException.conflict("You already have a pending request of this type for this course and semester.");
        }

        ChangeRequest request = changeRequests.createChangeRequest(
                new ChangeRequestInfo(requirement.id(), info.teacherId(), info.requestType(), info.reason().trim(), times));
        for (int i = 0; i < times.size(); i++) {
            requestedTimes.createRequestedTime(new RequestedTimeInfo(request.id(), i + 1, times.get(i)));
        }
        events.publish(new ChangeRequestSubmitted(request.id(), info.teacherId(), LocalDateTime.now()));
        return withTimes(request);
    }

    @Override
    public List<ChangeRequest> getChangeRequestByTeacherId(int teacherId) {
        return changeRequests.getChangeRequestByTeacherId(teacherId).stream().map(this::withTimes).toList();
    }

    @Override
    public List<ChangeRequest> getChangeRequestByStatus(RequestStatus status) {
        return changeRequests.getChangeRequestByStatus(status).stream().map(this::withTimes).toList();
    }

    @Override
    public void approveChangeRequestById(int changeRequestId, int plannerId, String response) {
        ChangeRequest request = pending(changeRequestId);
        if (request.requestType() == ChangeRequestType.TIME_CHANGE) {
            preferredTimes.deletePreferredTimeByRequirementId(request.requirementId());
            for (RequestedTime time : request.requestedTimes()) {
                preferredTimes.createPreferredTime(new PreferredTimeInfo(request.requirementId(), time.priority(), time.slot()));
            }
        }
        decide(request, RequestStatus.APPROVED, plannerId, response);
    }

    @Override
    public void rejectChangeRequestById(int changeRequestId, int plannerId, String response) {
        decide(pending(changeRequestId), RequestStatus.REJECTED, plannerId, response);
    }

    private void decide(ChangeRequest request, RequestStatus status, int plannerId, String response) {
        String text = response == null || response.isBlank() ? null : response.trim();
        changeRequests.updateChangeRequestStatusById(request.id(), status, plannerId, text);
        int teacherId = requirements.getRequirementById(request.requirementId()).orElseThrow().teacherId();
        events.publish(new ChangeRequestDecided(request.id(), teacherId, status, LocalDateTime.now()));
    }

    private ChangeRequest pending(int changeRequestId) {
        ChangeRequest request = changeRequests.getChangeRequestById(changeRequestId).map(this::withTimes)
                .orElseThrow(() -> HttpException.notFound("Change request not found."));
        if (request.status() != RequestStatus.PENDING) throw HttpException.conflict("This request has already been reviewed.");
        return request;
    }

    private ChangeRequest withTimes(ChangeRequest request) {
        return request.withTimes(requestedTimes.getRequestedTimeByChangeRequestId(request.id()));
    }
}
