<?php
declare(strict_types=1);

/**
 * A person's own account. Every role reaches the same two screens, because
 * the thing being edited is the same record whoever is signed in.
 *
 * What may be changed here is deliberately narrow. A name and an e-mail
 * address are personal facts and belong to the person. A matriculation or
 * staff number, a role and a unit are institutional facts: changing one is an
 * administrative act and happens on the Staff accounts screen, not here. If
 * a student could edit their own role, FR-02 would be worth nothing.
 */
final class ProfileController extends Controller
{
    private const COST = ['cost' => 12];

    public function show(): void
    {
        $actor = Auth::requirePermission('profile.manage');
        $user  = User::find($actor['id']);

        if ($user === null) {
            // The row was deleted while the session was still alive.
            Flash::set('That account no longer exists.', 'warning');
            $this->redirect('/logout');
        }

        $this->render('profile/edit', [
            'user'    => $user,
            'summary' => User::ticketSummary($actor['id'], $actor['role']),
            'errors'  => [],
            'pwdErrors' => [],
            'old'     => [],
        ], 'My profile');
    }

    public function save(): void
    {
        Csrf::verify($_POST['csrf_token'] ?? null);
        $actor = Auth::requirePermission('profile.manage');

        match ($_POST['action'] ?? '') {
            'details'  => $this->saveDetails($actor),
            'password' => $this->savePassword($actor),
            default    => $this->redirect('/profile'),
        };
    }

    private function saveDetails(array $actor): void
    {
        $data = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email'     => strtolower(trim($_POST['email'] ?? '')),
            'current'   => $_POST['current'] ?? '',
        ];

        $errors = Validator::checkProfile($data);

        // The current password is demanded even though a session already
        // exists. An unattended signed-in screen is the commonest way an
        // account is taken over, and changing the address on the account is
        // how the taking is made permanent.
        if ($errors === [] && !User::passwordMatches($actor['id'], $data['current'])) {
            $errors[] = 'That is not your current password, so nothing was '
                . 'changed.';
        }

        if ($errors === []
            && User::emailTakenByOther($data['email'], $actor['id'])) {
            $errors[] = 'Another account already uses that e-mail address.';
        }

        if ($errors !== []) {
            $this->back($actor, $errors, [], $data);
            return;
        }

        try {
            User::updateProfile($actor['id'], $data['full_name'], $data['email']);
        } catch (PDOException $e) {
            // Checked above, but two simultaneous requests can still race
            // each other to the same address. The unique index decides it.
            if (($e->errorInfo[1] ?? 0) === 1062) {
                $this->back($actor,
                    ['Another account already uses that e-mail address.'],
                    [], $data);
                return;
            }
            throw $e;
        }

        // The topbar reads the name from the session, so it has to be updated
        // there too or the change appears not to have taken effect.
        $_SESSION['full_name'] = $data['full_name'];

        Flash::set('Your details have been saved.');
        $this->redirect('/profile');
    }

    private function savePassword(array $actor): void
    {
        $data = [
            'current'  => $_POST['current_password'] ?? '',
            'password' => $_POST['password'] ?? '',
            'confirm'  => $_POST['confirm'] ?? '',
        ];

        $errors = Validator::checkPasswordChange($data);

        if ($errors === [] && !User::passwordMatches($actor['id'], $data['current'])) {
            $errors[] = 'That is not your current password, so the password '
                . 'was not changed.';
        }

        if ($errors !== []) {
            $this->back($actor, [], $errors, []);
            return;
        }

        User::updateHash($actor['id'],
            password_hash($data['password'], PASSWORD_BCRYPT, self::COST));

        // A new password should invalidate anybody else holding the old
        // session, and the cheapest honest version of that is to issue this
        // browser a new identifier and send the person back through the door.
        session_regenerate_id(true);

        Flash::set('Your password has been changed.');
        $this->redirect('/profile');
    }

    /** Redisplay the form with what was typed and what was wrong with it. */
    private function back(array $actor, array $errors, array $pwdErrors, array $old): void
    {
        $this->render('profile/edit', [
            'user'      => User::find($actor['id']),
            'summary'   => User::ticketSummary($actor['id'], $actor['role']),
            'errors'    => $errors,
            'pwdErrors' => $pwdErrors,
            'old'       => $old,
        ], 'My profile');
    }
}
