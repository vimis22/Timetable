package dk.sdu.timetable.api.event;

import java.time.LocalDateTime;

/**
 * Something that happened in a module.
 */
public interface DomainEvent {
    LocalDateTime occurredAt();
}
