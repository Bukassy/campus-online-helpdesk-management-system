<?php
declare(strict_types=1);

/**
 * Server side validation. The same checks run in the browser for a quick
 * answer, but the decision is taken here: client side validation is a
 * courtesy to the user, never a control.
 *
 * Every message states both what is wrong and what to do about it, which is
 * what NFR-06 asks for.
 */
final class Validator
{
    /** @return string[] */
    public static function checkRegistration(array $d): array
    {
        $errors = [];

        if ($d['identifier_no'] === '') {
            $errors[] = 'Enter your matriculation number, for example 236362.';
        } elseif (!preg_match('/^[A-Za-z0-9\/\-]{4,30}$/', $d['identifier_no'])) {
            $errors[] = 'That matriculation number does not look right. Use only '
                . 'letters, digits, a slash or a hyphen.';
        }

        if ($d['full_name'] === '') {
            $errors[] = 'Enter your full name as it appears on your record.';
        } elseif (mb_strlen($d['full_name']) < 3) {
            $errors[] = 'Your full name looks too short. Enter your surname and '
                . 'first name.';
        }

        if ($d['email'] === '') {
            $errors[] = 'Enter your e-mail address so we can notify you.';
        } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'That e-mail address is not valid. Check for a missing '
                . '@ or a typing error.';
        }

        if (mb_strlen((string) $d['password']) < 8) {
            $errors[] = 'Your password must be at least eight characters. Use a '
                . 'phrase you will remember rather than a short word.';
        } elseif ($d['password'] !== ($d['confirm'] ?? $d['password'])) {
            $errors[] = 'The two passwords do not match. Type them again.';
        }

        return $errors;
    }

    /**
     * The profile form. Narrower than registration: the matriculation or staff
     * number cannot be changed here, so it is not checked, and the password
     * fields are only present when the person is changing the password.
     *
     * @return string[]
     */
    public static function checkProfile(array $d): array
    {
        $errors = [];

        if ($d['full_name'] === '') {
            $errors[] = 'Enter your full name as it appears on your record.';
        } elseif (mb_strlen($d['full_name']) < 3) {
            $errors[] = 'Your full name looks too short. Enter your surname and '
                . 'first name.';
        }

        if ($d['email'] === '') {
            $errors[] = 'Enter an e-mail address. Notifications are sent to it.';
        } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'That e-mail address is not valid. Check for a missing '
                . '@ or a typing error.';
        }

        if (($d['current'] ?? '') === '') {
            $errors[] = 'Enter your current password to confirm the change. '
                . 'This stops somebody using an unattended screen to take over '
                . 'your account.';
        }

        return $errors;
    }

    /**
     * Changing a password. The current one is demanded even though the person
     * is already signed in, for the same reason as above.
     *
     * @return string[]
     */
    public static function checkPasswordChange(array $d): array
    {
        $errors = [];

        if (($d['current'] ?? '') === '') {
            $errors[] = 'Enter your current password.';
        }

        if (mb_strlen((string) ($d['password'] ?? '')) < 8) {
            $errors[] = 'Your new password must be at least eight characters. '
                . 'Use a phrase you will remember rather than a short word.';
        } elseif (($d['password'] ?? '') !== ($d['confirm'] ?? '')) {
            $errors[] = 'The two new passwords do not match. Type them again.';
        } elseif (($d['password'] ?? '') === ($d['current'] ?? '')) {
            $errors[] = 'The new password is the same as the current one. '
                . 'Choose a different one.';
        }

        return $errors;
    }

    /**
     * Staff registration. Everything registration asks for, plus the role, the
     * unit an officer belongs to, and the institutional code that stands in for
     * the administrator who would otherwise have had to create the account.
     *
     * @return string[]
     */
    public static function checkStaffRegistration(array $d): array
    {
        $errors = [];

        if ($d['identifier_no'] === '') {
            $errors[] = 'Enter your staff number, for example STF/2041.';
        } elseif (!preg_match('/^[A-Za-z0-9\/\-]{4,30}$/', $d['identifier_no'])) {
            $errors[] = 'That staff number does not look right. Use only '
                . 'letters, digits, a slash or a hyphen.';
        }

        if ($d['full_name'] === '') {
            $errors[] = 'Enter the full name of the member of staff.';
        } elseif (mb_strlen($d['full_name']) < 3) {
            $errors[] = 'That full name looks too short. Enter a surname and a '
                . 'first name.';
        }

        if ($d['email'] === '') {
            $errors[] = 'Enter a work e-mail address.';
        } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'That e-mail address is not valid. Check for a missing '
                . '@ or a typing error.';
        }

        if (!in_array($d['role_type'] ?? '', ['Agent', 'Admin'], true)) {
            $errors[] = 'Choose whether this account is a support officer or an '
                . 'administrator.';
        }

        // An officer without a unit has no queue to be routed work from, so the
        // unit is required for that role and ignored for an administrator, who
        // sees every unit.
        if (($d['role_type'] ?? '') === 'Agent' && (int) ($d['dept_id'] ?? 0) <= 0) {
            $errors[] = 'Choose the support unit this officer belongs to. '
                . 'Tickets are routed to a unit, so an officer without one '
                . 'would never be assigned any work.';
        }

        if (mb_strlen((string) $d['password']) < 8) {
            $errors[] = 'The password must be at least eight characters. Use a '
                . 'phrase that will be remembered rather than a short word.';
        } elseif ($d['password'] !== ($d['confirm'] ?? $d['password'])) {
            $errors[] = 'The two passwords do not match. Type them again.';
        }

        if (($d['staff_code'] ?? '') === '') {
            $errors[] = 'Enter the staff registration code. It is held by the '
                . 'Help Desk administrator, not printed anywhere.';
        }

        return $errors;
    }

    /** @return string[] */
    public static function checkTicket(array $d): array
    {
        $errors = [];

        if ($d['category'] === '') {
            $errors[] = 'Choose a category so the request reaches the right office.';
        } elseif (!Categories::isKnown($d['category'])) {
            $errors[] = 'Choose a category from the list. The one submitted is '
                . 'not one this system handles.';
        }

        if ($d['subject'] === '') {
            $errors[] = 'Enter a subject. One short line describing the problem '
                . 'is enough.';
        } elseif (mb_strlen($d['subject']) > 150) {
            $errors[] = 'The subject is too long. Keep it under 150 characters '
                . 'and put the detail in the description.';
        }

        if (mb_strlen($d['description']) < 15) {
            $errors[] = 'Describe the problem in a sentence or two. A description '
                . 'of under fifteen characters gives the officer nothing to work on.';
        }

        if (!in_array($d['priority'], ['Low', 'Medium', 'High'], true)) {
            $errors[] = 'Choose how urgent this is: Low, Medium or High.';
        }

        return $errors;
    }

    /**
     * A date range for the analytics page. Anything unparseable falls back to
     * the last thirty days rather than raising, because a bad query string
     * should not be able to break a report.
     *
     * @return array{0:string, 1:string}
     */
    public static function dateRange(?string $from, ?string $to): array
    {
        $f = $from !== null && $from !== '' ? strtotime($from) : false;
        $t = $to   !== null && $to   !== '' ? strtotime($to)   : false;

        if ($f === false) {
            $f = strtotime('-30 days');
        }
        if ($t === false) {
            $t = time();
        }
        if ($t < $f) {
            [$f, $t] = [$t, $f];
        }

        // The upper bound is exclusive, so push it to the start of the next
        // day. Otherwise a ticket raised at 14:00 on the end date is missed.
        return [date('Y-m-d 00:00:00', $f), date('Y-m-d 00:00:00', $t + 86400)];
    }
}
