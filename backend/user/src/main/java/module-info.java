/**
 * Login, roles and user administration.
 */
module dk.sdu.timetable.user {
    requires dk.sdu.timetable.api;

    uses dk.sdu.timetable.api.data.Database;

    opens dk.sdu.timetable.user.web to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.user.UserFeature;
    provides dk.sdu.timetable.api.security.AuthService with dk.sdu.timetable.user.domain.SessionAuthService;
}
