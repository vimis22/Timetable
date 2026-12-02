package dk.sdu.timetable.main.bootstrap;

import com.fasterxml.jackson.databind.ObjectMapper;
import com.fasterxml.jackson.databind.SerializationFeature;
import com.fasterxml.jackson.datatype.jsr310.JavaTimeModule;
import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.log.SystemLog;
import dk.sdu.timetable.api.security.AuthService;
import dk.sdu.timetable.main.event.SimpleEventBus;
import dk.sdu.timetable.main.http.AuthGuard;
import dk.sdu.timetable.main.http.AuthRoutes;
import dk.sdu.timetable.main.http.CsrfFilter;
import dk.sdu.timetable.main.http.ErrorMapper;
import dk.sdu.timetable.main.http.SessionStore;
import dk.sdu.timetable.main.http.StaticFiles;
import io.javalin.Javalin;
import io.javalin.json.JavalinJackson;
import java.util.ServiceLoader;

/**
 * Wires the application together. Main knows no feature module by name:
 * everything is found through ServiceLoader.
 */
public final class Application {

    public void start(int port) {
        Database db = required(Database.class);
        SystemLog log = required(SystemLog.class);
        AuthService auth = required(AuthService.class);

        Javalin app = Javalin.create(config -> {
            config.showJavalinBanner = false;
            config.jsonMapper(new JavalinJackson(objectMapper(), false));
        });

        SessionStore sessions = new SessionStore();
        AuthGuard guard = new AuthGuard(auth, sessions);
        new FeatureLoader(db, log, new SimpleEventBus(log), app, guard).loadAndStart();
        new AuthRoutes(auth, sessions).register(app);
        new CsrfFilter(sessions).register(app);
        new ErrorMapper(log).register(app);
        if (StaticFiles.available()) new StaticFiles().register(app);

        app.start(port);
        log.info("main", "Running on http://localhost:" + port);
    }

    private static <T> T required(Class<T> type) {
        return ServiceLoader.load(type).findFirst()
                .orElseThrow(() -> new IllegalStateException("No module provides " + type.getSimpleName()));
    }

    private static ObjectMapper objectMapper() {
        return new ObjectMapper()
                .registerModule(new JavaTimeModule())
                .disable(SerializationFeature.WRITE_DATES_AS_TIMESTAMPS);
    }
}
