package dk.sdu.timetable.course.data;

import java.util.List;
import dk.sdu.timetable.course.domain.CourseType;
import dk.sdu.timetable.course.domain.CourseTypeInfo;

/**
 * SQL for course_type.
 */
public interface CourseTypeRepository {
    CourseType createCourseType(CourseTypeInfo info);
    List<CourseType> getAllCourseTypes();
    void deleteCourseTypeById(int courseTypeId);
}
