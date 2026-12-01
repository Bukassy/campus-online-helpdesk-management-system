-- ---------------------------------------------------------------------
-- Campus Online Help Desk Management System
-- Demonstration data. Import after schema.sql.
--
-- Every account below uses the password: Password@2026
-- Change them before this is placed on any server reachable from
-- outside your own machine.
-- ---------------------------------------------------------------------

USE campus_helpdesk;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE audit_logs;
TRUNCATE TABLE notifications;
TRUNCATE TABLE ticket_assignments;
TRUNCATE TABLE ticket_comments;
TRUNCATE TABLE attachments;
TRUNCATE TABLE tickets;
TRUNCATE TABLE faq_articles;
TRUNCATE TABLE users;
TRUNCATE TABLE departments;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------- departments
INSERT INTO departments (dept_id, dept_name, dept_code, is_active) VALUES
  (1, 'ICT Unit', 'ICT', 1),
  (2, 'Bursary', 'BUR', 1),
  (3, 'Examinations and Records', 'EXR', 1),
  (4, 'Admissions', 'ADM', 1),
  (5, 'Students Affairs', 'STA', 1);

-- ------------------------------------------------------------- users
-- Password for every account below: Password@2026
INSERT INTO users (user_id, dept_id, identifier_no, full_name, email,
                   password_hash, role_type, is_active) VALUES
  (1, NULL, 'ADM/001', 'Oluwaseun Adebayo', 'admin@ui.edu.ng', '$2y$12$OIADfiWdvDszE1JysMyQ6u/lhKE1sK4qOq72QrlKqLLXIo3MXE5NO', 'Admin', 1),
  (2, 1, 'STF/ICT/01', 'Tunde Adeyemi', 'tadeyemi@ui.edu.ng', '$2y$12$aM63Qdlg0WWBzPOW/4/7r.khch6k51.voju6wbT6tqllbJ2boMZuW', 'Agent', 1),
  (3, 1, 'STF/ICT/02', 'Chidinma Okonkwo', 'cokonkwo@ui.edu.ng', '$2y$12$OfFC11jMVYKgHuguQ3O26OHRlBLeoJPilmVscIyi8Xnnb8ljYu.zm', 'Agent', 1),
  (4, 1, 'STF/ICT/03', 'Musa Balogun', 'mbalogun@ui.edu.ng', '$2y$12$ydi4tmu9nCj2sjzA.037lOVE8QATXFBYKo8F2E3NrciPjkzuyAmp.', 'Agent', 0),
  (5, 2, 'STF/BUR/01', 'Hauwa Ibrahim', 'hibrahim@ui.edu.ng', '$2y$12$4G1OxBmxxErDMaMP7EiixuXAqjloMFazfCVS0YWcKhWn6gA65Kpmm', 'Agent', 1),
  (6, 2, 'STF/BUR/02', 'Emeka Eze', 'eeze@ui.edu.ng', '$2y$12$KbSdFmgWFcrjh06c.LZsKuPCbwqCF.MYdSANafIOHiPQxE5q6K4aG', 'Agent', 1),
  (7, 3, 'STF/EXR/01', 'Folasade Afolabi', 'fafolabi@ui.edu.ng', '$2y$12$WnWYoIyMMRNJ9NSqRgxEl.yWVtWo1RNjM39VIe0xFMbZ/Ox2Bvbw2', 'Agent', 1),
  (8, 4, 'STF/ADM/01', 'Ngozi Nwachukwu', 'nnwachukwu@ui.edu.ng', '$2y$12$MTjccetl1t/pOHC47iruY.DL.qu1JTcPkku6/OJfQtm428urDUTSW', 'Agent', 1),
  (9, 5, 'STF/STA/01', 'Ibrahim Danjuma', 'idanjuma@ui.edu.ng', '$2y$12$w3kBBnL0/C2FesRRLB/rQu7PsDeV7q1zvBxIeyGIjA5AFHXnA70v6', 'Agent', 0),
  (10, NULL, '236362', 'Somnazu Chukwuebuka Amos', 'chukwuebuka@student.ui.edu.ng', '$2y$12$oGaYzbdLYAWMcJ0UtD0oLO7M0HKl4ZVvffOmDHXV7aDUw//6QT1ny', 'Student', 1),
  (11, NULL, '236145', 'Aisha Mohammed', 'aisha.m@student.ui.edu.ng', '$2y$12$Aiqb5R4anZ2H9r4wCTQwOul4t3s6BrVYga9xO8ug/Kn1nXaoy05L.', 'Student', 1),
  (12, NULL, '235901', 'Daniel Oyelaran', 'd.oyelaran@student.ui.edu.ng', '$2y$12$7nP9FI7s6pAbO6B14h2NJui/LdERyvVN2ae4NV6cNADs0YR8xMN8W', 'Student', 1),
  (13, NULL, '237044', 'Blessing Udo', 'b.udo@student.ui.edu.ng', '$2y$12$5ZB/t0LIxKR17keKXqTWUutO.tg43qCE4GaHEzP.vVsexuodhCLPq', 'Student', 1),
  (14, NULL, '234877', 'Yusuf Abdullahi', 'y.abdullahi@student.ui.edu.ng', '$2y$12$hw/ln5w.iCoQ32v3enAAyeLwv6tEWSDZLWMFTOtv2XYycpSmPCe3O', 'Student', 1),
  (15, NULL, '236590', 'Chiamaka Obi', 'c.obi@student.ui.edu.ng', '$2y$12$83a5ORxxADorKIkd4MAr/.g9v/BIZtEEJbtKJrAEDJFhB5.HvMKgO', 'Student', 1),
  (16, NULL, '235312', 'Peter Akpan', 'p.akpan@student.ui.edu.ng', '$2y$12$vSQ9ckwrsKuDAUQjI.uheOBZUmBEzbXnMl2rAVsWfpwMR/2X06NSa', 'Student', 1),
  (17, NULL, '237219', 'Zainab Lawal', 'z.lawal@student.ui.edu.ng', '$2y$12$jO6Ac7cuB.GV6KnLquWWr.sSbIuJQubVdv7emSWn/VTr/INpqQwMi', 'Student', 1);

