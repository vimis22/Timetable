package dk.sdu.timetable.main.http;

import io.javalin.Javalin;
import io.javalin.http.Context;
import io.javalin.http.HandlerType;
import java.io.IOException;
import java.io.InputStream;
import java.util.Map;

/**
 * Serves the React frontend from the web module (resources under public/).
 * Unknown paths get index.html, so React Router can show the right page.
 * Works on the module path, where a resource directory cannot be listed.
 */
public final class StaticFiles {

    private static final Map<String, String> TYPES = Map.of(
            "html", "text/html; charset=utf-8", "js", "text/javascript", "css", "text/css",
            "svg", "image/svg+xml", "png", "image/png", "ico", "image/x-icon", "json", "application/json");

    public static boolean available() {
        return ClassLoader.getSystemResource("public/index.html") != null;
    }

    public void register(Javalin app) {
        app.error(404, ctx -> {
            if (ctx.method() == HandlerType.GET && !ctx.path().startsWith("/api/")) serve(ctx);
        });
    }

    private static void serve(Context ctx) throws IOException {
        String path = ctx.path().equals("/") ? "index.html" : ctx.path().substring(1);
        InputStream file = path.contains("..") ? null : ClassLoader.getSystemResourceAsStream("public/" + path);
        if (file == null) {
            path = "index.html";
            file = ClassLoader.getSystemResourceAsStream("public/index.html");
        }
        String extension = path.substring(path.lastIndexOf('.') + 1);
        try (InputStream in = file) {
            ctx.status(200).contentType(TYPES.getOrDefault(extension, "application/octet-stream")).result(in.readAllBytes());
        }
    }
}
