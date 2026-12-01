<?php
declare(strict_types=1);

/**
 * FR-10. Every event reaches the person it concerns through two channels,
 * and this class is the only place that decides who hears about what.
 *
 * The first channel is electronic mail, which is what the requirement names.
 * The second is a notification row, shown against the bell in the top bar
 * and on the notifications page. The second exists because the first leaves
 * the campus: mail may be read hours later, filtered, or not at all, and the
 * questionnaire in Appendix A found that most respondents expect to reach
 * the system from a telephone and look at it directly.
 *
 * The channels are independent. A mail server that is refusing messages does
 * not stop the notification appearing, and the notification row is also the
 * evidence that the event happened.
 *
 * Everything here runs after the database transaction has committed, never
 * inside it, so a slow mail server cannot hold a transaction open against
 * the ticket table.
 */
final class Notifier
{
    public static function ticketCreated(array $ticket, ?int $agentId): void
    {
        Mailer::send(
            (string) $ticket['student_email'],
            sprintf('Ticket %s received', $ticket['ticket_code']),
            sprintf(
                "Dear %s,\n\n"
                . "Your request has been received and given the reference %s. "
                . "Keep it: you can use it to follow the matter.\n\n"
                . "Category: %s\nPriority: %s\nStatus: %s\n\n"
                . "Follow it at %s/track?code=%s\n",
                $ticket['student_name'], $ticket['ticket_code'],
                $ticket['category'], $ticket['priority_level'],
                $ticket['status'], APP_URL, $ticket['ticket_code']
            )
        );

        Notification::add(
            (int) $ticket['student_id'],
            'logged',
            sprintf('Ticket %s was logged', $ticket['ticket_code']),
            $agentId === null
                ? sprintf('"%s" is waiting in the %s queue for an officer.',
                    mb_substr((string) $ticket['subject'], 0, 90),
                    $ticket['dept_name'] ?? 'unit')
                : sprintf('"%s" is with an officer of the %s.',
                    mb_substr((string) $ticket['subject'], 0, 90),
                    $ticket['dept_name'] ?? 'unit'),
            '/student/tickets/' . $ticket['ticket_id'],
            (int) $ticket['ticket_id']
        );

        if ($agentId === null) {
            return;
        }

        $agent = User::find($agentId);
        if ($agent === null) {
            return;
        }

        Mailer::send(
            (string) $agent['email'],
            sprintf('Ticket %s assigned to you', $ticket['ticket_code']),
            sprintf(
                "A %s priority ticket under %s has been assigned to you.\n\n"
                . "Reference: %s\nSubject: %s\n\nOpen it at %s/agent/queue\n",
                $ticket['priority_level'], $ticket['category'],
                $ticket['ticket_code'], $ticket['subject'], APP_URL
            )
        );

        Notification::add(
            $agentId,
            'queued',
            sprintf('Ticket %s is in your queue', $ticket['ticket_code']),
            sprintf('%s (%s priority, %s).',
                mb_substr((string) $ticket['subject'], 0, 90),
                $ticket['priority_level'], $ticket['category']),
            '/agent/tickets/' . $ticket['ticket_id'],
            (int) $ticket['ticket_id']
        );
    }

    public static function statusChanged(array $ticket, string $from, string $to, array $actor): void
    {
        // The student always hears about it. The assigned officer hears about
        // it too, unless they are the one who made the change.
        Mailer::send(
            (string) $ticket['student_email'],
            sprintf('Ticket %s is now %s', $ticket['ticket_code'], $to),
            sprintf(
                "Dear %s,\n\nYour ticket %s has moved from %s to %s.\n\n"
                . "Subject: %s\n\nOpen it at %s/track?code=%s\n",
                $ticket['student_name'], $ticket['ticket_code'], $from, $to,
                $ticket['subject'], APP_URL, $ticket['ticket_code']
            )
        );

        if ((int) $ticket['student_id'] !== $actor['id']) {
            Notification::add(
                (int) $ticket['student_id'],
                'status',
                sprintf('Ticket %s is now %s', $ticket['ticket_code'], $to),
                sprintf('%s moved it from %s to %s.', $actor['name'], $from, $to),
                '/student/tickets/' . $ticket['ticket_id'],
                (int) $ticket['ticket_id']
            );
        }

        if ($ticket['agent_id'] !== null && (int) $ticket['agent_id'] !== $actor['id']) {
            $agent = User::find((int) $ticket['agent_id']);
            if ($agent !== null) {
                Mailer::send(
                    (string) $agent['email'],
                    sprintf('Ticket %s is now %s', $ticket['ticket_code'], $to),
                    sprintf("%s moved ticket %s from %s to %s.\n",
                        $actor['name'], $ticket['ticket_code'], $from, $to)
                );
            }
            Notification::add(
                (int) $ticket['agent_id'],
                'status',
                sprintf('Ticket %s is now %s', $ticket['ticket_code'], $to),
                sprintf('%s moved it from %s to %s.', $actor['name'], $from, $to),
                '/agent/tickets/' . $ticket['ticket_id'],
                (int) $ticket['ticket_id']
            );
        }
    }

    public static function commentAdded(array $ticket, array $actor, string $text): void
    {
        $toStudent = $actor['role'] !== 'Student';
        $address   = $toStudent
            ? (string) $ticket['student_email']
            : (string) (User::find((int) ($ticket['agent_id'] ?? 0))['email'] ?? '');

        if ($address === '') {
            return;
        }

        Mailer::send(
            $address,
            sprintf('New reply on ticket %s', $ticket['ticket_code']),
            sprintf("%s replied on ticket %s:\n\n%s\n\nOpen it at %s\n",
                $actor['name'], $ticket['ticket_code'],
                mb_substr($text, 0, 400), APP_URL)
        );

        // An internal note is for officers only and must not reach the
        // student by either channel; the caller does not pass one here.
        $recipient = $toStudent
            ? (int) $ticket['student_id']
            : (int) ($ticket['agent_id'] ?? 0);

        if ($recipient === 0 || $recipient === $actor['id']) {
            return;
        }

        Notification::add(
            $recipient,
            'reply',
            sprintf('New reply on ticket %s', $ticket['ticket_code']),
            sprintf('%s: %s', $actor['name'], mb_substr($text, 0, 200)),
            ($toStudent ? '/student/tickets/' : '/agent/tickets/') . $ticket['ticket_id'],
            (int) $ticket['ticket_id']
        );
    }

    /** An administrator moving a ticket from one officer to another. */
    public static function reassigned(array $ticket, array $actor, ?array $agent): void
    {
        if ($agent === null) {
            return;
        }

        Mailer::send(
            (string) $agent['email'],
            sprintf('Ticket %s assigned to you', $ticket['ticket_code']),
            sprintf("%s assigned ticket %s to you.\n\nSubject: %s\n\n"
                . "Open it at %s/agent/queue\n",
                $actor['name'], $ticket['ticket_code'], $ticket['subject'], APP_URL)
        );

        Notification::add(
            (int) $agent['user_id'],
            'queued',
            sprintf('Ticket %s was assigned to you', $ticket['ticket_code']),
            sprintf('%s assigned it to you. %s', $actor['name'],
                mb_substr((string) $ticket['subject'], 0, 90)),
            '/agent/tickets/' . $ticket['ticket_id'],
            (int) $ticket['ticket_id']
        );
    }
}
