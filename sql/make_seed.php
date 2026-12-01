<?php
/**
 * Generates sql/seed.sql.
 *
 * Kept as a generator rather than hand written SQL for two reasons: the
 * passwords are real bcrypt hashes at the work factor the system uses, and
 * the ticket dates are expressed as intervals from NOW() so the demonstration
 * data never looks stale however long after this it is imported.
 *
 * Run: php sql/make_seed.php
 */
declare(strict_types=1);

const PASSWORD = 'Password@2026';
const COST     = ['cost' => 12];

function q(?string $s): string
{
    return $s === null ? 'NULL' : "'" . str_replace(["\\", "'"], ["\\\\", "''"], $s) . "'";
}

function hash_for(string $email): string
{
    return password_hash(PASSWORD, PASSWORD_BCRYPT, COST);
}

$out = [];
$out[] = '-- ---------------------------------------------------------------------';
$out[] = '-- Campus Online Help Desk Management System';
$out[] = '-- Demonstration data. Import after schema.sql.';
$out[] = '--';
$out[] = '-- Every account below uses the password: ' . PASSWORD;
$out[] = '-- Change them before this is placed on any server reachable from';
$out[] = '-- outside your own machine.';
$out[] = '-- ---------------------------------------------------------------------';
$out[] = '';
$out[] = 'USE campus_helpdesk;';
$out[] = '';
$out[] = 'SET FOREIGN_KEY_CHECKS = 0;';
$out[] = 'TRUNCATE TABLE audit_logs;';
$out[] = 'TRUNCATE TABLE notifications;';
$out[] = 'TRUNCATE TABLE ticket_assignments;';
$out[] = 'TRUNCATE TABLE ticket_comments;';
$out[] = 'TRUNCATE TABLE attachments;';
$out[] = 'TRUNCATE TABLE tickets;';
$out[] = 'TRUNCATE TABLE faq_articles;';
$out[] = 'TRUNCATE TABLE users;';
$out[] = 'TRUNCATE TABLE departments;';
$out[] = 'SET FOREIGN_KEY_CHECKS = 1;';
$out[] = '';

// ----------------------------------------------------------- departments
$depts = [
    1 => ['ICT Unit', 'ICT'],
    2 => ['Bursary', 'BUR'],
    3 => ['Examinations and Records', 'EXR'],
    4 => ['Admissions', 'ADM'],
    5 => ['Students Affairs', 'STA'],
];
$out[] = '-- ------------------------------------------------------- departments';
$out[] = 'INSERT INTO departments (dept_id, dept_name, dept_code, is_active) VALUES';
$rows = [];
foreach ($depts as $id => [$name, $code]) {
    $rows[] = sprintf('  (%d, %s, %s, 1)', $id, q($name), q($code));
}
$out[] = implode(",\n", $rows) . ';';
$out[] = '';

// ------------------------------------------------------------------ users
// id, dept, identifier, name, email, role, active
$users = [
    [1,  null, 'ADM/001', 'Oluwaseun Adebayo',     'admin@ui.edu.ng',        'Admin',   1],

    [2,  1, 'STF/ICT/01', 'Tunde Adeyemi',         'tadeyemi@ui.edu.ng',     'Agent',   1],
    [3,  1, 'STF/ICT/02', 'Chidinma Okonkwo',      'cokonkwo@ui.edu.ng',     'Agent',   1],
    [4,  1, 'STF/ICT/03', 'Musa Balogun',          'mbalogun@ui.edu.ng',     'Agent',   0],

    [5,  2, 'STF/BUR/01', 'Hauwa Ibrahim',         'hibrahim@ui.edu.ng',     'Agent',   1],
    [6,  2, 'STF/BUR/02', 'Emeka Eze',             'eeze@ui.edu.ng',         'Agent',   1],

    [7,  3, 'STF/EXR/01', 'Folasade Afolabi',      'fafolabi@ui.edu.ng',     'Agent',   1],
    [8,  4, 'STF/ADM/01', 'Ngozi Nwachukwu',       'nnwachukwu@ui.edu.ng',   'Agent',   1],

    // Students Affairs has nobody on duty, which is what makes the
    // departmental queue and the administrator flag of FR-07 visible.
    [9,  5, 'STF/STA/01', 'Ibrahim Danjuma',       'idanjuma@ui.edu.ng',     'Agent',   0],

    [10, null, '236362', 'Somnazu Chukwuebuka Amos', 'chukwuebuka@student.ui.edu.ng', 'Student', 1],
    [11, null, '236145', 'Aisha Mohammed',        'aisha.m@student.ui.edu.ng',    'Student', 1],
    [12, null, '235901', 'Daniel Oyelaran',       'd.oyelaran@student.ui.edu.ng', 'Student', 1],
    [13, null, '237044', 'Blessing Udo',          'b.udo@student.ui.edu.ng',      'Student', 1],
    [14, null, '234877', 'Yusuf Abdullahi',       'y.abdullahi@student.ui.edu.ng','Student', 1],
    [15, null, '236590', 'Chiamaka Obi',          'c.obi@student.ui.edu.ng',      'Student', 1],
    [16, null, '235312', 'Peter Akpan',           'p.akpan@student.ui.edu.ng',    'Student', 1],
    [17, null, '237219', 'Zainab Lawal',          'z.lawal@student.ui.edu.ng',    'Student', 1],
];

