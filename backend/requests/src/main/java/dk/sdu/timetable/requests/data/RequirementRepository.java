package dk.sdu.timetable.requests.data;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.requests.domain.Requirement;
import dk.sdu.timetable.requests.domain.RequirementInfo;

/**
 * SQL for requirement.
 */
public interface RequirementRepository {
    Requirement createRequirement(RequirementInfo info);
    Optional<Requirement> getRequirementById(int requirementId);
    Optional<Requirement> getRequirementByTeacherIdAndCourseOfferingIdAndCourseTypeId(int teacherId, int courseOfferingId, int courseTypeId);
    List<Requirement> getRequirementByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    List<Requirement> getRequirementByTeacherIdAndSemesterId(int teacherId, int semesterId);
    List<Requirement> getRequirementByCourseOfferingId(int courseOfferingId);
    List<Requirement> getRequirementBySemesterId(int semesterId);
    void updateRequirementById(int requirementId, RequirementInfo info);   // only when a change request is approved
}
