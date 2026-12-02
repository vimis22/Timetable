/**
 * The built React frontend (resources under public/). main serves these files.
 */
module dk.sdu.timetable.web {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.web.WebFeature;
}