$out[] = '-- ------------------------------------------------------------- users';
$out[] = '-- Password for every account below: ' . PASSWORD;
$out[] = 'INSERT INTO users (user_id, dept_id, identifier_no, full_name, email,';
$out[] = '                   password_hash, role_type, is_active) VALUES';
$rows = [];
foreach ($users as [$id, $dept, $ident, $name, $email, $role, $active]) {
    $rows[] = sprintf('  (%d, %s, %s, %s, %s, %s, %s, %d)',
        $id, $dept === null ? 'NULL' : (string) $dept,
        q($ident), q($name), q($email), q(hash_for($email)), q($role), $active);
}
$out[] = implode(",\n", $rows) . ';';
$out[] = '';

// ----------------------------------------------------------- faq articles
$faq = [
    [1, 2, 'How to pay your school fees online',
     "Sign in to the student portal and choose Payments, then Generate Invoice.\n\n"
     . "Select the session and the fee type. The portal produces a Remita Retrieval\n"
     . "Reference (RRR). Take that number to any commercial bank, or pay by card\n"
     . "through the portal.\n\n"
     . "Payment is normally reflected within twenty four hours. Keep the receipt\n"
     . "and the RRR: if it has not reflected after two working days, log a ticket\n"
     . "under Receipt not reflecting and attach a photograph of the receipt.",
     'fees payment school fee invoice remita rrr bank card portal receipt', 1],

    [2, 1, 'Resetting your student portal password',
     "Use the Forgot Password link on the portal sign in page. A reset link is\n"
     . "sent to the institutional e-mail address held on your record.\n\n"
     . "If no message arrives, check the spam folder first. If it is still missing,\n"
     . "the address on your record may be wrong or your account may be locked after\n"
     . "repeated failed attempts. Log a ticket under Portal access and password and\n"
     . "state your matriculation number.",
     'password reset portal login forgot locked account access sign in', 1],

    [3, 3, 'Requesting an academic transcript',
     "Apply through Examinations and Records. You will need proof of payment of\n"
     . "the transcript fee, a completed request form and the postal address or\n"
     . "institution the transcript should be sent to.\n\n"
     . "Allow ten working days for processing. Requests made during the\n"
     . "registration period take longer because the same office handles\n"
     . "registration corrections.",
     'transcript result records academic statement certificate', 1],

    [4, 3, 'What to do about a missing or withheld result',
     "A result is usually withheld for one of three reasons: the course was not\n"
     . "registered, the fee was not fully paid, or the lecturer has not uploaded\n"
     . "the score.\n\n"
     . "Check your registration printout first. If the course appears there and\n"
     . "the fees are cleared, log a ticket under Missing or withheld result and\n"
     . "give the course code, the session and the semester.",
     'result missing withheld score grade cgpa course registration', 1],

    [5, 1, 'Connecting to the campus wireless network',
     "The network name is UI-Student. Sign in with your portal username and\n"
     . "password when the login page appears.\n\n"
     . "If the login page does not appear, open a plain http address in the\n"
     . "browser to trigger it. Access is limited to three devices per account.\n"
     . "To change a registered device, log a ticket under Campus network and WiFi.",
     'wifi wireless network internet connect campus ui-student devices', 1],

    [6, 4, 'Checking your admission status',
     "Admission status is published on the portal under Admissions. You will\n"
     . "need your JAMB registration number.\n\n"
     . "A status of Admitted means an offer has been made and you should proceed\n"
     . "to acceptance. Pending means the list for your department has not been\n"
     . "released. If the portal shows nothing at all against your number, log a\n"
     . "ticket under Admission status.",
     'admission status jamb offer list admitted pending acceptance', 1],

    [7, 5, 'Applying for hostel accommodation',
     "Hostel allocation opens at the start of each session and is announced on\n"
     . "the portal and on the Students Affairs notice board.\n\n"
     . "Apply through the portal under Accommodation, pay the hostel fee, and\n"
     . "print the allocation slip. Allocation is by ballot where applications\n"
     . "exceed bed spaces. Keep the slip: the porter will ask for it.",
     'hostel accommodation bed space allocation ballot room porter', 1],

    [8, 3, 'Correcting a course registration error',
     "Course registration can be corrected during the add and drop window only,\n"
     . "which is announced at the start of each semester.\n\n"
     . "After the window closes a correction needs the approval of your level\n"
     . "adviser and the Head of Department. Log a ticket under Course\n"
     . "registration error, attach the signed approval and state the course\n"
     . "codes being added or dropped.",
     'course registration error add drop adviser approval semester', 1],

    [9, 2, 'Requesting a refund of an overpayment',
     "Refunds are processed by the Bursary at the end of each semester.\n\n"
     . "You will need the original payment receipt, evidence of the duplication\n"
     . "or overpayment, and your bank account details in your own name. Log a\n"
     . "ticket under Refund request and attach the receipt. Processing takes up\n"
     . "to four weeks because each refund is approved individually.",
     'refund overpayment duplicate payment reversal bank account bursary', 1],

    [10, 5, 'Replacing a lost identity card',
     "Report the loss at the Students Affairs office. You will need a police\n"
     . "extract, a passport photograph and the replacement fee receipt.\n\n"
     . "A temporary slip is issued the same day so that you are not stopped at\n"
     . "the gate. The replacement card is normally ready within two weeks.",
     'identity card id lost replacement police extract gate slip', 1],

    // Not published: a draft is never returned by search, which test case
    // ST-03 checks.
    [11, 1, 'Computer laboratory booking (draft, not yet published)',
     "Draft. The booking procedure is being revised and this article is not\n"
     . "published yet.",
     'laboratory lab booking computer', 0],
];

