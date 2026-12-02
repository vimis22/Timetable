package dk.sdu.timetable.api.query;

import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;
import dk.sdu.timetable.api.model.ClassroomClosureRef;
import dk.sdu.timetable.api.model.TeacherAbsenceRef;
import dk.sdu.timetable.api.model.WeeklySlot;

/**
 * Read access to availability and absences. Implemented by availability; used by conflicts, scheduling.
 */
public interface AvailabilityQuery {
    boolean isTeacherAvailableByTeacherIdAndPeriod(int teacherId, LocalDateTime from, LocalDateTime to);
    boolean isClassroomAvailableByClassroomIdAndPeriod(int classroomId, LocalDateTime from, LocalDateTime to);
    List<WeeklySlot> getTeacherAvailabilityByTeacherId(int teacherId);
    List<WeeklySlot> getClassroomAvailabilityByClassroomId(int classroomId);
    List<TeacherAbsenceRef> getTeacherAbsenceByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    List<ClassroomClosureRef> getClassroomClosureByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to);
}
