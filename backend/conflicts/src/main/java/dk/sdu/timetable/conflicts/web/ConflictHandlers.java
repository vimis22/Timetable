package dk.sdu.timetable.conflicts.web;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.api.query.ConflictQuery;
import dk.sdu.timetable.api.security.Role;

/**
 * HTTP endpoints of the conflicts module (/api/conflicts/...).
 */
public final class ConflictHandlers {

    private final ConflictQuery query;

    public ConflictHandlers(ConflictQuery query) {
        this.query = query;
    }

    public void register(Router router) {
        Access planning = Access.roles(Role.PLANNER, Role.ADMIN);
        // Check a move before it is saved (used while dragging in the schedule).
        router.post("/check", planning, request -> query.getConflictBySessionCandidate(request.body(SessionCandidate.class)));
        router.get("", planning, request -> query.getConflictBySemesterCode(SemesterCode.of(request.query("semester").orElse(null))));
    }
}
