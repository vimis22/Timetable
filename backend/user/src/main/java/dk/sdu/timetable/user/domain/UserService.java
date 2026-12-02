package dk.sdu.timetable.user.domain;

import dk.sdu.timetable.api.model.UserRef;
import dk.sdu.timetable.api.security.Role;

/**
 * User administration use cases. Called by: Admin.
 */
public interface UserService {
    UserRef createUser(UserInfo info, Role role);
    void updateUserById(int userId, UserInfo info);   // name, email, work phone
    void updateUserRoleById(int userId, Role role);
    void deactivateUserById(int userId);   // users are deactivated, not deleted
    void activateUserById(int userId);
    void resetUserPasswordById(int userId, String newPassword);   // replaces reset_admin_password.php
}
