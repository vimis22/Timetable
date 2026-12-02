/**
 * The schedule: weekly session series and the concrete sessions made from them.
 */
module dk.sdu.timetable.scheduling {
    requires dk.sdu.timetable.api;

    opens dk.sdu.timetable.scheduling.web to com.fasterxml.jackson.databind;
    opens dk.sdu.timetable.scheduling.domain to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.scheduling.SchedulingFeature;
}
