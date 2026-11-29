/**
 * Composition root: starts the web server and loads all modules through ServiceLoader.
 */
module dk.sdu.timetable.main {
    requires dk.sdu.timetable.api;
    requires io.javalin;
    requires com.fasterxml.jackson.databind;

    uses dk.sdu.timetable.api.module.Feature;
    uses dk.sdu.timetable.api.data.Database;
    uses dk.sdu.timetable.api.log.SystemLog;
    uses dk.sdu.timetable.api.security.AuthService;
}
