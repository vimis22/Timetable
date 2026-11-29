/**
 * Course requirements and change requests.
 */
module dk.sdu.timetable.requests {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.requests.RequestsFeature;
}
