package dk.sdu.timetable.user.data;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.user.domain.User;
import dk.sdu.timetable.user.domain.UserInfo;

/**
 * SQL for app_user, admin, planner and teacher.
 */
public interface UserRepository {
    User createUser(UserInfo info, String passwordHash);
    Optional<User> getUserById(int userId);
    Optional<User> getUserByUsername(String username);
    List<User> getUserByRole(Role role);
    void updateUserById(int userId, UserInfo info);
    void updateUserPasswordHashById(int userId, String passwordHash);
    void updateUserIsActiveById(int userId, boolean isActive);
    void updateUserRoleById(int userId, Role role);   // moves the user between admin/planner/teacher
}
