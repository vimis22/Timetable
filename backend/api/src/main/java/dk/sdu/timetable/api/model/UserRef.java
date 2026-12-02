package dk.sdu.timetable.api.model;

import dk.sdu.timetable.api.security.Role;

/**
 * Basic user information shared between modules.
 */
public record UserRef(int id, String username, String fullName, String email, String workPhone, Role role) {
}
