package dk.sdu.timetable.systemlog.data;

import java.util.List;
import dk.sdu.timetable.systemlog.domain.LogEntry;
import dk.sdu.timetable.systemlog.domain.LogEntryInfo;

/**
 * SQL for log_entry.
 */
public interface LogEntryRepository {
    LogEntry createLogEntry(LogEntryInfo info);
    List<LogEntry> getAllLogEntries(int limit);   // newest first
    List<LogEntry> getLogEntryByEntityTypeAndEntityId(String entityType, int entityId);   // "who moved session 42?"
    List<LogEntry> getLogEntryByUserId(int userId);
}
