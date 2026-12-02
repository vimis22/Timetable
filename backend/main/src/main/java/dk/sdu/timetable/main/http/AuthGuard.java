package dk.sdu.timetable.main.http;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.security.AuthService;
import dk.sdu.timetable.api.security.CurrentUser;
import io.javalin.http.Context;
import java.util.Optional;

/**
 * Finds the logged-in user of a request and checks a route's Access rule.
 */
public final class AuthGuard {

    static final String SESSION_COOKIE = "SID";

    private final AuthService auth;
    private final SessionStore sessions;

    public AuthGuard(AuthService auth, SessionStore sessions) {
        this.auth = auth;
        this.sessions = sessions;
    }

    Optional<CurrentUser> currentUser(Context ctx) {
        return sessions.find(ctx.cookie(SESSION_COOKIE))
                .flatMap(session -> auth.getActiveUserById(session.userId()));
    }

    /** Throws 401 (not logged in) or 403 (wrong role) when the user may not call the route. */
    Optional<CurrentUser> check(Context ctx, Access access) {
        Optional<CurrentUser> user = currentUser(ctx);
        if (access.allows(user.orElse(null))) return user;
        if (user.isEmpty()) throw new HttpException(401, "Please log in.");
        throw HttpException.forbidden("You do not have access to this page.");
    }
}
