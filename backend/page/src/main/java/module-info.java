/**
 * Dashboard data for each role, collected through the other modules' query interfaces.
 */
module dk.sdu.timetable.page {
    requires dk.sdu.timetable.api;

    opens dk.sdu.timetable.page.domain to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.page.PageFeature;
}
