/**
 * Detection of room, lecturer and time conflicts.
 */
module dk.sdu.timetable.conflicts {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.conflicts.ConflictsFeature;
}
