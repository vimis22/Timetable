package dk.sdu.timetable.main.http;

import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.http.Request;
import dk.sdu.timetable.api.security.CurrentUser;
import io.javalin.http.Context;
import java.util.Optional;

/**
 * Request backed by a Javalin Context.
 */
final class JavalinRequest implements Request {

    private final Context ctx;
    private final Optional<CurrentUser> user;

    JavalinRequest(Context ctx, Optional<CurrentUser> user) {
        this.ctx = ctx;
        this.user = user;
    }

    @Override
    public String pathParam(String name) {
        return ctx.pathParam(name);
    }

    @Override
    public Optional<String> query(String name) {
        return Optional.ofNullable(ctx.queryParam(name)).filter(value -> !value.isBlank());
    }

    @Override
    public <T> T body(Class<T> type) {
        return ctx.bodyAsClass(type);
    }

    @Override
    public CurrentUser user() {
        return user.orElseThrow(() -> new HttpException(401, "Please log in."));
    }

    @Override
    public Optional<CurrentUser> userIfPresent() {
        return user;
    }
}
