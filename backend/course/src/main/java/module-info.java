/**
 * Course catalog, semesters, offerings and lecturer assignment.
 */
module dk.sdu.timetable.course {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.course.CourseFeature;
}
