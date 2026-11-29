/**
 * Timetable generation.
 */
module dk.sdu.timetable.scheduling {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.scheduling.SchedulingFeature;
}
