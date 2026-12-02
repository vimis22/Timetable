package dk.sdu.timetable.user;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.user.data.JdbcUserRepository;
import dk.sdu.timetable.user.data.UserRepository;
import dk.sdu.timetable.user.domain.DefaultUserService;
import dk.sdu.timetable.user.domain.PasswordHasher;
import dk.sdu.timetable.user.domain.UserDirectoryService;
import dk.sdu.timetable.user.web.UserHandlers;

/**
 * Entry point of the user module.
 */
public final class UserFeature implements Feature {

    private DefaultUserService service;
    private UserDirectory directory;

    @Override
    public String id() {
        return "user";
    }

    @Override
    public Migrations migrations() {
        return Migrations.load(getClass().getModule(), "V100__user.sql");
    }

    @Override
    public void register(FeatureContext ctx) {
        UserRepository users = new JdbcUserRepository(ctx.db());
        service = new DefaultUserService(users, new PasswordHasher());
        directory = new UserDirectoryService(users);
        ctx.publish(UserDirectory.class, directory);
    }

    @Override
    public void start(FeatureContext ctx) {
        new UserHandlers(service, directory).register(ctx.router());
    }

    @Override
    public void stop() {
    }
}
