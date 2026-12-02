package dk.sdu.timetable.main.bootstrap;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.log.SystemLog;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.main.http.AuthGuard;
import dk.sdu.timetable.main.http.JavalinRouter;
import io.javalin.Javalin;
import java.util.LinkedHashMap;
import java.util.Map;
import java.util.ServiceLoader;

/**
 * Finds all Feature modules and starts them in three steps:
 * 1. register (publish services), 2. run all migrations, 3. start (routes, events, look-ups).
 */
public final class FeatureLoader {

    private final Database db;
    private final SystemLog log;
    private final EventBus events;
    private final Javalin app;
    private final AuthGuard guard;

    public FeatureLoader(Database db, SystemLog log, EventBus events, Javalin app, AuthGuard guard) {
        this.db = db;
        this.log = log;
        this.events = events;
        this.app = app;
        this.guard = guard;
    }

    public void loadAndStart() {
        ServiceRegistry registry = new ServiceRegistry();
        Map<Feature, FeatureContext> features = new LinkedHashMap<>();
        for (Feature feature : ServiceLoader.load(Feature.class)) {
            JavalinRouter router = new JavalinRouter(app, "/api/" + feature.id(), guard);
            features.put(feature, new DefaultFeatureContext(db, log, events, router, registry));
        }

        features.forEach(Feature::register);
        db.migrate(features.keySet().stream().map(Feature::migrations).toList());
        features.forEach(Feature::start);

        Runtime.getRuntime().addShutdownHook(new Thread(() -> features.keySet().forEach(Feature::stop)));
        log.info("main", "Loaded modules: " + features.keySet().stream().map(Feature::id).toList());
    }
}
