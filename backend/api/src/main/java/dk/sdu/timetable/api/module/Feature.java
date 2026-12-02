package dk.sdu.timetable.api.module;

import dk.sdu.timetable.api.data.Migrations;

/**
 * Contract every pluggable module implements; discovered by main through ServiceLoader.
 */
public interface Feature {
    String id();
    Migrations migrations();
    void register(FeatureContext ctx);   // phase 1: publish own services
    void start(FeatureContext ctx);      // phase 2: routes, events, look up others
    void stop();
}
