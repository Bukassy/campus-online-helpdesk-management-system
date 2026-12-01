<?php
declare(strict_types=1);

/**
 * The in-application half of FR-10.
 *
 * Every action here is scoped to the signed-in person by the query itself
 * rather than by a check beforehand, so putting somebody else's
 * notification number in the address bar matches no row instead of matching
 * a row that is then refused.
 */
final class NotificationController extends Controller
{
    public function index(): void
    {
        $actor      = Auth::requirePermission('notification.view');
        $unreadOnly = ($_GET['show'] ?? '') === 'unread';
        $page       = max(1, (int) ($_GET['page'] ?? 1));

        $result = Notification::page($actor['id'], $page, 20, $unreadOnly);

        $this->render('notifications/index', [
            'result'     => $result,
            'unreadOnly' => $unreadOnly,
            'unread'     => Notification::unreadCount($actor['id']),
        ], 'Notifications');
    }

    /**
     * Opening a notification marks it read and sends the person on to the
     * thing it is about, which is the only reason they clicked it.
     */
    public function open(string $id): void
    {
        $actor = Auth::requirePermission('notification.view');
        $row   = Notification::find((int) $id, $actor['id']);

        if ($row === null) {
            $this->notFound();
        }

        Notification::markRead((int) $id, $actor['id']);
        $this->redirect($row['link'] !== '' ? (string) $row['link'] : '/notifications');
    }

    public function markAll(): void
    {
        $actor = Auth::requirePermission('notification.view');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $n = Notification::markAllRead($actor['id']);
        Flash::set($n === 0
            ? 'There was nothing unread.'
            : $n . ($n === 1 ? ' notification' : ' notifications') . ' marked as read.');
        $this->redirect('/notifications');
    }

    /**
     * The count beside the bell, polled by the same script that refreshes
     * the dashboard. It returns a number and nothing else: a dropdown that
     * carried ticket subjects would put them in a response that is cached
     * more loosely than a page.
     */
    public function count(): void
    {
        $actor = Auth::user();
        if ($actor === null) {
            $this->json(['unread' => 0], 401);
        }
        $this->json(['unread' => Notification::unreadCount($actor['id'])]);
    }
}
