package dk.sdu.timetable.api.query;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.api.model.CourseOfferingRef;
import dk.sdu.timetable.api.model.CourseRef;
import dk.sdu.timetable.api.model.CourseTypeRef;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SemesterRef;

/**
 * Read access to courses, semesters and offerings. Implemented by course; used by requests, scheduling, page.
 */
public interface CourseQuery {
    List<CourseTypeRef> getAllCourseTypes();
    Optional<CourseRef> getCourseById(int courseId);
    Optional<CourseOfferingRef> getCourseOfferingById(int courseOfferingId);
    Optional<SemesterRef> getSemesterByCode(SemesterCode code);
    List<CourseOfferingRef> getCourseOfferingBySemesterCode(SemesterCode code);   // not muted
    List<CourseOfferingRef> getCourseOfferingByTeacherIdAndSemesterCode(int teacherId, SemesterCode code);
    List<Integer> getTeachesByCourseOfferingId(int courseOfferingId);   // teacher ids
    boolean existsTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    List<CourseTypeRef> getHasTypeByCourseId(int courseId);   // lecture, exercise, ... of a course
}
