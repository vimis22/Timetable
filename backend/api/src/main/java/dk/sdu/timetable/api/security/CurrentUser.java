package dk.sdu.timetable.api.security;

/**
 * The logged-in user.
 */
public record CurrentUser(int id, String username, String fullName, Role role) {
}
