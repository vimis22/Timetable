package dk.sdu.timetable.course.domain;

/**
 * Assigning teachers to course offerings. Called by: Admin.
 */
public interface TeachingService {
    void createTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    void deleteTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
}
