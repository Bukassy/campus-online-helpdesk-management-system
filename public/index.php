<?php
declare(strict_types=1);

/**
 * Campus Online Help Desk Management System
 * The single entry point. Every request in the system arrives here, which is
 * why this directory is the document root and nothing else in the project is
 * reachable by URL: not the application code, not the configuration file
 * holding the database password, and not the uploaded attachments.
 */

// PHP's built-in development server serves existing files itself.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
    if ($file !== __DIR__ . '/' && is_file($file)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/core/bootstrap.php';

$router = new Router();

// ------------------------------------------------------------------ public
$router->get('/',          [HomeController::class, 'index']);
$router->get('/about',     [HomeController::class, 'about']);
$router->get('/help',      [HomeController::class, 'help']);
$router->get('/contact',   [HomeController::class, 'contact']);
$router->get('/login',     [AuthController::class, 'showLogin']);
$router->post('/login',    [AuthController::class, 'login']);
$router->get('/register',  [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
// Staff registration stands behind the institutional code in config.php.
// With that code emptied the two routes answer 404 (AuthController).
$router->get('/register/staff',  [AuthController::class, 'showStaffRegister']);
$router->post('/register/staff', [AuthController::class, 'registerStaff']);
$router->post('/logout',   [AuthController::class, 'logout']);
$router->get('/track',     [TicketController::class, 'track']);

// --------------------------------------------- own account, every role
$router->get('/profile',  [ProfileController::class, 'show']);
$router->post('/profile', [ProfileController::class, 'save']);
$router->get('/notifications',            [NotificationController::class, 'index']);
$router->get('/notifications/{id}',       [NotificationController::class, 'open']);
$router->post('/notifications/read-all',  [NotificationController::class, 'markAll']);
$router->get('/api/notifications/count',  [NotificationController::class, 'count']);

// ----------------------------------------------------------------- student
$router->get('/student/dashboard',          [TicketController::class, 'dashboard']);
$router->get('/student/tickets/new',        [TicketController::class, 'create']);
$router->post('/student/tickets',           [TicketController::class, 'store']);
$router->get('/student/tickets/{id}',       [TicketController::class, 'show']);
$router->post('/student/tickets/{id}/comment', [TicketController::class, 'comment']);
$router->post('/student/tickets/{id}/status',  [TicketController::class, 'status']);

// ------------------------------------------------------------------- agent
$router->get('/agent/queue',                 [QueueController::class, 'index']);
$router->get('/agent/tickets/{id}',          [QueueController::class, 'show']);
$router->post('/agent/tickets/{id}/comment', [QueueController::class, 'comment']);
$router->post('/agent/tickets/{id}/status',  [QueueController::class, 'status']);
$router->post('/agent/tickets/{id}/handover',[QueueController::class, 'handover']);

// --------------------------------------------------------------- knowledge
$router->get('/faq',          [FaqController::class, 'index']);
$router->get('/faq/{id}',     [FaqController::class, 'show']);
$router->get('/api/faq',      [FaqController::class, 'apiSearch']);
$router->get('/api/updates',  [HomeController::class, 'updates']);

// --------------------------------------------------------- administration
$router->get('/admin/overview',     [AdminController::class, 'overview']);
$router->get('/admin/analytics',    [AdminController::class, 'analytics']);
$router->get('/admin/analytics.csv',[AdminController::class, 'exportCsv']);
$router->get('/admin/departments',  [AdminController::class, 'departments']);
$router->post('/admin/departments', [AdminController::class, 'saveDepartment']);
$router->get('/admin/users',        [AdminController::class, 'users']);
$router->post('/admin/users',       [AdminController::class, 'saveUser']);
$router->get('/admin/roles',        [AdminController::class, 'roles']);
$router->post('/admin/roles',       [AdminController::class, 'saveRoles']);
$router->get('/admin/categories',   [AdminController::class, 'categories']);
$router->post('/admin/categories',  [AdminController::class, 'saveCategory']);
$router->get('/admin/tickets',      [AdminController::class, 'tickets']);
$router->post('/admin/tickets',     [AdminController::class, 'reassign']);
$router->get('/admin/audit',        [AdminController::class, 'audit']);
$router->get('/admin/articles',     [AdminController::class, 'articles']);
$router->post('/admin/articles',    [AdminController::class, 'saveArticle']);

// ------------------------------------------------------------- attachments
// Served through PHP, never by the web server, so the entitlement check for
// the parent ticket is repeated before a byte is sent.
$router->get('/attachments/{id}', [TicketController::class, 'download']);

$router->dispatch();
