package dk.sdu.timetable.main.http;

import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.log.SystemLog;
import io.javalin.Javalin;

/**
 * Turns exceptions into JSON error responses: { "message": "..." }.
 */
public final class ErrorMapper {

    public record ErrorBody(String message) {
    }

    private final SystemLog log;

    public ErrorMapper(SystemLog log) {
        this.log = log;
    }

    public void register(Javalin app) {
        app.exception(HttpException.class, (e, ctx) -> ctx.status(e.status()).json(new ErrorBody(e.getMessage())));
        app.exception(IllegalArgumentException.class, (e, ctx) -> ctx.status(400).json(new ErrorBody(e.getMessage())));
        app.exception(Exception.class, (e, ctx) -> {
            log.error("http", ctx.method() + " " + ctx.path() + " failed", e);
            ctx.status(500).json(new ErrorBody("Something went wrong. Please try again."));
        });
    }
}
