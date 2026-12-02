package dk.sdu.timetable.availability.domain;

import java.util.List;
import dk.sdu.timetable.api.model.WeeklySlot;

/**
 * Availability and absence use cases.
 */
public interface AvailabilityService {
    // called by: Teacher (own) and Planner
    TeacherAbsence createTeacherAbsence(TeacherAbsenceInfo info);   // sends TeacherAbsenceRegistered
    void updateTeacherAvailabilityByTeacherId(int teacherId, List<WeeklySlot> slots);   // replaces the whole week
    void deleteTeacherAbsenceById(int teacherAbsenceId);

    // called by: Admin, Planner
    ClassroomClosure createClassroomClosure(ClassroomClosureInfo info);
    void updateClassroomAvailabilityByClassroomId(int classroomId, List<WeeklySlot> slots);
    void deleteClassroomClosureById(int classroomClosureId);
}
