package dk.sdu.timetable.main.bootstrap;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.log.SystemLog;
import dk.sdu.timetable.api.module.FeatureContext;
import java.util.Optional;

/**
 * FeatureContext handed to each feature.
 */
final class DefaultFeatureContext implements FeatureContext {

    private final Database db;
    private final SystemLog log;
    private final EventBus events;
    private final Router router;
    private final ServiceRegistry registry;

    DefaultFeatureContext(Database db, SystemLog log, EventBus events, Router router, ServiceRegistry registry) {
        this.db = db;
        this.log = log;
        this.events = events;
        this.router = router;
        this.registry = registry;
    }

    @Override
    public Database db() {
        return db;
    }

    @Override
    public SystemLog log() {
        return log;
    }

    @Override
    public EventBus events() {
        return events;
    }

    @Override
    public Router router() {
        return router;
    }

    /** Reads configuration from environment variables: "requirements.deadline" -> REQUIREMENTS_DEADLINE. */
    @Override
    public Optional<String> config(String key) {
        return Optional.ofNullable(System.getenv(key.toUpperCase().replace('.', '_')));
    }

    @Override
    public <T> void publish(Class<T> type, T implementation) {
        registry.publish(type, implementation);
    }

    @Override
    public <T> Optional<T> find(Class<T> type) {
        return registry.find(type);
    }
}
