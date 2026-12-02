package dk.sdu.timetable.availability.data;

import dk.sdu.timetable.availability.domain.ClassroomClosure;
import dk.sdu.timetable.availability.domain.ClassroomClosureInfo;
import java.time.LocalDate;
import java.util.List;

/**
 * SQL for classroom_closure.
 */
public interface ClassroomClosureRepository {
    ClassroomClosure createClassroomClosure(ClassroomClosureInfo info);
    List<ClassroomClosure> getClassroomClosureByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to);
    void deleteClassroomClosureById(int classroomClosureId);
}
