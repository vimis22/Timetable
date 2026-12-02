package dk.sdu.timetable.notifications;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.notifications.data.JdbcNotificationRepository;
import dk.sdu.timetable.notifications.data.NotificationRepository;
import dk.sdu.timetable.notifications.domain.DefaultNotificationService;
import dk.sdu.timetable.notifications.domain.NotificationListener;
import dk.sdu.timetable.notifications.web.NotificationHandlers;

/**
 * Entry point of the notifications module.
 */
public final class NotificationsFeature implements Feature {

    private NotificationRepository notifications;

    @Override
    public String id() {
        return "notifications";
    }

    @Override
    public Migrations migrations() {
        return Migrations.load(getClass().getModule(), "V700__notifications.sql");
    }

    @Override
    public void register(FeatureContext ctx) {
        notifications = new JdbcNotificationRepository(ctx.db());
    }

    @Override
    public void start(FeatureContext ctx) {
        new NotificationListener(notifications, () -> ctx.find(UserDirectory.class), () -> ctx.find(CourseQuery.class))
                .subscribe(ctx.events());
        new NotificationHandlers(new DefaultNotificationService(notifications)).register(ctx.router());
    }

    @Override
    public void stop() {
    }
}