$out[] = '-- ------------------------------------------------------ faq articles';
$out[] = 'INSERT INTO faq_articles (article_id, dept_id, title, body, keywords,';
$out[] = '                          view_count, is_published) VALUES';
$rows = [];
foreach ($faq as $i => [$id, $dept, $title, $body, $kw, $pub]) {
    $views = $pub === 1 ? (int) [148, 312, 96, 203, 171, 88, 134, 77, 41, 59][$i] : 0;
    $rows[] = sprintf('  (%d, %d, %s, %s, %s, %d, %d)',
        $id, $dept, q($title), q($body), q($kw), $views, $pub);
}
$out[] = implode(",\n", $rows) . ';';
$out[] = '';

// ---------------------------------------------------------------- tickets
// [days_ago, student, category, subject, description, priority, status,
//  agent, resolve_after_hours]
$tickets = [
    [44, 11, 'School fees payment', 'Portal will not generate my invoice',
     "I have tried three times since Monday to generate the invoice for second\nsemester fees. The page returns to the dashboard with no message.",
     'High', 'Closed', 5, 19],
    [43, 12, 'Portal access and password', 'Password reset link never arrives',
     "I used the Forgot Password link four times yesterday. Nothing has come to\nmy institutional address and it is not in the spam folder either.",
     'High', 'Closed', 2, 6],
    [41, 13, 'Missing or withheld result', 'CSC 312 result not showing',
     "My result for CSC 312 from last session is blank on the portal. The course\nis on my registration printout and my fees are fully paid.",
     'High', 'Closed', 7, 71],
    [40, 14, 'Receipt not reflecting', 'Paid on 14th, still not reflecting',
     "I paid the balance of my fees at the bank and have the receipt. Six days\nlater the portal still shows an outstanding balance.",
     'High', 'Closed', 6, 28],
    [38, 15, 'Campus network and WiFi', 'Cannot connect in the new hostel block',
     "UI-Student appears in the list but the sign in page never loads. It works\nnormally at the faculty building.",
     'Medium', 'Closed', 3, 44],
    [37, 16, 'Transcript request', 'Transcript for postgraduate application',
     "I need a transcript sent to the University of Lagos for a postgraduate\napplication closing at the end of next month.",
     'Medium', 'Closed', 7, 96],
    [35, 17, 'Hostel accommodation', 'Allocation slip shows the wrong hall',
     "My allocation slip says Independence Hall but the portal says Mellanby. The\nporter has turned me away twice.",
     'High', 'Closed', null, null],
    [34, 10, 'Course registration error', 'Dropped course still on my record',
     "I dropped STA 221 during the add and drop window but it is still on my\nregistration and now it shows as a missing result.",
     'High', 'Closed', 7, 52],
    [32, 11, 'Admission status', 'Status still pending three weeks after the list',
     "The list for my department was released three weeks ago. My status still\nshows Pending against my JAMB number.",
     'Medium', 'Closed', 8, 40],
    [31, 12, 'Student e-mail account', 'Mailbox full, cannot receive anything',
     "My student mailbox says it is full and I am not receiving the notifications\nfrom this system or anywhere else.",
     'Medium', 'Closed', 2, 8],
    [29, 13, 'School fees payment', 'Charged twice for the same invoice',
     "The card payment timed out so I paid again at the bank. Both have now been\ndebited and I have both receipts.",
     'High', 'Closed', 5, 30],
    [28, 14, 'Identity card', 'Lost my identity card at the sports complex',
     "I lost my card on Saturday. I have the police extract and the passport\nphotograph ready.",
     'Low', 'Closed', null, null],
    [26, 15, 'Portal access and password', 'Account locked after failed attempts',
     "I mistyped my password several times and now the portal says the account is\nlocked. I need it for registration which closes on Friday.",
     'High', 'Closed', 3, 3],
    [25, 16, 'Refund request', 'Refund of duplicate hostel payment',
     "I was charged the hostel fee twice in October. I have both receipts and my\nbank details ready.",
     'Medium', 'Closed', 6, 120],
    [23, 17, 'Computer laboratory', 'Laboratory machines will not accept my login',
     "None of the machines in Lab 2 accept my portal credentials although the\nsame details work on the portal itself.",
     'Medium', 'Closed', 2, 22],
    [22, 10, 'Transcript request', 'Transcript request from two months ago',
     "I applied for a transcript two months ago and paid the fee. It has not been\ndispatched and the receiving institution has written to me about it.",
     'High', 'Closed', 7, 64],
    [20, 11, 'Change of course', 'Request to change from Botany to Microbiology',
     "I want to apply for a change of course for the coming session and I cannot\nfind the form anywhere on the portal.",
     'Low', 'Closed', 8, 90],
    [19, 12, 'Missing or withheld result', 'Two results withheld for unpaid fees',
     "Two of my results are withheld for unpaid fees but my fees were cleared in\nfull in November. I have attached the receipt before.",
     'High', 'Closed', 7, 46],
    [17, 13, 'Campus network and WiFi', 'Device limit reached, need one removed',
     "I have reached the three device limit and my old phone is lost. I need it\nremoved so I can register the new one.",
     'Low', 'Closed', 3, 14],
    [16, 14, 'School fees payment', 'Invoice shows the wrong level',
     "My invoice has been generated at 300 level but I am in 400 level, so the\namount is wrong.",
     'Medium', 'Closed', 5, 26],

    // ---------------------------------------------------- recent, still live
    [13, 15, 'Receipt not reflecting', 'Bank receipt from last week not reflecting',
     "I paid at the bank on the 9th and the portal still shows the fees as\noutstanding. The receipt is attached to this ticket.",
     'High', 'Resolved', 5, 20],
    [12, 16, 'Portal access and password', 'Cannot sign in since the portal update',
     "Since the portal was updated at the weekend my password is rejected. The\nreset link works but the new password is rejected as well.",
     'High', 'Resolved', 2, 5],
    [11, 17, 'Course registration error', 'Added course not appearing',
     "I added MTH 241 during the add and drop window and it was accepted, but it\ndoes not appear on my registration printout.",
     'High', 'Resolved', 7, 31],
    [10, 10, 'Student e-mail account', 'Not receiving help desk notifications',
     "I have logged two tickets and received no e-mail about either, although the\ndashboard shows the replies.",
     'Medium', 'Resolved', 3, 9],
    [9,  11, 'Admission status', 'Admitted but no acceptance link',
     "My status now reads Admitted but there is no link to pay the acceptance\nfee anywhere on the portal.",
     'High', 'In-Progress', 8, null],
    [8,  12, 'Transcript request', 'Urgent transcript for a scholarship deadline',
     "I need a transcript for a scholarship application closing in twelve days.\nThe normal ten working days will not leave enough time for postage.",
     'High', 'In-Progress', 7, null],
    [7,  13, 'Campus network and WiFi', 'Network very slow in the library',
     "The wireless network in the main library has been almost unusable all week.\nIt works normally everywhere else on campus.",
     'Low', 'In-Progress', 2, null],
    [6,  14, 'Refund request', 'Refund not received after four weeks',
     "I was told a refund would take up to four weeks. It is now five and nothing\nhas reached my account.",
     'Medium', 'In-Progress', 6, null],
    [5,  15, 'Hostel accommodation', 'Room reallocated while I was away',
     "I travelled home for two weeks and my room has been given to somebody else.\nMy belongings are in the porter's office.",
     'High', 'Pending', null, null],
    [4,  16, 'School fees payment', 'Invoice expired before I could pay',
     "The RRR I generated expired before I got to the bank and the portal will\nnot let me generate another one.",
     'Medium', 'In-Progress', 5, null],
    [4,  17, 'Identity card', 'Temporary slip has expired',
     "The temporary slip I was given has expired and the replacement card is not\nready. I am being stopped at the gate.",
     'Medium', 'Pending', null, null],
    [3,  10, 'Missing or withheld result', 'GES 301 result still blank',
     "GES 301 from last semester is still blank on the portal. The lecturer says\nthe scores were submitted a month ago.",
     'High', 'In-Progress', 7, null],
    [3,  11, 'Portal access and password', 'Two factor code not arriving',
     "The portal now asks for a code sent by e-mail but the code never arrives,\nso I cannot sign in at all.",
     'High', 'In-Progress', 3, null],
    [2,  12, 'Computer laboratory', 'Lab 3 printer not working',
     "The printer in Lab 3 has not worked for three days and we have a practical\nsubmission due on Friday.",
     'Low', 'Pending', 2, null],
    [2,  13, 'Change of course', 'Change of course form rejected twice',
     "My change of course form has been rejected twice with no reason given on\neither occasion.",
     'Medium', 'In-Progress', 8, null],
    [1,  14, 'Receipt not reflecting', 'Payment made yesterday not showing',
     "I paid the outstanding balance yesterday afternoon and it has not reflected\non the portal this morning.",
     'Medium', 'Pending', 6, null],
    [1,  15, 'Welfare and student support', 'Request to see a student counsellor',
     "I would like to arrange an appointment with a student counsellor and cannot\nfind how to do that on the portal.",
     'Medium', 'Pending', null, null],
    [1,  16, 'Campus network and WiFi', 'Cannot register my new laptop',
     "I have a new laptop and the device registration page returns an error every\ntime I submit it.",
     'Low', 'Pending', 3, null],
    [0,  17, 'Transcript request', 'Second copy of a transcript',
     "I need a second copy of a transcript sent to a different institution from\nthe one I named originally.",
     'Low', 'Pending', 7, null],
    [0,  10, 'School fees payment', 'Fee schedule for the new session',
     "I cannot find the fee schedule for the coming session anywhere on the\nportal and I need it to arrange payment.",
     'Low', 'Pending', 5, null],
];

