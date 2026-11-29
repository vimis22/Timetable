/**
 * Login, sessions, roles and user administration.
 */
module dk.sdu.timetable.user {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.user.UserFeature;
    provides dk.sdu.timetable.api.security.AuthService with dk.sdu.timetable.user.domain.SessionAuthService;
}
