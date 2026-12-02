package dk.sdu.timetable.notifications.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.notifications.domain.Notification;
import dk.sdu.timetable.notifications.domain.NotificationInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDateTime;
import java.util.List;

/**
 * NotificationRepository with plain SQL.
 */
public final class JdbcNotificationRepository implements NotificationRepository {

    private static final String SELECT = "SELECT * FROM notification ";
    private static final String NEWEST_FIRST = " ORDER BY created_at DESC, notification_id DESC";

    private final Database db;

    public JdbcNotificationRepository(Database db) {
        this.db = db;
    }

    @Override
    public Notification createNotification(NotificationInfo info) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO notification (user_id, change_request_id, session_id, title, message, type) VALUES (?, ?, ?, ?, ?, ?)",
                info.userId(), info.changeRequestId(), info.sessionId(), info.title(), info.message(), info.type()));
        return db.read(tx -> tx.one(SELECT + "WHERE notification_id = ?", JdbcNotificationRepository::map, id)).orElseThrow();
    }

    @Override
    public List<Notification> getNotificationByUserId(int userId) {
        return db.read(tx -> tx.list(SELECT + "WHERE user_id = ?" + NEWEST_FIRST, JdbcNotificationRepository::map, userId));
    }

    @Override
    public List<Notification> getNotificationByUserIdAndIsRead(int userId, boolean isRead) {
        return db.read(tx -> tx.list(SELECT + "WHERE user_id = ? AND is_read = ?" + NEWEST_FIRST,
                JdbcNotificationRepository::map, userId, isRead));
    }

    @Override
    public long countNotificationByUserIdAndIsRead(int userId, boolean isRead) {
        return db.read(tx -> tx.one("SELECT count(*) FROM notification WHERE user_id = ? AND is_read = ?",
                row -> row.getLong(1), userId, isRead)).orElse(0L);
    }

    @Override
    public void updateNotificationIsReadById(int notificationId) {
        db.inTransaction(tx -> tx.update("UPDATE notification SET is_read = TRUE WHERE notification_id = ?", notificationId));
    }

    @Override
    public void updateNotificationIsReadByUserId(int userId) {
        db.inTransaction(tx -> tx.update("UPDATE notification SET is_read = TRUE WHERE user_id = ?", userId));
    }

    private static Notification map(ResultSet row) throws SQLException {
        return new Notification(row.getInt("notification_id"), row.getInt("user_id"),
                row.getObject("change_request_id", Integer.class), row.getObject("session_id", Integer.class),
                row.getString("title"), row.getString("message"), row.getString("type"), row.getBoolean("is_read"),
                row.getObject("created_at", LocalDateTime.class));
    }
}
