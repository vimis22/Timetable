package dk.sdu.timetable.main.http;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.Handler;
import dk.sdu.timetable.api.http.Request;
import dk.sdu.timetable.api.http.Response;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.security.CurrentUser;
import io.javalin.Javalin;
import io.javalin.http.Context;
import io.javalin.http.HandlerType;
import java.util.Optional;

/**
 * Adapts the api Router to Javalin. Features never see Javalin.
 * Paths are relative to /api/{feature-id}; path parameters are written {name}.
 */
public final class JavalinRouter implements Router {

    private final Javalin app;
    private final String prefix;
    private final AuthGuard guard;

    public JavalinRouter(Javalin app, String prefix, AuthGuard guard) {
        this.app = app;
        this.prefix = prefix;
        this.guard = guard;
    }

    @Override
    public void get(String path, Access access, Handler handler) {
        add(HandlerType.GET, path, access, handler);
    }

    @Override
    public void post(String path, Access access, Handler handler) {
        add(HandlerType.POST, path, access, handler);
    }

    @Override
    public void put(String path, Access access, Handler handler) {
        add(HandlerType.PUT, path, access, handler);
    }

    @Override
    public void delete(String path, Access access, Handler handler) {
        add(HandlerType.DELETE, path, access, handler);
    }

    private void add(HandlerType method, String path, Access access, Handler handler) {
        app.addHttpHandler(method, prefix + path, ctx -> {
            Optional<CurrentUser> user = guard.check(ctx, access);
            write(ctx, handler.handle(new JavalinRequest(ctx, user)));
        });
    }

    private static void write(Context ctx, Object result) {
        if (result instanceof Response response) {
            ctx.status(response.status());
            if (response.body() != null) ctx.json(response.body());
        } else if (result == null) {
            ctx.status(204);
        } else {
            ctx.json(result);
        }
    }
}
