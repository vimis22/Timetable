package dk.sdu.timetable.web;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;

/**
 * Marks the frontend as installed. The files in public/ are served by main as static files;
 * without this module the backend runs as a pure API.
 */
public final class WebFeature implements Feature {

    @Override
    public String id() {
        return "web";
    }

    @Override
    public Migrations migrations() {
        return Migrations.none();
    }

    @Override
    public void register(FeatureContext ctx) {
    }

    @Override
    public void start(FeatureContext ctx) {
        ctx.log().info("web", "Frontend installed");
    }

    @Override
    public void stop() {
    }
}
