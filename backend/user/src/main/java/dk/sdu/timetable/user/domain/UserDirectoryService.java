package dk.sdu.timetable.user.domain;

import dk.sdu.timetable.api.model.UserRef;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.user.data.UserRepository;
import java.util.List;
import java.util.Optional;

/**
 * Read access to users for other modules.
 */
public final class UserDirectoryService implements UserDirectory {

    private final UserRepository users;

    public UserDirectoryService(UserRepository users) {
        this.users = users;
    }

    @Override
    public Optional<UserRef> getUserById(int userId) {
        return users.getUserById(userId).map(User::toRef);
    }

    @Override
    public List<UserRef> getUserByRole(Role role) {
        return users.getUserByRole(role).stream().filter(User::active).map(User::toRef).toList();
    }
}
