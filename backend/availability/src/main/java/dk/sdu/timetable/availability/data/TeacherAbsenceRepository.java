package dk.sdu.timetable.availability.data;

import dk.sdu.timetable.availability.domain.TeacherAbsence;
import dk.sdu.timetable.availability.domain.TeacherAbsenceInfo;
import java.time.LocalDate;
import java.util.List;
import java.util.Optional;

/**
 * SQL for teacher_absence.
 */
public interface TeacherAbsenceRepository {
    TeacherAbsence createTeacherAbsence(TeacherAbsenceInfo info);
    Optional<TeacherAbsence> getTeacherAbsenceById(int teacherAbsenceId);
    List<TeacherAbsence> getTeacherAbsenceByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    void deleteTeacherAbsenceById(int teacherAbsenceId);
}
