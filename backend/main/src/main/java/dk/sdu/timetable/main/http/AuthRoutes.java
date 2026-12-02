package dk.sdu.timetable.main.http;

import dk.sdu.timetable.api.security.AuthService;
import dk.sdu.timetable.api.security.CurrentUser;
import io.javalin.Javalin;
import io.javalin.http.Context;
import io.javalin.http.Cookie;
import io.javalin.http.SameSite;

/**
 * Login, logout and "who am I". Sessions live in main; checking the password is done by AuthService (user module).
 */
public final class AuthRoutes {

    public record Credentials(String username, String password) {
    }

    private final AuthService auth;
    private final SessionStore sessions;

    public AuthRoutes(AuthService auth, SessionStore sessions) {
        this.auth = auth;
        this.sessions = sessions;
    }

    public void register(Javalin app) {
        app.post("/api/user/login", this::login);
        app.post("/api/user/logout", this::logout);
        app.get("/api/user/me", this::me);
    }

    private void login(Context ctx) {
        Credentials credentials = ctx.bodyAsClass(Credentials.class);
        CurrentUser user = auth.authenticateUserByUsernameAndPassword(credentials.username(), credentials.password())
                .orElse(null);
        if (user == null) {
            ctx.status(401).json(new ErrorMapper.ErrorBody("Invalid username or password."));
            return;
        }
        String sessionId = sessions.create(user.id());
        ctx.cookie(cookie(AuthGuard.SESSION_COOKIE, sessionId, true));
        ctx.cookie(cookie(CsrfFilter.CSRF_COOKIE, sessions.find(sessionId).orElseThrow().csrfToken(), false));
        ctx.json(user);
    }

    private void logout(Context ctx) {
        sessions.delete(ctx.cookie(AuthGuard.SESSION_COOKIE));
        ctx.removeCookie(AuthGuard.SESSION_COOKIE, "/");
        ctx.removeCookie(CsrfFilter.CSRF_COOKIE, "/");
        ctx.status(204);
    }

    private void me(Context ctx) {
        var session = sessions.find(ctx.cookie(AuthGuard.SESSION_COOKIE));
        CurrentUser user = session.flatMap(s -> auth.getActiveUserById(s.userId())).orElse(null);
        if (user == null) {
            ctx.contentType("application/json").result("null");
            return;
        }
        ctx.json(user);
    }

    private static Cookie cookie(String name, String value, boolean httpOnly) {
        Cookie cookie = new Cookie(name, value);
        cookie.setPath("/");
        cookie.setHttpOnly(httpOnly);
        cookie.setSameSite(SameSite.LAX);
        return cookie;
    }
}
