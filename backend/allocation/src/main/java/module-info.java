/**
 * Classrooms and room allocation.
 */
module dk.sdu.timetable.allocation {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.allocation.AllocationFeature;
}
