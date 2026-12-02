package dk.sdu.timetable.notifications.web;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.http.Response;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.notifications.domain.NotificationService;

/**
 * HTTP endpoints of the notifications module (/api/notifications/...). Every user sees only their own.
 */
public final class NotificationHandlers {

    record CountView(long unread) {
    }

    private final NotificationService service;

    public NotificationHandlers(NotificationService service) {
        this.service = service;
    }

    public void register(Router router) {
        router.get("/mine", Access.LOGGED_IN, request -> request.query("unread").map(Boolean::parseBoolean).orElse(false)
                ? service.getNotificationByUserIdAndIsRead(request.user().id(), false)
                : service.getNotificationByUserId(request.user().id()));
        router.get("/mine/count", Access.LOGGED_IN, request ->
                new CountView(service.countNotificationByUserIdAndIsRead(request.user().id(), false)));
        router.post("/{id}/read", Access.LOGGED_IN, request -> {
            int id = Integer.parseInt(request.pathParam("id"));
            boolean own = service.getNotificationByUserId(request.user().id()).stream().anyMatch(n -> n.id() == id);
            if (!own) throw HttpException.notFound("Notification not found.");
            service.updateNotificationIsReadById(id);
            return Response.noContent();
        });
        router.post("/mine/read-all", Access.LOGGED_IN, request -> {
            service.updateNotificationIsReadByUserId(request.user().id());
            return Response.noContent();
        });
    }
}
