package dk.sdu.timetable.scheduling;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.ConflictQuery;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RoomQuery;
import dk.sdu.timetable.api.query.ScheduleQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.scheduling.data.JdbcSessionRepository;
import dk.sdu.timetable.scheduling.data.JdbcSessionSeriesRepository;
import dk.sdu.timetable.scheduling.data.SessionRepository;
import dk.sdu.timetable.scheduling.data.SessionSeriesRepository;
import dk.sdu.timetable.scheduling.domain.DefaultScheduleService;
import dk.sdu.timetable.scheduling.domain.DefaultSessionGenerator;
import dk.sdu.timetable.scheduling.domain.ScheduleQueryService;
import dk.sdu.timetable.scheduling.web.ScheduleHandlers;
import java.util.function.Supplier;

/**
 * Entry point of the scheduling module. Needs the course module (CourseQuery); conflicts is optional.
 */
public final class SchedulingFeature implements Feature {

    private SessionSeriesRepository series;
    private SessionRepository sessions;
    private ScheduleQueryService query;

    @Override
    public String id() {
        return "scheduling";
    }

    @Override
    public Migrations migrations() {
        return Migrations.load(getClass().getModule(), "V600__scheduling.sql");
    }

    @Override
    public void register(FeatureContext ctx) {
        series = new JdbcSessionSeriesRepository(ctx.db());
        sessions = new JdbcSessionRepository(ctx.db());
        query = new ScheduleQueryService(series, sessions, courses(ctx));
        ctx.publish(ScheduleQuery.class, query);
    }

    @Override
    public void start(FeatureContext ctx) {
        var service = new DefaultScheduleService(series, sessions, new DefaultSessionGenerator(), courses(ctx),
                () -> ctx.find(ConflictQuery.class), ctx.events());
        new ScheduleHandlers(service, query, courses(ctx), () -> ctx.find(RoomQuery.class), () -> ctx.find(UserDirectory.class))
                .register(ctx.router());
    }

    @Override
    public void stop() {
    }

    private static Supplier<CourseQuery> courses(FeatureContext ctx) {
        return () -> ctx.find(CourseQuery.class)
                .orElseThrow(() -> new IllegalStateException("The scheduling module needs the course module"));
    }
}