// The category to unit mapping is rows in schema.sql now, not a PHP file,
// so it is read back out of the INSERT there rather than duplicated here.
// One source for it is the whole point of having moved it.
$deptForCategory = [];
$schema = (string) file_get_contents(__DIR__ . '/schema.sql');
if (preg_match('/INSERT INTO ticket_categories[^;]+;/s', $schema, $m) === 1) {
    preg_match_all("/\(\s*(\d+),\s*'([^']+)'/", $m[0], $rows, PREG_SET_ORDER);
    foreach ($rows as $row) {
        $deptForCategory[$row[2]] = (int) $row[1];
    }
}
if ($deptForCategory === []) {
    fwrite(STDERR, "Could not read the categories out of schema.sql\n");
    exit(1);
}

$out[] = '-- ----------------------------------------------------------- tickets';
$out[] = '-- Dates are intervals from NOW(), so the demonstration data stays';
$out[] = '-- current however long after this it is imported.';
$out[] = 'INSERT INTO tickets (ticket_id, ticket_code, student_id, agent_id, dept_id,';
$out[] = '                     category, subject, description, priority_level, status,';
$out[] = '                     created_at, updated_at, resolved_at) VALUES';

$rows  = [];
$year  = (int) date('Y');
$seq   = 0;
$comments = [];

