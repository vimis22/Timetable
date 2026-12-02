package dk.sdu.timetable.main.bootstrap;

import java.util.Map;
import java.util.Optional;
import java.util.concurrent.ConcurrentHashMap;

/**
 * Holds the services features publish to each other (ctx.publish / ctx.find).
 */
final class ServiceRegistry {

    private final Map<Class<?>, Object> services = new ConcurrentHashMap<>();

    <T> void publish(Class<T> type, T implementation) {
        services.put(type, implementation);
    }

    <T> Optional<T> find(Class<T> type) {
        return Optional.ofNullable(type.cast(services.get(type)));
    }
}
