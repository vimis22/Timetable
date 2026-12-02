package dk.sdu.timetable.user.domain;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.security.AuthService;
import dk.sdu.timetable.api.security.CurrentUser;
import dk.sdu.timetable.user.data.JdbcUserRepository;
import dk.sdu.timetable.user.data.UserRepository;
import java.util.Optional;
import java.util.ServiceLoader;

/**
 * Checks usernames and passwords. Created by ServiceLoader, so it finds the Database itself.
 */
public final class SessionAuthService implements AuthService {

    private final PasswordHasher hasher = new PasswordHasher();
    private UserRepository users;

    @Override
    public Optional<CurrentUser> authenticateUserByUsernameAndPassword(String username, String password) {
        if (username == null || password == null) return Optional.empty();
        return users().getUserByUsername(username.trim())
                .filter(user -> user.active() && user.role() != null)
                .filter(user -> hasher.matches(password, user.passwordHash()))
                .map(SessionAuthService::toCurrentUser);
    }

    @Override
    public Optional<CurrentUser> getActiveUserById(int userId) {
        return users().getUserById(userId)
                .filter(user -> user.active() && user.role() != null)
                .map(SessionAuthService::toCurrentUser);
    }

    private synchronized UserRepository users() {
        if (users == null) {
            Database db = ServiceLoader.load(Database.class).findFirst()
                    .orElseThrow(() -> new IllegalStateException("No Database module installed"));
            users = new JdbcUserRepository(db);
        }
        return users;
    }

    private static CurrentUser toCurrentUser(User user) {
        return new CurrentUser(user.id(), user.username(), user.fullName(), user.role());
    }
}
