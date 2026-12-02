package dk.sdu.timetable.availability.data;

import java.time.LocalDate;
import java.util.List;
import dk.sdu.timetable.availability.domain.TeacherAbsence;
import dk.sdu.timetable.availability.domain.TeacherAbsenceInfo;

/**
 * SQL for teacher_absence.
 */
public interface TeacherAbsenceRepository {
    TeacherAbsence createTeacherAbsence(TeacherAbsenceInfo info);
    List<TeacherAbsence> getTeacherAbsenceByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    void deleteTeacherAbsenceById(int teacherAbsenceId);
}
