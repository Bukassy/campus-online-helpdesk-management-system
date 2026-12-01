<?php
declare(strict_types=1);

final class HomeController extends Controller
{
    /**
     * The public front of the service.
     *
     * Somebody already signed in is sent to their own work, because they did
     * not come here to read about the help desk. Everybody else gets the
     * page that explains it: what it is for, what can be logged, how long it
     * takes, and the two ways in. A sign in form as the front door tells a
     * first time visitor nothing at all.
     */
    public function index(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::home((string) $_SESSION['role']));
        }

        $this->renderPublic('public/home', [
            'units'      => Department::all(true),
            'categories' => Categories::grouped(),
            'articles'   => FaqArticle::popular(6),
            'stats'      => Ticket::publicStats(),
        ], 'Campus Help Desk');
    }

    public function about(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::home((string) $_SESSION['role']));
        }
        $this->renderPublic('public/about', [
            'units' => Department::all(true),
        ], 'About the help desk');
    }

    public function help(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::home((string) $_SESSION['role']));
        }
        $this->renderPublic('public/help', [
            'categories' => Categories::grouped(),
        ], 'How it works');
    }

    public function contact(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::home((string) $_SESSION['role']));
        }
        $this->renderPublic('public/contact', [
            'units' => Department::all(true),
        ], 'Contact the help desk');
    }

    /**
     * Polled by the dashboard once a minute so a change appears without a
     * reload. Section 4.3.5 explains why this is polling rather than a
     * connection held open per user: shared hosting does not support one.
     */
    public function updates(): void
    {
        $actor = Auth::user();
        if ($actor === null) {
            $this->json(['signed_in' => false], 401);
        }

        $this->json([
            'signed_in' => true,
            'counts'    => Ticket::counts($actor),
            'fresh'     => TicketComment::newSince(
                $actor['id'], $actor['role'], $_SESSION['seen_until'] ?? null),
            'at'        => date('c'),
        ]);
    }
}