foreach ($tickets as $i => [$days, $student, $cat, $subj, $descr, $prio, $status, $agent, $resolveIn]) {
    $id   = $i + 1;
    $code = sprintf('CHD-%d-%04d', $year, ++$seq);
    $dept = $deptForCategory[$cat] ?? 1;

    $created = sprintf('DATE_SUB(NOW(), INTERVAL %d HOUR)', $days * 24 + (7 + ($i * 3) % 11));
    $resolved = ($resolveIn !== null && in_array($status, ['Resolved', 'Closed'], true))
        ? sprintf('DATE_SUB(NOW(), INTERVAL %d HOUR)', max(1, $days * 24 + (7 + ($i * 3) % 11) - $resolveIn))
        : 'NULL';
    $updated = $resolved !== 'NULL' ? $resolved : $created;

    $rows[] = sprintf('  (%d, %s, %d, %s, %d, %s, %s, %s, %s, %s, %s, %s, %s)',
        $id, q($code), $student, $agent === null ? 'NULL' : (string) $agent, $dept,
        q($cat), q($subj), q($descr), q($prio), q($status),
        $created, $updated, $resolved);

    // A short, plausible thread on each ticket, which is also the audit
    // trail: every change of state is a comment attributed to its actor.
    if ($agent !== null && $status !== 'Pending') {
        $comments[] = [$id, $agent, 'Status changed from Pending to In-Progress.', 0, $days * 24 + 2];
    }
    if (in_array($status, ['Resolved', 'Closed'], true) && $agent !== null) {
        $comments[] = [$id, $agent, 'Status changed from In-Progress to Resolved.', 0, max(2, $days * 24 - ($resolveIn ?? 12) + 2)];
    }
    if ($status === 'Closed') {
        $comments[] = [$id, $student, 'Status changed from Resolved to Closed.', 0, max(1, $days * 24 - ($resolveIn ?? 12))];
    }
}
$out[] = implode(",\n", $rows) . ';';
$out[] = '';

