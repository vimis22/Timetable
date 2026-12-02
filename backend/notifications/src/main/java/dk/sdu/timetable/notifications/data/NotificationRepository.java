package dk.sdu.timetable.notifications.data;

import java.util.List;
import dk.sdu.timetable.notifications.domain.Notification;
import dk.sdu.timetable.notifications.domain.NotificationInfo;

/**
 * SQL for notification.
 */
public interface NotificationRepository {
    Notification createNotification(NotificationInfo info);
    List<Notification> getNotificationByUserId(int userId);
    List<Notification> getNotificationByUserIdAndIsRead(int userId, boolean isRead);
    long countNotificationByUserIdAndIsRead(int userId, boolean isRead);
    void updateNotificationIsReadById(int notificationId);
    void updateNotificationIsReadByUserId(int userId);
}
