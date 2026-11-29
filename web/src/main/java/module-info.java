/**
 * Serves the built React frontend (resources under public/).
 */
module dk.sdu.timetable.web {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.web.WebFeature;
}
