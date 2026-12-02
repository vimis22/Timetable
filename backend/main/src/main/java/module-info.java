/**
 * Composition root: starts the web server and loads all modules through ServiceLoader.
 */
module dk.sdu.timetable.main {
    requires dk.sdu.timetable.api;
    requires io.javalin;
    requires com.fasterxml.jackson.databind;
    requires com.fasterxml.jackson.datatype.jsr310;

    uses dk.sdu.timetable.api.module.Feature;
    uses dk.sdu.timetable.api.data.Database;
    uses dk.sdu.timetable.api.log.SystemLog;
    uses dk.sdu.timetable.api.security.AuthService;

    opens dk.sdu.timetable.main.http to com.fasterxml.jackson.databind;   // login body and error JSON
}
