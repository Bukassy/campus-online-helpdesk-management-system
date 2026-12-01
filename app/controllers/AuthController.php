<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    private const COST = ['cost' => 12];

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::home((string) $_SESSION['role']));
        }
        $this->renderBare('auth/login', ['errors' => [], 'old' => []], 'Sign in');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::home((string) $_SESSION['role']));
        }
        $this->renderBare('auth/register', ['errors' => [], 'old' => []], 'Create an account');
    }

    /** FR-01. Students self register; staff accounts are made by the admin. */
    public function register(): void
    {
        Csrf::verify($_POST['csrf_token'] ?? null);

        $data = [
            'identifier_no' => trim($_POST['matric_no'] ?? ''),
            'full_name'     => trim($_POST['full_name'] ?? ''),
            'email'         => strtolower(trim($_POST['email'] ?? '')),
            'password'      => $_POST['password'] ?? '',
            'confirm'       => $_POST['confirm'] ?? '',
        ];

        $errors = Validator::checkRegistration($data);
        if ($errors !== []) {
            $this->renderBare('auth/register',
                ['errors' => $errors, 'old' => $data], 'Create an account');
            return;
        }

        // Work factor 12 makes each hash deliberately slow, so that a stolen
        // table is expensive to attack. Raise it as servers get faster;
        // password_needs_rehash below upgrades old rows on sign in.
        $hash = password_hash($data['password'], PASSWORD_BCRYPT, self::COST);

        try {
            User::create($data, $hash);
        } catch (PDOException $e) {
            // Checking for the address first and inserting afterwards leaves
            // a gap in which a second request can insert the same one. The
            // unique index decides it; this only reports it.
            if (($e->errorInfo[1] ?? 0) === 1062) {
                $this->renderBare('auth/register', ['errors' => [
                    'That matriculation number or e-mail address is already '
                    . 'registered. Sign in instead, or reset your password.',
                ], 'old' => $data], 'Create an account');
                return;
            }
            throw $e;
        }

        Flash::set('Account created. You can sign in now.');
        $this->redirect('/login');
    }

    /**
     * FR-01 says staff accounts are created by the administrator rather than
     * self registered, and that is still how it works on the Staff accounts
     * screen. This page exists for the one case that rule does not cover: the
     * first administrator, and a replacement when the last one is lost. It is
     * not open. It is protected by a code the institution holds, set in
     * config/config.php, and set the code to an empty string and this page
     * stops existing.
     *
     * The weaker alternative would have been to let anybody choose the
     * administrator role at sign up, which would make the role check in
     * Auth::requirePermission decorative.
     */
    public function showStaffRegister(): void
    {
        $this->guardStaffRegister();

        if (Auth::check()) {
            $this->redirect(Auth::home((string) $_SESSION['role']));
        }

        $this->renderBare('auth/register_staff', [
            'errors' => [],
            'old'    => [],
            'units'  => Department::all(true),
        ], 'Staff registration');
    }

    public function registerStaff(): void
    {
        $this->guardStaffRegister();
        Csrf::verify($_POST['csrf_token'] ?? null);

        $data = [
            'identifier_no' => trim($_POST['staff_no'] ?? ''),
            'full_name'     => trim($_POST['full_name'] ?? ''),
            'email'         => strtolower(trim($_POST['email'] ?? '')),
            'role_type'     => $_POST['role_type'] ?? '',
            'dept_id'       => (int) ($_POST['dept_id'] ?? 0),
            'password'      => $_POST['password'] ?? '',
            'confirm'       => $_POST['confirm'] ?? '',
            'staff_code'    => $_POST['staff_code'] ?? '',
        ];

        // The code is guessable in principle, so attempts on it are counted
        // the same way failed sign-ins are (NFR-05). The key is the caller
        // rather than an address, because no address has been established yet.
        $key = 'staff-signup@' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        if (Throttle::isLocked($key)) {
            $this->failStaff($data, ['Too many attempts from this computer. '
                . 'Try again in fifteen minutes.']);
            return;
        }

        $errors = Validator::checkStaffRegistration($data);

        if ($errors === []) {
            $expected = (string) Config::get('staff_signup_code', '');
            if (!hash_equals($expected, (string) $data['staff_code'])) {
                Throttle::recordFailure($key);
                $this->failStaff($data, ['That staff registration code is not '
                    . 'correct. It is held by the Help Desk administrator.']);
                return;
            }
        }

        if ($errors !== []) {
            $this->failStaff($data, $errors);
            return;
        }

        // An administrator sees every unit, so a unit on that account would
        // mean nothing; it is discarded rather than stored misleadingly.
        $deptId = $data['role_type'] === 'Agent' ? $data['dept_id'] : null;

        if ($deptId !== null && Department::find($deptId) === null) {
            $this->failStaff($data, ['That support unit no longer exists. '
                . 'Choose another.']);
            return;
        }

        $hash = password_hash($data['password'], PASSWORD_BCRYPT, self::COST);

        try {
            User::create($data, $hash, $data['role_type'], $deptId);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                $this->failStaff($data, ['That staff number or e-mail address '
                    . 'is already registered. Sign in instead.']);
                return;
            }
            throw $e;
        }

        Throttle::clear($key);

        Flash::set($data['role_type'] === 'Admin'
            ? 'Administrator account created. You can sign in now.'
            : 'Support officer account created. You can sign in now.');
        $this->redirect('/login');
    }

    /** With no code configured the page does not exist at all. */
    private function guardStaffRegister(): void
    {
        if ((string) Config::get('staff_signup_code', '') === '') {
            $this->notFound();
        }
    }

    private function failStaff(array $data, array $errors): void
    {
        // The code itself is never echoed back into the form.
        $data['staff_code'] = '';

        $this->renderBare('auth/register_staff', [
            'errors' => $errors,
            'old'    => $data,
            'units'  => Department::all(true),
        ], 'Staff registration');
    }

    /** FR-01, NFR-05. */
    public function login(): void
    {
        Csrf::verify($_POST['csrf_token'] ?? null);

        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (Throttle::isLocked($email)) {
            $this->renderBare('auth/login', ['errors' => [
                'Too many failed attempts on this address. Try again in '
                . 'fifteen minutes.',
            ], 'old' => ['email' => $email]], 'Sign in');
            return;
        }

        $user = User::findByEmail($email);

        // The hash is verified even when no account matched, against a fixed
        // dummy value, so the time the page takes to answer does not tell an
        // attacker which addresses are registered.
        $hash = $user['password_hash'] ?? User::DUMMY_HASH;
        $ok   = password_verify($password, $hash);

        if (!$ok || $user === null || (int) $user['is_active'] !== 1) {
            Throttle::recordFailure($email);
            // One message for every kind of failure, for the same reason.
            $this->renderBare('auth/login', ['errors' => [
                'The e-mail address or password is incorrect.',
            ], 'old' => ['email' => $email]], 'Sign in');
            return;
        }

        if (password_needs_rehash($hash, PASSWORD_BCRYPT, self::COST)) {
            User::updateHash((int) $user['user_id'],
                password_hash($password, PASSWORD_BCRYPT, self::COST));
        }

        Throttle::clear($email);
        session_regenerate_id(true);        // defeats session fixation

        $_SESSION['user_id']   = (int) $user['user_id'];
        $_SESSION['role']      = $user['role_type'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['dept_id']   = $user['dept_id'] === null ? null : (int) $user['dept_id'];

        // Read on the dashboard to mark what has changed since this user was
        // last here (FR-10).
        $_SESSION['seen_until'] = User::touchLastSeen((int) $user['user_id']);

        $this->redirect(Auth::home((string) $user['role_type']));
    }

    public function logout(): void
    {
        Csrf::verify($_POST['csrf_token'] ?? null);

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'],
                $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        Flash::set('You have been signed out.');
        $this->redirect('/login');
    }
}
