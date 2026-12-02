package dk.sdu.timetable.user.web;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.http.Response;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.user.domain.UserInfo;
import dk.sdu.timetable.user.domain.UserService;

/**
 * HTTP endpoints of the user module (/api/user/...). Login and logout are handled by main.
 */
public final class UserHandlers {

    record RoleBody(Role role) {
    }

    record PasswordBody(String password) {
    }

    record UserBody(String username, String firstName, String middleName, String lastName,
                    String email, String workPhone, Role role) {

        UserInfo toInfo() {
            return new UserInfo(username, firstName, middleName, lastName, email, workPhone);
        }
    }

    private final UserService service;
    private final UserDirectory directory;

    public UserHandlers(UserService service, UserDirectory directory) {
        this.service = service;
        this.directory = directory;
    }

    public void register(Router router) {
        Access admin = Access.roles(Role.ADMIN);

        router.post("/users", admin, request -> {
            UserBody body = request.body(UserBody.class);
            return Response.created(service.createUser(body.toInfo(), body.role()));
        });
        router.get("/users", Access.roles(Role.ADMIN, Role.PLANNER), request -> {
            Role role = request.query("role").map(Role::valueOf)
                    .orElseThrow(() -> HttpException.badRequest("Choose a role."));
            return directory.getUserByRole(role);
        });
        router.put("/users/{id}", admin, request -> {
            service.updateUserById(id(request.pathParam("id")), request.body(UserBody.class).toInfo());
            return Response.noContent();
        });
        router.put("/users/{id}/role", admin, request -> {
            service.updateUserRoleById(id(request.pathParam("id")), request.body(RoleBody.class).role());
            return Response.noContent();
        });
        router.post("/users/{id}/password", admin, request -> {
            service.resetUserPasswordById(id(request.pathParam("id")), request.body(PasswordBody.class).password());
            return Response.noContent();
        });
        router.post("/users/{id}/deactivate", admin, request -> {
            service.deactivateUserById(id(request.pathParam("id")));
            return Response.noContent();
        });
        router.post("/users/{id}/activate", admin, request -> {
            service.activateUserById(id(request.pathParam("id")));
            return Response.noContent();
        });
    }

    private static int id(String value) {
        return Integer.parseInt(value);
    }
}
