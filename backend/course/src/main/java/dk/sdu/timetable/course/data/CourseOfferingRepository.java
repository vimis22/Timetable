package dk.sdu.timetable.course.data;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.course.domain.CourseOffering;
import dk.sdu.timetable.course.domain.CourseOfferingInfo;

/**
 * SQL for course_offering.
 */
public interface CourseOfferingRepository {
    CourseOffering createCourseOffering(CourseOfferingInfo info);
    Optional<CourseOffering> getCourseOfferingById(int courseOfferingId);
    Optional<CourseOffering> getCourseOfferingByCourseIdAndSemesterId(int courseId, int semesterId);
    List<CourseOffering> getCourseOfferingBySemesterIdAndIsMuted(int semesterId, boolean isMuted);
    void updateCourseOfferingById(int courseOfferingId, CourseOfferingInfo info);
    void updateCourseOfferingIsMutedById(int courseOfferingId, boolean isMuted);
}