// A few real exchanges, so the conversation view is not only system entries.
$extra = [
    [21, 5,  'Thank you for the receipt. I can see the payment on the bank statement and I have posted it to your record manually. It should show on the portal within the hour.', 0, 18],
    [21, 15, 'It is showing now. Thank you very much.', 0, 16],
    [22, 2,  'The portal update changed the minimum password length to eight characters. Please try a longer password and let me know.', 0, 10],
    [25, 8,  'The acceptance link only appears once the admission is confirmed by the department. I have raised it with Admissions and will come back to you.', 0, 30],
    [25, 8,  'Checked with the department: his file was not in the confirmed batch. Asked them to reconfirm.', 1, 28],
    [26, 7,  'A transcript for a scholarship can be issued in five working days where the deadline is documented. Please attach the scholarship letter showing the closing date.', 0, 20],
    [26, 12, 'I have attached the letter. The deadline is the 12th.', 0, 18],
    [28, 6,  'The refund was approved on the 3rd and is in the current payment batch. I will confirm once it is released.', 0, 14],
    [32, 7,  'The scores for GES 301 were submitted but against the wrong course code. Examinations is correcting it.', 0, 11],
    [35, 8,  'Both rejections were for a missing level adviser signature. Please obtain it and resubmit.', 0, 9],
];
foreach ($extra as $e) {
    $comments[] = $e;
}

