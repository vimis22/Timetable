package dk.sdu.timetable.notifications.domain;

import dk.sdu.timetable.notifications.data.NotificationRepository;
import java.util.List;

/**
 * A user's own notifications.
 */
public final class DefaultNotificationService implements NotificationService {

    private final NotificationRepository notifications;

    public DefaultNotificationService(NotificationRepository notifications) {
        this.notifications = notifications;
    }

    @Override
    public List<Notification> getNotificationByUserId(int userId) {
        return notifications.getNotificationByUserId(userId);
    }

    @Override
    public List<Notification> getNotificationByUserIdAndIsRead(int userId, boolean isRead) {
        return notifications.getNotificationByUserIdAndIsRead(userId, isRead);
    }

    @Override
    public long countNotificationByUserIdAndIsRead(int userId, boolean isRead) {
        return notifications.countNotificationByUserIdAndIsRead(userId, isRead);
    }

    @Override
    public void updateNotificationIsReadById(int notificationId) {
        notifications.updateNotificationIsReadById(notificationId);
    }

    @Override
    public void updateNotificationIsReadByUserId(int userId) {
        notifications.updateNotificationIsReadByUserId(userId);
    }
}
