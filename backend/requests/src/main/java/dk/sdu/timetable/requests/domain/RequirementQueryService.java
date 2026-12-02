package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.model.RequestStatus;
import dk.sdu.timetable.api.model.RequirementRef;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RequirementQuery;
import dk.sdu.timetable.requests.data.ChangeRequestRepository;
import dk.sdu.timetable.requests.data.RequirementRepository;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.function.Supplier;

/**
 * Read access to requirements for other modules.
 */
public final class RequirementQueryService implements RequirementQuery {

    private final RequirementRepository requirements;
    private final ChangeRequestRepository changeRequests;
    private final DefaultRequirementService details;
    private final Supplier<CourseQuery> courses;

    public RequirementQueryService(RequirementRepository requirements, ChangeRequestRepository changeRequests,
                                   DefaultRequirementService details, Supplier<CourseQuery> courses) {
        this.requirements = requirements;
        this.changeRequests = changeRequests;
        this.details = details;
        this.courses = courses;
    }

    @Override
    public List<RequirementRef> getRequirementBySemesterCode(SemesterCode code) {
        return courses.get().getSemesterByCode(code)
                .map(semester -> requirements.getRequirementBySemesterId(semester.id()))
                .orElse(List.of()).stream().map(this::toRef).toList();
    }

    @Override
    public List<RequirementRef> getRequirementByCourseOfferingId(int courseOfferingId) {
        return requirements.getRequirementByCourseOfferingId(courseOfferingId).stream().map(this::toRef).toList();
    }

    @Override
    public long countChangeRequestByStatus(RequestStatus status) {
        return changeRequests.countChangeRequestByStatus(status);
    }

    private RequirementRef toRef(Requirement plain) {
        Requirement r = details.withDetails(plain);
        Map<Integer, Integer> equipment = new LinkedHashMap<>();
        r.equipment().forEach(e -> equipment.put(e.equipmentId(), e.quantity()));
        return new RequirementRef(r.id(), r.teacherId(), r.courseOfferingId(), r.courseTypeId(), r.roomTypeId(), r.buildingId(),
                r.minimumCapacity(), r.seatColumns(), r.preferredTimes().stream().map(PreferredTime::slot).toList(), equipment);
    }
}
