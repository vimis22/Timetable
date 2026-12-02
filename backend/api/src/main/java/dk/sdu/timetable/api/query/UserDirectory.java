package dk.sdu.timetable.api.query;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.api.model.UserRef;
import dk.sdu.timetable.api.security.Role;

/**
 * Read access to users. Implemented by user; used by course, requests, page.
 */
public interface UserDirectory {
    Optional<UserRef> getUserById(int userId);
    List<UserRef> getUserByRole(Role role);   // e.g. all teachers for "Assign Lecturer"
}
