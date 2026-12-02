package dk.sdu.timetable.systemlog;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.systemlog.data.JdbcLogEntryRepository;
import dk.sdu.timetable.systemlog.data.LogEntryRepository;

/**
 * Entry point of the systemlog module: owns the log_entry table and records domain events.
 */
public final class SystemLogFeature implements Feature {

    private LogEntryRepository repository;

    @Override
    public String id() {
        return "systemlog";
    }

    @Override
    public Migrations migrations() {
        return Migrations.load(getClass().getModule(), "V800__systemlog.sql");
    }

    @Override
    public void register(FeatureContext ctx) {
        repository = new JdbcLogEntryRepository(ctx.db());
    }

    @Override
    public void start(FeatureContext ctx) {
        new AuditListener(repository).subscribe(ctx.events());
        ctx.router().get("/entries", Access.roles(Role.ADMIN), request -> repository.getAllLogEntries(100));
    }

    @Override
    public void stop() {
    }
}
