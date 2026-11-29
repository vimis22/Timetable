/**
 * Lecturer availability.
 */
module dk.sdu.timetable.availability {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.availability.AvailabilityFeature;
}
