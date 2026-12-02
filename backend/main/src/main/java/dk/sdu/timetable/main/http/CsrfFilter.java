package dk.sdu.timetable.main.http;

import dk.sdu.timetable.api.http.HttpException;
import io.javalin.Javalin;
import io.javalin.http.HandlerType;

/**
 * Rejects state-changing API requests without a valid CSRF token.
 * The token is sent as a cookie at login; the frontend copies it into the X-CSRF-Token header.
 */
public final class CsrfFilter {

    static final String CSRF_COOKIE = "csrf_token";
    private static final String HEADER = "X-CSRF-Token";

    private final SessionStore sessions;

    public CsrfFilter(SessionStore sessions) {
        this.sessions = sessions;
    }

    public void register(Javalin app) {
        app.before("/api/*", ctx -> {
            if (ctx.method() == HandlerType.GET || ctx.path().equals("/api/user/login")) return;
            var session = sessions.find(ctx.cookie(AuthGuard.SESSION_COOKIE));
            if (session.isPresent() && !session.get().csrfToken().equals(ctx.header(HEADER))) {
                throw HttpException.forbidden("The form expired. Please refresh the page and try again.");
            }
        });
    }
}
