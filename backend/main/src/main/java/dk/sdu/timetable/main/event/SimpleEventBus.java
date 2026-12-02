package dk.sdu.timetable.main.event;

import dk.sdu.timetable.api.event.DomainEvent;
import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.log.SystemLog;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.CopyOnWriteArrayList;
import java.util.function.Consumer;

/**
 * In-process EventBus. Listeners run right away; a failing listener is logged and does not stop the others.
 */
public final class SimpleEventBus implements EventBus {

    private final Map<Class<?>, List<Consumer<DomainEvent>>> listeners = new ConcurrentHashMap<>();
    private final SystemLog log;

    public SimpleEventBus(SystemLog log) {
        this.log = log;
    }

    @Override
    public void publish(DomainEvent event) {
        for (Consumer<DomainEvent> listener : listeners.getOrDefault(event.getClass(), List.of())) {
            try {
                listener.accept(event);
            } catch (RuntimeException e) {
                log.error("events", "Listener failed for " + event.getClass().getSimpleName(), e);
            }
        }
    }

    @Override
    public <E extends DomainEvent> void subscribe(Class<E> type, Consumer<E> listener) {
        listeners.computeIfAbsent(type, t -> new CopyOnWriteArrayList<>()).add(event -> listener.accept(type.cast(event)));
    }
}
