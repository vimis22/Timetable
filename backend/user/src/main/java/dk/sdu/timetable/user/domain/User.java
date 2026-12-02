package dk.sdu.timetable.user.domain;

import dk.sdu.timetable.api.model.UserRef;
import dk.sdu.timetable.api.security.Role;

/**
 * A user (row in app_user). The role comes from the admin, planner or teacher table.
 */
public record User(int id, String username, String passwordHash, String firstName, String middleName,
                   String lastName, String email, String workPhone, boolean active, Role role) {

    public String fullName() {
        return middleName == null || middleName.isBlank()
                ? firstName + " " + lastName
                : firstName + " " + middleName + " " + lastName;
    }

    public UserRef toRef() {
        return new UserRef(id, username, fullName(), email, workPhone, role);
    }
}
