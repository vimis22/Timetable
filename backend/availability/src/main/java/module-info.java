/**
 * Weekly availability and one-off absences of teachers and classrooms.
 */
module dk.sdu.timetable.availability {
    requires dk.sdu.timetable.api;

    opens dk.sdu.timetable.availability.web to com.fasterxml.jackson.databind;
    opens dk.sdu.timetable.availability.domain to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.availability.AvailabilityFeature;
}
