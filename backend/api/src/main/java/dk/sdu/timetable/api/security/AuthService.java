package dk.sdu.timetable.api.security;

import java.util.Optional;

/**
 * Authenticates users. Implemented by user; used by main.
 */
public interface AuthService {
    Optional<CurrentUser> authenticateUserByUsernameAndPassword(String username, String password);
    Optional<CurrentUser> getActiveUserById(int userId);
}
