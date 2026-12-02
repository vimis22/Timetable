package dk.sdu.timetable.course.data;

import dk.sdu.timetable.course.domain.CourseType;
import dk.sdu.timetable.course.domain.CourseTypeInfo;
import java.util.List;

/**
 * SQL for course_type.
 */
public interface CourseTypeRepository {
    CourseType createCourseType(CourseTypeInfo info);
    List<CourseType> getAllCourseTypes();
    List<CourseType> getCourseTypeByCourseId(int courseId);   // via course_has_type
    void deleteCourseTypeById(int courseTypeId);
}
