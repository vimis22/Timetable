package dk.sdu.timetable.main;

import dk.sdu.timetable.main.bootstrap.Application;

/**
 * Application entry point.
 * Run: java -p dist/target/mods -m dk.sdu.timetable.main/dk.sdu.timetable.main.Main
 */
public final class Main {

    private Main() {
    }

    public static void main(String[] args) {
        int port = Integer.parseInt(System.getenv().getOrDefault("PORT", "8080"));
        new Application().start(port);
    }
}
