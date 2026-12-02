package dk.sdu.timetable.course.data;

import java.util.List;
import java.util.Optional;
import java.util.Set;
import dk.sdu.timetable.course.domain.Course;
import dk.sdu.timetable.course.domain.CourseInfo;

/**
 * SQL for course and course_has_type.
 */
public interface CourseRepository {
    Course createCourse(CourseInfo info);
    Optional<Course> getCourseById(int courseId);
    Optional<Course> getCourseByCode(String code);
    List<Course> getAllCourses();
    void updateCourseById(int courseId, CourseInfo info);
    void updateHasTypeByCourseId(int courseId, Set<Integer> courseTypeIds);
    void deleteCourseById(int courseId);
}