-- ------------------------------------------------------ faq articles
INSERT INTO faq_articles (article_id, dept_id, title, body, keywords,
                          view_count, is_published) VALUES
  (1, 2, 'How to pay your school fees online', 'Sign in to the student portal and choose Payments, then Generate Invoice.

Select the session and the fee type. The portal produces a Remita Retrieval
Reference (RRR). Take that number to any commercial bank, or pay by card
through the portal.

Payment is normally reflected within twenty four hours. Keep the receipt
and the RRR: if it has not reflected after two working days, log a ticket
under Receipt not reflecting and attach a photograph of the receipt.', 'fees payment school fee invoice remita rrr bank card portal receipt', 148, 1),
  (2, 1, 'Resetting your student portal password', 'Use the Forgot Password link on the portal sign in page. A reset link is
sent to the institutional e-mail address held on your record.

If no message arrives, check the spam folder first. If it is still missing,
the address on your record may be wrong or your account may be locked after
repeated failed attempts. Log a ticket under Portal access and password and
state your matriculation number.', 'password reset portal login forgot locked account access sign in', 312, 1),
  (3, 3, 'Requesting an academic transcript', 'Apply through Examinations and Records. You will need proof of payment of
the transcript fee, a completed request form and the postal address or
institution the transcript should be sent to.

Allow ten working days for processing. Requests made during the
registration period take longer because the same office handles
registration corrections.', 'transcript result records academic statement certificate', 96, 1),
  (4, 3, 'What to do about a missing or withheld result', 'A result is usually withheld for one of three reasons: the course was not
registered, the fee was not fully paid, or the lecturer has not uploaded
the score.

Check your registration printout first. If the course appears there and
the fees are cleared, log a ticket under Missing or withheld result and
give the course code, the session and the semester.', 'result missing withheld score grade cgpa course registration', 203, 1),
  (5, 1, 'Connecting to the campus wireless network', 'The network name is UI-Student. Sign in with your portal username and
password when the login page appears.

If the login page does not appear, open a plain http address in the
browser to trigger it. Access is limited to three devices per account.
To change a registered device, log a ticket under Campus network and WiFi.', 'wifi wireless network internet connect campus ui-student devices', 171, 1),
  (6, 4, 'Checking your admission status', 'Admission status is published on the portal under Admissions. You will
need your JAMB registration number.

A status of Admitted means an offer has been made and you should proceed
to acceptance. Pending means the list for your department has not been
released. If the portal shows nothing at all against your number, log a
ticket under Admission status.', 'admission status jamb offer list admitted pending acceptance', 88, 1),
  (7, 5, 'Applying for hostel accommodation', 'Hostel allocation opens at the start of each session and is announced on
the portal and on the Students Affairs notice board.

Apply through the portal under Accommodation, pay the hostel fee, and
print the allocation slip. Allocation is by ballot where applications
exceed bed spaces. Keep the slip: the porter will ask for it.', 'hostel accommodation bed space allocation ballot room porter', 134, 1),
  (8, 3, 'Correcting a course registration error', 'Course registration can be corrected during the add and drop window only,
which is announced at the start of each semester.

After the window closes a correction needs the approval of your level
adviser and the Head of Department. Log a ticket under Course
registration error, attach the signed approval and state the course
codes being added or dropped.', 'course registration error add drop adviser approval semester', 77, 1),
  (9, 2, 'Requesting a refund of an overpayment', 'Refunds are processed by the Bursary at the end of each semester.

You will need the original payment receipt, evidence of the duplication
or overpayment, and your bank account details in your own name. Log a
ticket under Refund request and attach the receipt. Processing takes up
to four weeks because each refund is approved individually.', 'refund overpayment duplicate payment reversal bank account bursary', 41, 1),
  (10, 5, 'Replacing a lost identity card', 'Report the loss at the Students Affairs office. You will need a police
extract, a passport photograph and the replacement fee receipt.

A temporary slip is issued the same day so that you are not stopped at
the gate. The replacement card is normally ready within two weeks.', 'identity card id lost replacement police extract gate slip', 59, 1),
  (11, 1, 'Computer laboratory booking (draft, not yet published)', 'Draft. The booking procedure is being revised and this article is not
published yet.', 'laboratory lab booking computer', 0, 0);

-- ----------------------------------------------------------- tickets
-- Dates are intervals from NOW(), so the demonstration data stays
-- current however long after this it is imported.
INSERT INTO tickets (ticket_id, ticket_code, student_id, agent_id, dept_id,
                     category, subject, description, priority_level, status,
                     created_at, updated_at, resolved_at) VALUES
  (1, 'CHD-2026-0001', 11, 5, 2, 'School fees payment', 'Portal will not generate my invoice', 'I have tried three times since Monday to generate the invoice for second
semester fees. The page returns to the dashboard with no message.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 1063 HOUR), DATE_SUB(NOW(), INTERVAL 1044 HOUR), DATE_SUB(NOW(), INTERVAL 1044 HOUR)),
  (2, 'CHD-2026-0002', 12, 2, 1, 'Portal access and password', 'Password reset link never arrives', 'I used the Forgot Password link four times yesterday. Nothing has come to
my institutional address and it is not in the spam folder either.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 1042 HOUR), DATE_SUB(NOW(), INTERVAL 1036 HOUR), DATE_SUB(NOW(), INTERVAL 1036 HOUR)),
  (3, 'CHD-2026-0003', 13, 7, 3, 'Missing or withheld result', 'CSC 312 result not showing', 'My result for CSC 312 from last session is blank on the portal. The course
is on my registration printout and my fees are fully paid.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 997 HOUR), DATE_SUB(NOW(), INTERVAL 926 HOUR), DATE_SUB(NOW(), INTERVAL 926 HOUR)),
  (4, 'CHD-2026-0004', 14, 6, 2, 'Receipt not reflecting', 'Paid on 14th, still not reflecting', 'I paid the balance of my fees at the bank and have the receipt. Six days
later the portal still shows an outstanding balance.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 976 HOUR), DATE_SUB(NOW(), INTERVAL 948 HOUR), DATE_SUB(NOW(), INTERVAL 948 HOUR)),
  (5, 'CHD-2026-0005', 15, 3, 1, 'Campus network and WiFi', 'Cannot connect in the new hostel block', 'UI-Student appears in the list but the sign in page never loads. It works
normally at the faculty building.', 'Medium', 'Closed', DATE_SUB(NOW(), INTERVAL 920 HOUR), DATE_SUB(NOW(), INTERVAL 876 HOUR), DATE_SUB(NOW(), INTERVAL 876 HOUR)),
  (6, 'CHD-2026-0006', 16, 7, 3, 'Transcript request', 'Transcript for postgraduate application', 'I need a transcript sent to the University of Lagos for a postgraduate
application closing at the end of next month.', 'Medium', 'Closed', DATE_SUB(NOW(), INTERVAL 899 HOUR), DATE_SUB(NOW(), INTERVAL 803 HOUR), DATE_SUB(NOW(), INTERVAL 803 HOUR)),
  (7, 'CHD-2026-0007', 17, NULL, 5, 'Hostel accommodation', 'Allocation slip shows the wrong hall', 'My allocation slip says Independence Hall but the portal says Mellanby. The
porter has turned me away twice.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 854 HOUR), DATE_SUB(NOW(), INTERVAL 854 HOUR), NULL),
  (8, 'CHD-2026-0008', 10, 7, 3, 'Course registration error', 'Dropped course still on my record', 'I dropped STA 221 during the add and drop window but it is still on my
registration and now it shows as a missing result.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 833 HOUR), DATE_SUB(NOW(), INTERVAL 781 HOUR), DATE_SUB(NOW(), INTERVAL 781 HOUR)),
  (9, 'CHD-2026-0009', 11, 8, 4, 'Admission status', 'Status still pending three weeks after the list', 'The list for my department was released three weeks ago. My status still
shows Pending against my JAMB number.', 'Medium', 'Closed', DATE_SUB(NOW(), INTERVAL 777 HOUR), DATE_SUB(NOW(), INTERVAL 737 HOUR), DATE_SUB(NOW(), INTERVAL 737 HOUR)),
  (10, 'CHD-2026-0010', 12, 2, 1, 'Student e-mail account', 'Mailbox full, cannot receive anything', 'My student mailbox says it is full and I am not receiving the notifications
from this system or anywhere else.', 'Medium', 'Closed', DATE_SUB(NOW(), INTERVAL 756 HOUR), DATE_SUB(NOW(), INTERVAL 748 HOUR), DATE_SUB(NOW(), INTERVAL 748 HOUR)),
  (11, 'CHD-2026-0011', 13, 5, 2, 'School fees payment', 'Charged twice for the same invoice', 'The card payment timed out so I paid again at the bank. Both have now been
debited and I have both receipts.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 711 HOUR), DATE_SUB(NOW(), INTERVAL 681 HOUR), DATE_SUB(NOW(), INTERVAL 681 HOUR)),
  (12, 'CHD-2026-0012', 14, NULL, 5, 'Identity card', 'Lost my identity card at the sports complex', 'I lost my card on Saturday. I have the police extract and the passport
photograph ready.', 'Low', 'Closed', DATE_SUB(NOW(), INTERVAL 679 HOUR), DATE_SUB(NOW(), INTERVAL 679 HOUR), NULL),
  (13, 'CHD-2026-0013', 15, 3, 1, 'Portal access and password', 'Account locked after failed attempts', 'I mistyped my password several times and now the portal says the account is
locked. I need it for registration which closes on Friday.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 634 HOUR), DATE_SUB(NOW(), INTERVAL 631 HOUR), DATE_SUB(NOW(), INTERVAL 631 HOUR)),
  (14, 'CHD-2026-0014', 16, 6, 2, 'Refund request', 'Refund of duplicate hostel payment', 'I was charged the hostel fee twice in October. I have both receipts and my
bank details ready.', 'Medium', 'Closed', DATE_SUB(NOW(), INTERVAL 613 HOUR), DATE_SUB(NOW(), INTERVAL 493 HOUR), DATE_SUB(NOW(), INTERVAL 493 HOUR)),
  (15, 'CHD-2026-0015', 17, 2, 1, 'Computer laboratory', 'Laboratory machines will not accept my login', 'None of the machines in Lab 2 accept my portal credentials although the
same details work on the portal itself.', 'Medium', 'Closed', DATE_SUB(NOW(), INTERVAL 568 HOUR), DATE_SUB(NOW(), INTERVAL 546 HOUR), DATE_SUB(NOW(), INTERVAL 546 HOUR)),
  (16, 'CHD-2026-0016', 10, 7, 3, 'Transcript request', 'Transcript request from two months ago', 'I applied for a transcript two months ago and paid the fee. It has not been
dispatched and the receiving institution has written to me about it.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 536 HOUR), DATE_SUB(NOW(), INTERVAL 472 HOUR), DATE_SUB(NOW(), INTERVAL 472 HOUR)),
  (17, 'CHD-2026-0017', 11, 8, 4, 'Change of course', 'Request to change from Botany to Microbiology', 'I want to apply for a change of course for the coming session and I cannot
find the form anywhere on the portal.', 'Low', 'Closed', DATE_SUB(NOW(), INTERVAL 491 HOUR), DATE_SUB(NOW(), INTERVAL 401 HOUR), DATE_SUB(NOW(), INTERVAL 401 HOUR)),
  (18, 'CHD-2026-0018', 12, 7, 3, 'Missing or withheld result', 'Two results withheld for unpaid fees', 'Two of my results are withheld for unpaid fees but my fees were cleared in
full in November. I have attached the receipt before.', 'High', 'Closed', DATE_SUB(NOW(), INTERVAL 470 HOUR), DATE_SUB(NOW(), INTERVAL 424 HOUR), DATE_SUB(NOW(), INTERVAL 424 HOUR)),
  (19, 'CHD-2026-0019', 13, 3, 1, 'Campus network and WiFi', 'Device limit reached, need one removed', 'I have reached the three device limit and my old phone is lost. I need it
removed so I can register the new one.', 'Low', 'Closed', DATE_SUB(NOW(), INTERVAL 425 HOUR), DATE_SUB(NOW(), INTERVAL 411 HOUR), DATE_SUB(NOW(), INTERVAL 411 HOUR)),
  (20, 'CHD-2026-0020', 14, 5, 2, 'School fees payment', 'Invoice shows the wrong level', 'My invoice has been generated at 300 level but I am in 400 level, so the
amount is wrong.', 'Medium', 'Closed', DATE_SUB(NOW(), INTERVAL 393 HOUR), DATE_SUB(NOW(), INTERVAL 367 HOUR), DATE_SUB(NOW(), INTERVAL 367 HOUR)),
  (21, 'CHD-2026-0021', 15, 5, 2, 'Receipt not reflecting', 'Bank receipt from last week not reflecting', 'I paid at the bank on the 9th and the portal still shows the fees as
outstanding. The receipt is attached to this ticket.', 'High', 'Resolved', DATE_SUB(NOW(), INTERVAL 324 HOUR), DATE_SUB(NOW(), INTERVAL 304 HOUR), DATE_SUB(NOW(), INTERVAL 304 HOUR)),
  (22, 'CHD-2026-0022', 16, 2, 1, 'Portal access and password', 'Cannot sign in since the portal update', 'Since the portal was updated at the weekend my password is rejected. The
reset link works but the new password is rejected as well.', 'High', 'Resolved', DATE_SUB(NOW(), INTERVAL 303 HOUR), DATE_SUB(NOW(), INTERVAL 298 HOUR), DATE_SUB(NOW(), INTERVAL 298 HOUR)),
  (23, 'CHD-2026-0023', 17, 7, 3, 'Course registration error', 'Added course not appearing', 'I added MTH 241 during the add and drop window and it was accepted, but it
does not appear on my registration printout.', 'High', 'Resolved', DATE_SUB(NOW(), INTERVAL 271 HOUR), DATE_SUB(NOW(), INTERVAL 240 HOUR), DATE_SUB(NOW(), INTERVAL 240 HOUR)),
  (24, 'CHD-2026-0024', 10, 3, 1, 'Student e-mail account', 'Not receiving help desk notifications', 'I have logged two tickets and received no e-mail about either, although the
dashboard shows the replies.', 'Medium', 'Resolved', DATE_SUB(NOW(), INTERVAL 250 HOUR), DATE_SUB(NOW(), INTERVAL 241 HOUR), DATE_SUB(NOW(), INTERVAL 241 HOUR)),
  (25, 'CHD-2026-0025', 11, 8, 4, 'Admission status', 'Admitted but no acceptance link', 'My status now reads Admitted but there is no link to pay the acceptance
fee anywhere on the portal.', 'High', 'In-Progress', DATE_SUB(NOW(), INTERVAL 229 HOUR), DATE_SUB(NOW(), INTERVAL 229 HOUR), NULL),
  (26, 'CHD-2026-0026', 12, 7, 3, 'Transcript request', 'Urgent transcript for a scholarship deadline', 'I need a transcript for a scholarship application closing in twelve days.
The normal ten working days will not leave enough time for postage.', 'High', 'In-Progress', DATE_SUB(NOW(), INTERVAL 208 HOUR), DATE_SUB(NOW(), INTERVAL 208 HOUR), NULL),
  (27, 'CHD-2026-0027', 13, 2, 1, 'Campus network and WiFi', 'Network very slow in the library', 'The wireless network in the main library has been almost unusable all week.
It works normally everywhere else on campus.', 'Low', 'In-Progress', DATE_SUB(NOW(), INTERVAL 176 HOUR), DATE_SUB(NOW(), INTERVAL 176 HOUR), NULL),
  (28, 'CHD-2026-0028', 14, 6, 2, 'Refund request', 'Refund not received after four weeks', 'I was told a refund would take up to four weeks. It is now five and nothing
has reached my account.', 'Medium', 'In-Progress', DATE_SUB(NOW(), INTERVAL 155 HOUR), DATE_SUB(NOW(), INTERVAL 155 HOUR), NULL),
  (29, 'CHD-2026-0029', 15, NULL, 5, 'Hostel accommodation', 'Room reallocated while I was away', 'I travelled home for two weeks and my room has been given to somebody else.
My belongings are in the porter''s office.', 'High', 'Pending', DATE_SUB(NOW(), INTERVAL 134 HOUR), DATE_SUB(NOW(), INTERVAL 134 HOUR), NULL),
  (30, 'CHD-2026-0030', 16, 5, 2, 'School fees payment', 'Invoice expired before I could pay', 'The RRR I generated expired before I got to the bank and the portal will
not let me generate another one.', 'Medium', 'In-Progress', DATE_SUB(NOW(), INTERVAL 113 HOUR), DATE_SUB(NOW(), INTERVAL 113 HOUR), NULL),
  (31, 'CHD-2026-0031', 17, NULL, 5, 'Identity card', 'Temporary slip has expired', 'The temporary slip I was given has expired and the replacement card is not
ready. I am being stopped at the gate.', 'Medium', 'Pending', DATE_SUB(NOW(), INTERVAL 105 HOUR), DATE_SUB(NOW(), INTERVAL 105 HOUR), NULL),
  (32, 'CHD-2026-0032', 10, 7, 3, 'Missing or withheld result', 'GES 301 result still blank', 'GES 301 from last semester is still blank on the portal. The lecturer says
the scores were submitted a month ago.', 'High', 'In-Progress', DATE_SUB(NOW(), INTERVAL 84 HOUR), DATE_SUB(NOW(), INTERVAL 84 HOUR), NULL),
  (33, 'CHD-2026-0033', 11, 3, 1, 'Portal access and password', 'Two factor code not arriving', 'The portal now asks for a code sent by e-mail but the code never arrives,
so I cannot sign in at all.', 'High', 'In-Progress', DATE_SUB(NOW(), INTERVAL 87 HOUR), DATE_SUB(NOW(), INTERVAL 87 HOUR), NULL),
  (34, 'CHD-2026-0034', 12, 2, 1, 'Computer laboratory', 'Lab 3 printer not working', 'The printer in Lab 3 has not worked for three days and we have a practical
submission due on Friday.', 'Low', 'Pending', DATE_SUB(NOW(), INTERVAL 55 HOUR), DATE_SUB(NOW(), INTERVAL 55 HOUR), NULL),
  (35, 'CHD-2026-0035', 13, 8, 4, 'Change of course', 'Change of course form rejected twice', 'My change of course form has been rejected twice with no reason given on
either occasion.', 'Medium', 'In-Progress', DATE_SUB(NOW(), INTERVAL 58 HOUR), DATE_SUB(NOW(), INTERVAL 58 HOUR), NULL),
  (36, 'CHD-2026-0036', 14, 6, 2, 'Receipt not reflecting', 'Payment made yesterday not showing', 'I paid the outstanding balance yesterday afternoon and it has not reflected
on the portal this morning.', 'Medium', 'Pending', DATE_SUB(NOW(), INTERVAL 37 HOUR), DATE_SUB(NOW(), INTERVAL 37 HOUR), NULL),
  (37, 'CHD-2026-0037', 15, NULL, 5, 'Welfare and student support', 'Request to see a student counsellor', 'I would like to arrange an appointment with a student counsellor and cannot
find how to do that on the portal.', 'Medium', 'Pending', DATE_SUB(NOW(), INTERVAL 40 HOUR), DATE_SUB(NOW(), INTERVAL 40 HOUR), NULL),
  (38, 'CHD-2026-0038', 16, 3, 1, 'Campus network and WiFi', 'Cannot register my new laptop', 'I have a new laptop and the device registration page returns an error every
time I submit it.', 'Low', 'Pending', DATE_SUB(NOW(), INTERVAL 32 HOUR), DATE_SUB(NOW(), INTERVAL 32 HOUR), NULL),
  (39, 'CHD-2026-0039', 17, 7, 3, 'Transcript request', 'Second copy of a transcript', 'I need a second copy of a transcript sent to a different institution from
the one I named originally.', 'Low', 'Pending', DATE_SUB(NOW(), INTERVAL 11 HOUR), DATE_SUB(NOW(), INTERVAL 11 HOUR), NULL),
  (40, 'CHD-2026-0040', 10, 5, 2, 'School fees payment', 'Fee schedule for the new session', 'I cannot find the fee schedule for the coming session anywhere on the
portal and I need it to arrange payment.', 'Low', 'Pending', DATE_SUB(NOW(), INTERVAL 14 HOUR), DATE_SUB(NOW(), INTERVAL 14 HOUR), NULL);

-- --------------------------------------------------- ticket comments
INSERT INTO ticket_comments (ticket_id, sender_id, comment_text,
                             is_internal, created_at) VALUES
  (1, 5, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 1058 HOUR)),
  (1, 5, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 1039 HOUR)),
  (1, 11, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 1037 HOUR)),
  (2, 2, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 1034 HOUR)),
  (2, 2, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 1028 HOUR)),
  (2, 12, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 1026 HOUR)),
  (3, 7, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 986 HOUR)),
  (3, 7, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 915 HOUR)),
  (3, 13, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 913 HOUR)),
  (4, 6, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 962 HOUR)),
  (4, 6, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 934 HOUR)),
  (4, 14, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 932 HOUR)),
  (5, 3, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 914 HOUR)),
  (5, 3, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 870 HOUR)),
  (5, 15, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 868 HOUR)),
  (6, 7, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 890 HOUR)),
  (6, 7, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 794 HOUR)),
  (6, 16, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 792 HOUR)),
  (7, 17, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 828 HOUR)),
  (8, 7, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 818 HOUR)),
  (8, 7, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 766 HOUR)),
  (8, 10, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 764 HOUR)),
  (9, 8, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 770 HOUR)),
  (9, 8, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 730 HOUR)),
  (9, 11, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 728 HOUR)),
  (10, 2, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 746 HOUR)),
  (10, 2, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 738 HOUR)),
  (10, 12, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 736 HOUR)),
  (11, 5, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 698 HOUR)),
  (11, 5, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 668 HOUR)),
  (11, 13, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 666 HOUR)),
  (12, 14, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 660 HOUR)),
  (13, 3, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 626 HOUR)),
  (13, 3, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 623 HOUR)),
  (13, 15, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 621 HOUR)),
  (14, 6, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 602 HOUR)),
  (14, 6, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 482 HOUR)),
  (14, 16, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 480 HOUR)),
  (15, 2, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 554 HOUR)),
  (15, 2, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 532 HOUR)),
  (15, 17, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 530 HOUR)),
  (16, 7, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 530 HOUR)),
  (16, 7, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 466 HOUR)),
  (16, 10, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 464 HOUR)),
  (17, 8, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 482 HOUR)),
  (17, 8, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 392 HOUR)),
  (17, 11, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 390 HOUR)),
  (18, 7, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 458 HOUR)),
  (18, 7, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 412 HOUR)),
  (18, 12, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 410 HOUR)),
  (19, 3, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 410 HOUR)),
  (19, 3, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 396 HOUR)),
  (19, 13, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 394 HOUR)),
  (20, 5, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 386 HOUR)),
  (20, 5, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 360 HOUR)),
  (20, 14, 'Status changed from Resolved to Closed.', 0, DATE_SUB(NOW(), INTERVAL 358 HOUR)),
  (21, 5, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 314 HOUR)),
  (21, 5, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 294 HOUR)),
  (22, 2, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 290 HOUR)),
  (22, 2, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 285 HOUR)),
  (23, 7, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 266 HOUR)),
  (23, 7, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 235 HOUR)),
  (24, 3, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 242 HOUR)),
  (24, 3, 'Status changed from In-Progress to Resolved.', 0, DATE_SUB(NOW(), INTERVAL 233 HOUR)),
  (25, 8, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 218 HOUR)),
  (26, 7, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 194 HOUR)),
  (27, 2, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 170 HOUR)),
  (28, 6, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 146 HOUR)),
  (30, 5, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 98 HOUR)),
  (32, 7, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 74 HOUR)),
  (33, 3, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 74 HOUR)),
  (35, 8, 'Status changed from Pending to In-Progress.', 0, DATE_SUB(NOW(), INTERVAL 50 HOUR)),
  (21, 5, 'Thank you for the receipt. I can see the payment on the bank statement and I have posted it to your record manually. It should show on the portal within the hour.', 0, DATE_SUB(NOW(), INTERVAL 18 HOUR)),
  (21, 15, 'It is showing now. Thank you very much.', 0, DATE_SUB(NOW(), INTERVAL 16 HOUR)),
  (22, 2, 'The portal update changed the minimum password length to eight characters. Please try a longer password and let me know.', 0, DATE_SUB(NOW(), INTERVAL 10 HOUR)),
  (25, 8, 'The acceptance link only appears once the admission is confirmed by the department. I have raised it with Admissions and will come back to you.', 0, DATE_SUB(NOW(), INTERVAL 30 HOUR)),
  (25, 8, 'Checked with the department: his file was not in the confirmed batch. Asked them to reconfirm.', 1, DATE_SUB(NOW(), INTERVAL 28 HOUR)),
  (26, 7, 'A transcript for a scholarship can be issued in five working days where the deadline is documented. Please attach the scholarship letter showing the closing date.', 0, DATE_SUB(NOW(), INTERVAL 20 HOUR)),
  (26, 12, 'I have attached the letter. The deadline is the 12th.', 0, DATE_SUB(NOW(), INTERVAL 18 HOUR)),
  (28, 6, 'The refund was approved on the 3rd and is in the current payment batch. I will confirm once it is released.', 0, DATE_SUB(NOW(), INTERVAL 14 HOUR)),
  (32, 7, 'The scores for GES 301 were submitted but against the wrong course code. Examinations is correcting it.', 0, DATE_SUB(NOW(), INTERVAL 11 HOUR)),
  (35, 8, 'Both rejections were for a missing level adviser signature. Please obtain it and resubmit.', 0, DATE_SUB(NOW(), INTERVAL 9 HOUR));

-- The auto increment counters are left where the data ends, so the next
-- ticket logged through the interface continues the sequence.
ALTER TABLE tickets AUTO_INCREMENT = 41;
ALTER TABLE users AUTO_INCREMENT = 18;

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
