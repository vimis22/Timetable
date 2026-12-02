package dk.sdu.timetable.course.domain;

import java.util.Set;

/**
 * Semester and offering use cases. Called by: Admin.
 */
public interface SemesterService {
    Semester createSemester(SemesterInfo info);   // term, year, dates, deadline
    CourseOffering createCourseOfferingByCourseIdAndSemesterId(int courseId, int semesterId);   // "Add Course"
    void createCourseOfferingBySemesterIdAndCourseIds(int semesterId, Set<Integer> courseIds);   // "Add All Courses"
    void updateSemesterById(int semesterId, SemesterInfo info);
    void updateCourseOfferingById(int courseOfferingId, CourseOfferingInfo info);   // student count
    void muteCourseOfferingById(int courseOfferingId);
    void unmuteCourseOfferingById(int courseOfferingId);
}
