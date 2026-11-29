/**
 * Dashboard data for each role.
 */
module dk.sdu.timetable.page {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.page.PageFeature;
}
