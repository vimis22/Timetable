/**
 * Course requirements and change requests.
 */
module dk.sdu.timetable.requests {
    requires dk.sdu.timetable.api;

    opens dk.sdu.timetable.requests.web to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.requests.RequestsFeature;
}
