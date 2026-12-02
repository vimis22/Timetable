package dk.sdu.timetable.api.http;

import dk.sdu.timetable.api.security.CurrentUser;
import dk.sdu.timetable.api.security.Role;
import java.util.Set;

/**
 * Who may call a route. main checks this before the handler runs.
 */
public record Access(boolean loginRequired, Set<Role> roles) {

    public static final Access PUBLIC = new Access(false, Set.of());
    public static final Access LOGGED_IN = new Access(true, Set.of());

    public static Access roles(Role... roles) {
        return new Access(true, Set.of(roles));
    }

    /** True if the given user (null = not logged in) may call the route. */
    public boolean allows(CurrentUser user) {
        if (!loginRequired) return true;
        if (user == null) return false;
        return roles.isEmpty() || roles.contains(user.role());
    }
}
