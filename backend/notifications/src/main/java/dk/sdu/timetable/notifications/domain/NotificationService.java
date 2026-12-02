package dk.sdu.timetable.notifications.domain;

import java.util.List;

/**
 * Notification use cases. Called by: all roles (own notifications).
 */
public interface NotificationService {
    List<Notification> getNotificationByUserId(int userId);
    List<Notification> getNotificationByUserIdAndIsRead(int userId, boolean isRead);
    long countNotificationByUserIdAndIsRead(int userId, boolean isRead);
    void updateNotificationIsReadById(int notificationId);   // mark one as read
    void updateNotificationIsReadByUserId(int userId);   // mark all as read
}
