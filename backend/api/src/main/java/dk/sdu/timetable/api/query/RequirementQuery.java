package dk.sdu.timetable.api.query;

import java.util.List;
import dk.sdu.timetable.api.model.RequestStatus;
import dk.sdu.timetable.api.model.RequirementRef;
import dk.sdu.timetable.api.model.SemesterCode;

/**
 * Read access to course requirements. Implemented by requests; used by scheduling, page.
 */
public interface RequirementQuery {
    List<RequirementRef> getRequirementBySemesterCode(SemesterCode code);
    List<RequirementRef> getRequirementByCourseOfferingId(int courseOfferingId);
    long countChangeRequestByStatus(RequestStatus status);   // dashboard: pending requests
}