$out[] = '-- --------------------------------------------------- ticket comments';
$out[] = 'INSERT INTO ticket_comments (ticket_id, sender_id, comment_text,';
$out[] = '                             is_internal, created_at) VALUES';
$rows = [];
foreach ($comments as [$ticket, $sender, $text, $internal, $hoursAgo]) {
    $rows[] = sprintf('  (%d, %d, %s, %d, DATE_SUB(NOW(), INTERVAL %d HOUR))',
        $ticket, $sender, q($text), $internal, max(1, (int) $hoursAgo));
}
$out[] = implode(",\n", $rows) . ';';
$out[] = '';
$out[] = '-- The auto increment counters are left where the data ends, so the next';
$out[] = '-- ticket logged through the interface continues the sequence.';
$out[] = sprintf('ALTER TABLE tickets AUTO_INCREMENT = %d;', count($tickets) + 1);
$out[] = sprintf('ALTER TABLE users AUTO_INCREMENT = %d;', count($users) + 1);
$out[] = '';

$out[] = <<<'DERIVED'
-- ------------------------------------------------------------ derived rows
-- The category a ticket was raised under is stored by name on the ticket and
-- also referenced, so the reference is filled in here by matching the two.
-- A ticket whose category no longer exists keeps the name and holds no
-- reference, which is exactly what the nullable column is for.
UPDATE tickets t
  JOIN ticket_categories c ON c.category_name = t.category
   SET t.category_id = c.category_id;

-- Every ticket that already has an officer against it gets the assignment
-- row the routing engine would have written at the time. Without this the
-- history would appear to begin on the day the system was installed.
INSERT INTO ticket_assignments (ticket_id, agent_id, assigned_by, reason, note, created_at)
SELECT t.ticket_id, t.agent_id, NULL, 'Routing',
       'Routed on submission by workload', t.created_at
  FROM tickets t
 WHERE t.agent_id IS NOT NULL;

-- Notifications for what has happened on each open ticket, so the bell is
-- not empty on a fresh installation. Read marks are set so that the two
-- demonstration students do not both show the same count.
INSERT INTO notifications (user_id, ticket_id, kind, title, body, link, is_read, created_at)
SELECT t.student_id, t.ticket_id, 'assigned',
       CONCAT('Ticket ', t.ticket_code, ' was assigned'),
       CONCAT('Your ticket "', LEFT(t.subject, 90),
              '" is with an officer of the ', d.dept_name, '.'),
       CONCAT('/student/tickets/', t.ticket_id),
       CASE WHEN t.status IN ('Resolved','Closed') THEN 1 ELSE 0 END,
       t.created_at
  FROM tickets t
  JOIN departments d ON d.dept_id = t.dept_id
 WHERE t.agent_id IS NOT NULL;

INSERT INTO notifications (user_id, ticket_id, kind, title, body, link, is_read, created_at)
SELECT t.agent_id, t.ticket_id, 'queued',
       CONCAT('Ticket ', t.ticket_code, ' is in your queue'),
       CONCAT(LEFT(t.subject, 90), ' (', t.priority_level, ' priority).'),
       CONCAT('/agent/tickets/', t.ticket_id),
       CASE WHEN t.status = 'Pending' THEN 0 ELSE 1 END,
       t.created_at
  FROM tickets t
 WHERE t.agent_id IS NOT NULL;

-- One audit row so the screen is not empty before anybody has done anything.
INSERT INTO audit_logs (actor_id, actor_name, actor_role, action, entity,
                        entity_ref, detail, ip_address, created_at)
VALUES (1, 'Oluwaseun Adebayo', 'Admin', 'system.seeded', 'system', '',
        'Demonstration data loaded from sql/seed.sql.', '127.0.0.1', NOW());
DERIVED;

file_put_contents(__DIR__ . '/seed.sql', implode("\n", $out) . "\n");
printf("seed.sql written: %d departments, %d users, %d articles, %d tickets, %d comments\n",
    count($depts), count($users), count($faq), count($tickets), count($comments));
