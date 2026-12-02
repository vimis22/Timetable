package dk.sdu.timetable.requests.domain;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.api.model.SemesterCode;

/**
 * Requirement use cases. Called by: Teacher.
 */
public interface RequirementService {
    // One requirement per teacher, course offering and course type. Locked once created.
    Requirement createRequirement(RequirementInfo info);   // also creates its Preferred_Time and Needs_Equipment rows
    Optional<Requirement> getRequirementById(int requirementId);
    List<Requirement> getRequirementByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    List<Requirement> getRequirementByTeacherIdAndSemesterCode(int teacherId, SemesterCode code);
}
