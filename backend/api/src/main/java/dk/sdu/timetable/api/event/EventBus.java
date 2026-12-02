package dk.sdu.timetable.api.event;

import java.util.function.Consumer;

/**
 * Publishes events and delivers them to subscribers. Implemented by main.
 */
public interface EventBus {
    void publish(DomainEvent event);
    <E extends DomainEvent> void subscribe(Class<E> type, Consumer<E> listener);
}
