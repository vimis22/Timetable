package dk.sdu.timetable.api.module;

import java.util.Optional;
import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.log.SystemLog;

/**
 * What main hands to a feature: database, log, events, router and service lookup.
 */
public interface FeatureContext {
    Database db();
    SystemLog log();
    EventBus events();
    Router router();
    Optional<String> config(String key);
    <T> void publish(Class<T> type, T implementation);
    <T> Optional<T> find(Class<T> type);
}
