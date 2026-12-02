package dk.sdu.timetable.systemlog.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.systemlog.domain.LogEntry;
import dk.sdu.timetable.systemlog.domain.LogEntryInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDateTime;
import java.util.List;

/**
 * LogEntryRepository with plain SQL.
 */
public final class JdbcLogEntryRepository implements LogEntryRepository {

    private static final String SELECT = "SELECT * FROM log_entry ";

    private final Database db;

    public JdbcLogEntryRepository(Database db) {
        this.db = db;
    }

    @Override
    public LogEntry createLogEntry(LogEntryInfo info) {
        return db.inTransaction(tx -> {
            int id = tx.insert("INSERT INTO log_entry (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)",
                    info.userId(), info.action(), info.entityType(), info.entityId(), info.details());
            return tx.one(SELECT + "WHERE log_entry_id = ?", JdbcLogEntryRepository::map, id).orElseThrow();
        });
    }

    @Override
    public List<LogEntry> getAllLogEntries(int limit) {
        return db.read(tx -> tx.list(SELECT + "ORDER BY created_at DESC, log_entry_id DESC LIMIT ?", JdbcLogEntryRepository::map, limit));
    }

    @Override
    public List<LogEntry> getLogEntryByEntityTypeAndEntityId(String entityType, int entityId) {
        return db.read(tx -> tx.list(SELECT + "WHERE entity_type = ? AND entity_id = ? ORDER BY created_at DESC",
                JdbcLogEntryRepository::map, entityType, entityId));
    }

    @Override
    public List<LogEntry> getLogEntryByUserId(int userId) {
        return db.read(tx -> tx.list(SELECT + "WHERE user_id = ? ORDER BY created_at DESC", JdbcLogEntryRepository::map, userId));
    }

    private static LogEntry map(ResultSet row) throws SQLException {
        return new LogEntry(row.getInt("log_entry_id"), row.getObject("user_id", Integer.class), row.getString("action"),
                row.getString("entity_type"), row.getObject("entity_id", Integer.class), row.getString("details"),
                row.getObject("created_at", LocalDateTime.class));
    }
}
