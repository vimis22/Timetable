/**
 * Shared contracts (interfaces, records, events). Every other module requires only this one.
 */
module dk.sdu.timetable.api {
    requires transitive java.sql;

    exports dk.sdu.timetable.api.module;
    exports dk.sdu.timetable.api.http;
    exports dk.sdu.timetable.api.data;
    exports dk.sdu.timetable.api.log;
    exports dk.sdu.timetable.api.security;
    exports dk.sdu.timetable.api.event;
    exports dk.sdu.timetable.api.query;
    exports dk.sdu.timetable.api.i18n;
    exports dk.sdu.timetable.api.model;
}
