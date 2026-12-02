package dk.sdu.timetable.course.data;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.course.domain.ScheduleStatus;
import dk.sdu.timetable.course.domain.Semester;
import dk.sdu.timetable.course.domain.SemesterInfo;

/**
 * SQL for semester.
 */
public interface SemesterRepository {
    Semester createSemester(SemesterInfo info);
    Optional<Semester> getSemesterById(int semesterId);
    Optional<Semester> getSemesterByCode(SemesterCode code);
    List<Semester> getAllSemesters();
    void updateSemesterById(int semesterId, SemesterInfo info);
    void updateSemesterScheduleStatusById(int semesterId, ScheduleStatus status);   // DRAFT / PUBLISHED
}
