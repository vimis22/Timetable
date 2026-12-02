package dk.sdu.timetable.user.domain;

import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.model.UserRef;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.user.data.UserRepository;
import java.util.UUID;

/**
 * User administration rules.
 */
public final class DefaultUserService implements UserService {

    private final UserRepository users;
    private final PasswordHasher hasher;

    public DefaultUserService(UserRepository users, PasswordHasher hasher) {
        this.users = users;
        this.hasher = hasher;
    }

    /** New users get a random password; the admin sets a real one with resetUserPasswordById. */
    @Override
    public UserRef createUser(UserInfo info, Role role) {
        validate(info);
        if (users.getUserByUsername(info.username()).isPresent()) {
            throw HttpException.conflict("The username " + info.username() + " is already taken.");
        }
        User user = users.createUser(info, hasher.hash(UUID.randomUUID().toString()));
        users.updateUserRoleById(user.id(), role);
        return users.getUserById(user.id()).orElseThrow().toRef();
    }

    @Override
    public void updateUserById(int userId, UserInfo info) {
        validate(info);
        User existing = find(userId);
        users.getUserByUsername(info.username())
                .filter(other -> other.id() != existing.id())
                .ifPresent(other -> { throw HttpException.conflict("The username " + info.username() + " is already taken."); });
        users.updateUserById(userId, info);
    }

    @Override
    public void updateUserRoleById(int userId, Role role) {
        find(userId);
        users.updateUserRoleById(userId, role);
    }

    @Override
    public void deactivateUserById(int userId) {
        find(userId);
        users.updateUserIsActiveById(userId, false);
    }

    @Override
    public void activateUserById(int userId) {
        find(userId);
        users.updateUserIsActiveById(userId, true);
    }

    @Override
    public void resetUserPasswordById(int userId, String newPassword) {
        if (newPassword == null || newPassword.length() < 8) {
            throw HttpException.badRequest("The password must be at least 8 characters.");
        }
        find(userId);
        users.updateUserPasswordHashById(userId, hasher.hash(newPassword));
    }

    private User find(int userId) {
        return users.getUserById(userId).orElseThrow(() -> HttpException.notFound("User not found."));
    }

    private static void validate(UserInfo info) {
        if (isBlank(info.username()) || isBlank(info.firstName()) || isBlank(info.lastName())) {
            throw HttpException.badRequest("Username, first name and last name are required.");
        }
    }

    private static boolean isBlank(String value) {
        return value == null || value.isBlank();
    }
}
