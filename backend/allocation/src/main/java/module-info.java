/**
 * Buildings, classrooms and equipment.
 */
module dk.sdu.timetable.allocation {
    requires dk.sdu.timetable.api;

    opens dk.sdu.timetable.allocation.web to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.allocation.AllocationFeature;
}
