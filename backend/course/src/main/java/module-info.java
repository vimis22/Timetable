/**
 * Course catalog, semesters, offerings and teacher assignment.
 */
module dk.sdu.timetable.course {
    requires dk.sdu.timetable.api;

    opens dk.sdu.timetable.course.web to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.course.CourseFeature;
}
