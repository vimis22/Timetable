package dk.sdu.timetable.user.domain;

/**
 * Input for creating or updating a user.
 */
public record UserInfo(String username, String firstName, String middleName, String lastName,
                       String email, String workPhone) {
}
