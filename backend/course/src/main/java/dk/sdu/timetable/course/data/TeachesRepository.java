package dk.sdu.timetable.course.data;

import java.util.List;
import dk.sdu.timetable.course.domain.Teaches;

/**
 * SQL for teaches (relationship Teaches, M:N).
 */
public interface TeachesRepository {
    void createTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    boolean existsTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    List<Teaches> getTeachesByCourseOfferingId(int courseOfferingId);
    List<Teaches> getTeachesByTeacherIdAndSemesterId(int teacherId, int semesterId);
    void deleteTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
}
