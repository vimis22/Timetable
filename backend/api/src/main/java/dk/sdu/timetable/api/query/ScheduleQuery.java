package dk.sdu.timetable.api.query;

import java.time.LocalDate;
import java.util.List;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SessionRef;

/**
 * Read access to the schedule. Implemented by scheduling; used by conflicts, page, allocation.
 */
public interface ScheduleQuery {
    List<SessionRef> getSessionBySemesterCode(SemesterCode code);
    List<SessionRef> getSessionByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    List<SessionRef> getSessionByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to);
}
