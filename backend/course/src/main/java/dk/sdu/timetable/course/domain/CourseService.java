package dk.sdu.timetable.course.domain;

import java.util.Set;

/**
 * Course catalog use cases. Called by: Admin.
 */
public interface CourseService {
    Course createCourse(CourseInfo info);
    void updateCourseById(int courseId, CourseInfo info);
    void updateHasTypeByCourseId(int courseId, Set<Integer> courseTypeIds);   // lecture, exercise, ...
    void deleteCourseById(int courseId);   // blocked if the course has offerings
}
