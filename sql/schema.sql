-- ---------------------------------------------------------------------
-- Campus Online Help Desk Management System
-- Database creation script. Implements the design of Section 3.3.9,
-- Tables 3.7 to 3.19, with the refinements recorded in Table 4.4.
-- ---------------------------------------------------------------------

CREATE DATABASE IF NOT EXISTS campus_helpdesk
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_helpdesk;

-- ---------------------------------------------------------------------
-- WARNING: running this script erases any existing help desk data.
--
-- The tables are dropped first so that importing this file always leaves
-- the database in the state the application expects. Without the drops, a
-- second import stops at the first table that already exists and leaves a
-- half built database behind, which then fails at the first query with a
-- message about a missing column.
-- ---------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS ticket_assignments;
DROP TABLE IF EXISTS ticket_comments;
DROP TABLE IF EXISTS attachments;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS ticket_categories;
DROP TABLE IF EXISTS faq_articles;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS departments;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------- departments
CREATE TABLE departments (
  dept_id    INT(11)      NOT NULL AUTO_INCREMENT,
  dept_name  VARCHAR(100) NOT NULL,
  dept_code  VARCHAR(10)  NOT NULL,
  is_active  TINYINT(1)   NOT NULL DEFAULT 1,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (dept_id),
  UNIQUE KEY uq_dept_name (dept_name),
  UNIQUE KEY uq_dept_code (dept_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The five support units are structural rather than demonstration data.
-- config/categories.php maps every category a student can choose to one of
-- these codes, so the system cannot accept a ticket until they exist. They
-- are created here so the application works after this script alone; seed.sql
-- only adds the people, the articles and the example tickets.
INSERT INTO departments (dept_id, dept_name, dept_code) VALUES
  (1, 'ICT Unit',                 'ICT'),
  (2, 'Bursary',                  'BUR'),
  (3, 'Examinations and Records', 'EXR'),
  (4, 'Admissions',               'ADM'),
  (5, 'Students Affairs',         'STA');

-- ----------------------------------------------------- roles, permissions
-- FR-02 is an access control requirement, and the first implementation
-- satisfied it with a role name written into a conditional in every
-- controller. That works, but it puts the policy in the program: answering
-- "what exactly may a support officer do" meant reading twenty five files,
-- and changing the answer meant editing and redeploying them.
--
-- Section 4.2.4 made the same criticism of the category to department map
-- living in a configuration file rather than in the database. The argument
-- applies with more force here, because this is the security policy. So the
-- policy is held as data: a role is a row, a permission is a row, and what a
-- role may do is the set of rows joining the two. The administrator edits
-- that set on a screen; nothing is redeployed and nothing is recompiled.

CREATE TABLE roles (
  role_code   VARCHAR(20)  NOT NULL,
  role_name   VARCHAR(60)  NOT NULL,
  description VARCHAR(255) NOT NULL,
  landing_url VARCHAR(60)  NOT NULL,
  sort_order  TINYINT(4)   NOT NULL DEFAULT 0,
  PRIMARY KEY (role_code),
  UNIQUE KEY uq_role_name (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The three roles of Section 3.2.1. They are referenced by users.role_type,
-- so a role cannot be removed while an account still holds it.
INSERT INTO roles (role_code, role_name, description, landing_url, sort_order) VALUES
  ('Student', 'Student',         'Raises complaints and follows their own, and nothing else.',          '/student/dashboard', 1),
  ('Agent',   'Support officer', 'Works the queue of one support unit and answers what reaches it.',    '/agent/queue',       2),
  ('Admin',   'Administrator',   'Configures the system and reads the reporting. Holds no queue.',      '/admin/overview',    3);

CREATE TABLE permissions (
  permission_code VARCHAR(40)  NOT NULL,
  permission_name VARCHAR(80)  NOT NULL,
  grouping        VARCHAR(40)  NOT NULL,
  description     VARCHAR(255) NOT NULL,
  sort_order      TINYINT(4)   NOT NULL DEFAULT 0,
  PRIMARY KEY (permission_code),
  KEY ix_grouping (grouping, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per thing the system can be asked to do. The wording of the
-- description is what the administrator reads on the Roles and permissions
-- screen, so it is written for that reader rather than for a programmer.
INSERT INTO permissions (permission_code, permission_name, grouping, description, sort_order) VALUES
  ('ticket.create',        'Log a ticket',            'Raising a complaint', 'Submit a new complaint, with attachments.',                              1),
  ('ticket.view.own',      'Follow own tickets',      'Raising a complaint', 'See the tickets this person raised, and nobody else''s.',                 2),
  ('ticket.comment.own',   'Reply on own tickets',    'Raising a complaint', 'Add a message to a ticket this person raised.',                           3),
  ('ticket.close.own',     'Close own tickets',       'Raising a complaint', 'Accept a resolution, or send the ticket back to the officer.',            4),
  ('queue.view',           'Open the unit queue',     'Working the queue',   'See the tickets routed to this officer and to their unit.',               1),
  ('queue.respond',        'Answer a ticket',         'Working the queue',   'Reply to a student, and write a note other officers can see.',            2),
  ('queue.status',         'Move a ticket on',        'Working the queue',   'Take a ticket up and mark it resolved. Closing stays with the student.',  3),
  ('queue.handover',       'Hand a ticket over',      'Working the queue',   'Pass a ticket to another officer of the same unit.',                      4),
  ('faq.read',             'Read the knowledge base', 'Shared',              'Search and read the published answers.',                                  1),
  ('profile.manage',       'Manage own account',      'Shared',              'Change own name, e-mail address and password.',                           2),
  ('attachment.download',  'Open an attachment',      'Shared',              'Download a file attached to a ticket this person may already see.',       3),
  ('notification.view',    'See own notifications',   'Shared',              'The bell in the top bar and the notifications page.',                     4),
  ('admin.overview',       'See the overview',        'Administration',      'The state of the help desk now: load per unit and tickets with no officer.', 1),
  ('admin.analytics',      'Read the reporting',      'Administration',      'Volume by category and unit, resolution times, and the CSV export.',       2),
  ('admin.departments',    'Manage support units',    'Administration',      'Create a unit, rename one, or take one out of service.',                   3),
  ('admin.users',          'Manage staff accounts',   'Administration',      'Create an officer or administrator, and deactivate one.',                  4),
  ('admin.roles',          'Manage permissions',      'Administration',      'Change what each role may do. This screen itself.',                        5),
  ('admin.categories',     'Manage categories',       'Administration',      'Add a category, move one between units, or withdraw one.',                 6),
  ('admin.tickets',        'See every ticket',        'Administration',      'Open any ticket in the system, and assign one that is waiting.',           7),
  ('admin.audit',          'Read the audit log',      'Administration',      'Who changed the configuration of the system, and when.',                   8),
  ('faq.manage',           'Write knowledge base',    'Administration',      'Write, edit, publish and withdraw the standing answers.',                  9);

CREATE TABLE role_permissions (
  role_code       VARCHAR(20) NOT NULL,
  permission_code VARCHAR(40) NOT NULL,
  is_locked       TINYINT(1)  NOT NULL DEFAULT 0,
  PRIMARY KEY (role_code, permission_code),
  KEY ix_rp_permission (permission_code),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_code)
    REFERENCES roles (role_code)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_rp_permission FOREIGN KEY (permission_code)
    REFERENCES permissions (permission_code)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The policy itself. is_locked marks the handful of grants that must not be
-- removable from a screen: without them an administrator could, in two
-- clicks, leave the installation with nobody able to administer it and no
-- way back except editing the database by hand. Everything else is the
-- administrator's to decide.
INSERT INTO role_permissions (role_code, permission_code, is_locked) VALUES
  ('Student', 'ticket.create',       0),
  ('Student', 'ticket.view.own',     1),
  ('Student', 'ticket.comment.own',  0),
  ('Student', 'ticket.close.own',    0),
  ('Student', 'faq.read',            0),
  ('Student', 'profile.manage',      1),
  ('Student', 'notification.view',   1),
  ('Student', 'attachment.download', 0),
  ('Agent',   'queue.view',          1),
  ('Agent',   'queue.respond',       0),
  ('Agent',   'queue.status',        0),
  ('Agent',   'queue.handover',      0),
  ('Agent',   'faq.read',            0),
  ('Agent',   'profile.manage',      1),
  ('Agent',   'notification.view',   1),
  ('Agent',   'attachment.download', 0),
  ('Admin',   'admin.overview',      1),
  ('Admin',   'admin.analytics',     0),
  ('Admin',   'admin.departments',   0),
  ('Admin',   'admin.users',         1),
  ('Admin',   'admin.roles',         1),
  ('Admin',   'admin.categories',    0),
  ('Admin',   'admin.tickets',       0),
  ('Admin',   'admin.audit',         0),
  ('Admin',   'faq.manage',          0),
  ('Admin',   'faq.read',            0),
  ('Admin',   'profile.manage',      1),
  ('Admin',   'notification.view',   1),
  ('Admin',   'attachment.download', 0);

-- ----------------------------------------------------------------- users
CREATE TABLE users (
  user_id       INT(11)      NOT NULL AUTO_INCREMENT,
  dept_id       INT(11)      DEFAULT NULL,
  identifier_no VARCHAR(30)  NOT NULL,
  full_name     VARCHAR(150) NOT NULL,
  email         VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  -- An enumeration held the three names before the roles table existed. A
  -- reference says the same thing and says it once: a role that is not a row
  -- in roles cannot be written here, and renaming a role carries through.
  role_type     VARCHAR(20)  NOT NULL DEFAULT 'Student',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  last_seen_at  DATETIME     DEFAULT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_identifier (identifier_no),
  UNIQUE KEY uq_email (email),
  -- The routing engine reads this index on every submission.
  KEY ix_agent_pool (dept_id, role_type, is_active),
  CONSTRAINT fk_user_dept FOREIGN KEY (dept_id)
    REFERENCES departments (dept_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_user_role FOREIGN KEY (role_type)
    REFERENCES roles (role_code)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------ ticket categories
-- Section 4.2.4 named the weakest decision in the first implementation: the
-- category to department map lived in a PHP configuration file, outside the
-- backup, outside the constraint machinery, and editable only by whoever
-- could reach the file system. Section 5.4.5 recommended fixing it first.
-- This is that fix. A category is a row, its unit is a foreign key, and the
-- administrator maintains both on a screen.
CREATE TABLE ticket_categories (
  category_id      INT(11)      NOT NULL AUTO_INCREMENT,
  dept_id          INT(11)      NOT NULL,
  category_name    VARCHAR(100) NOT NULL,
  default_priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
  is_active        TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order       SMALLINT(6)  NOT NULL DEFAULT 0,
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (category_id),
  UNIQUE KEY uq_category_name (category_name),
  KEY ix_category_dept (dept_id, is_active, sort_order),
  CONSTRAINT fk_category_dept FOREIGN KEY (dept_id)
    REFERENCES departments (dept_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The categories the questionnaire in Appendix A found, which were until now
-- the contents of config/categories.php. The default priority is what the
-- form offers before the student changes it: a withheld result is not the
-- same kind of urgency as a request for a transcript.
INSERT INTO ticket_categories (dept_id, category_name, default_priority, sort_order) VALUES
  (1, 'Portal access and password',   'High',   1),
  (1, 'Student e-mail account',       'Medium', 2),
  (1, 'Campus network and WiFi',      'Medium', 3),
  (1, 'Computer laboratory',          'Low',    4),
  (2, 'School fees payment',          'High',   5),
  (2, 'Receipt not reflecting',       'High',   6),
  (2, 'Refund request',               'Medium', 7),
  (3, 'Missing or withheld result',   'High',   8),
  (3, 'Transcript request',           'Medium', 9),
  (3, 'Course registration error',    'High',  10),
  (4, 'Admission status',             'Medium',11),
  (4, 'Change of course',             'Medium',12),
  (4, 'Transfer and deferment',       'Medium',13),
  (5, 'Hostel accommodation',         'Medium',14),
  (5, 'Identity card',                'Low',   15),
  (5, 'Welfare and student support',  'Medium',16),
  (5, 'Lost property',                'Low',   17),
  (5, 'Other',                        'Low',   18);

-- --------------------------------------------------------------- tickets
CREATE TABLE tickets (
  ticket_id      INT(11)      NOT NULL AUTO_INCREMENT,
  ticket_code    VARCHAR(20)  NOT NULL,
  student_id     INT(11)      NOT NULL,
  agent_id       INT(11)      DEFAULT NULL,
  dept_id        INT(11)      NOT NULL,
  category_id    INT(11)      DEFAULT NULL,
  -- The wording of the category as it stood when the ticket was raised. The
  -- reference above is the live row; this is the historical fact. A category
  -- renamed next session must not silently rewrite what a student chose in
  -- this one, which is why a deactivated unit also keeps its old tickets.
  category       VARCHAR(100) NOT NULL,
  subject        VARCHAR(150) NOT NULL,
  description    TEXT         NOT NULL,
  priority_level ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
  status         ENUM('Pending','In-Progress','Resolved','Closed')
                 NOT NULL DEFAULT 'Pending',
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP,
  resolved_at    DATETIME     DEFAULT NULL,
  PRIMARY KEY (ticket_id),
  -- The last guarantee that no two tickets share a tracking code, even
  -- if the generator in Ticket::nextCode were ever called unguarded.
  UNIQUE KEY uq_ticket_code (ticket_code),
  -- Agent queue retrieval, the most frequent query in the system.
  KEY ix_queue (dept_id, status, priority_level),
  -- Workload counting during routing.
  KEY ix_agent_load (agent_id, status),
  KEY ix_student_history (student_id, created_at),
  CONSTRAINT fk_ticket_student FOREIGN KEY (student_id)
    REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_ticket_agent FOREIGN KEY (agent_id)
    REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_ticket_dept FOREIGN KEY (dept_id)
    REFERENCES departments (dept_id) ON DELETE RESTRICT,
  CONSTRAINT fk_ticket_category FOREIGN KEY (category_id)
    REFERENCES ticket_categories (category_id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------- ticket_comments
CREATE TABLE ticket_comments (
  comment_id   INT(11)    NOT NULL AUTO_INCREMENT,
  ticket_id    INT(11)    NOT NULL,
  sender_id    INT(11)    NOT NULL,
  comment_text TEXT       NOT NULL,
  is_internal  TINYINT(1) NOT NULL DEFAULT 0,
  created_at   DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (comment_id),
  KEY ix_thread (ticket_id, created_at),
  CONSTRAINT fk_comment_ticket FOREIGN KEY (ticket_id)
    REFERENCES tickets (ticket_id) ON DELETE CASCADE,
  CONSTRAINT fk_comment_sender FOREIGN KEY (sender_id)
    REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------- attachments
CREATE TABLE attachments (
  attachment_id INT(11)      NOT NULL AUTO_INCREMENT,
  ticket_id     INT(11)      NOT NULL,
  uploaded_by   INT(11)      NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name   VARCHAR(255) NOT NULL,
  mime_type     VARCHAR(100) NOT NULL,
  file_size     INT(11)      NOT NULL,
  uploaded_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (attachment_id),
  UNIQUE KEY uq_stored_name (stored_name),
  KEY ix_attachment_ticket (ticket_id),
  CONSTRAINT fk_attach_ticket FOREIGN KEY (ticket_id)
    REFERENCES tickets (ticket_id) ON DELETE CASCADE,
  CONSTRAINT fk_attach_user FOREIGN KEY (uploaded_by)
    REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------- faq_articles
CREATE TABLE faq_articles (
  article_id   INT(11)      NOT NULL AUTO_INCREMENT,
  dept_id      INT(11)      NOT NULL,
  title        VARCHAR(200) NOT NULL,
  body         TEXT         NOT NULL,
  keywords     VARCHAR(255) DEFAULT NULL,
  view_count   INT(11)      NOT NULL DEFAULT 0,
  is_published TINYINT(1)   NOT NULL DEFAULT 0,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
               ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (article_id),
  KEY ix_published (is_published, dept_id),
  -- One index across the three columns together, so that a single MATCH
  -- can search a title, its body and its keywords in one pass.
  FULLTEXT KEY ft_article (title, body, keywords),
  CONSTRAINT fk_article_dept FOREIGN KEY (dept_id)
    REFERENCES departments (dept_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------- ticket assignments
-- Who held a ticket, when, and why it moved. The assignment itself is a
-- column on the ticket, because that is the question asked most often and a
-- join to answer "who has this now" would be wasteful. This table is the
-- history behind that column: the routing engine writes a row when it
-- chooses an officer, a handover writes another, and an administrator
-- reassigning a ticket writes a third. Nothing here is ever updated.
CREATE TABLE ticket_assignments (
  assignment_id INT(11)      NOT NULL AUTO_INCREMENT,
  ticket_id     INT(11)      NOT NULL,
  agent_id      INT(11)      DEFAULT NULL,
  assigned_by   INT(11)      DEFAULT NULL,
  reason        ENUM('Routing','Handover','Reassignment','Unassigned')
                NOT NULL DEFAULT 'Routing',
  note          VARCHAR(255) DEFAULT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (assignment_id),
  KEY ix_assignment_ticket (ticket_id, created_at),
  KEY ix_assignment_agent (agent_id, created_at),
  CONSTRAINT fk_assignment_ticket FOREIGN KEY (ticket_id)
    REFERENCES tickets (ticket_id) ON DELETE CASCADE,
  -- An officer whose account is removed would take the history with them,
  -- so accounts are deactivated rather than deleted and this refuses the
  -- deletion outright.
  CONSTRAINT fk_assignment_agent FOREIGN KEY (agent_id)
    REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_assignment_by FOREIGN KEY (assigned_by)
    REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------- notifications
-- FR-10 is satisfied by electronic mail, which leaves the campus and may be
-- read hours later or not at all. The questionnaire in Appendix A found that
-- most respondents reach the system from a telephone and check it directly,
-- so the same events are also recorded here and shown in the interface. The
-- two channels carry the same message; neither depends on the other.
CREATE TABLE notifications (
  notification_id INT(11)      NOT NULL AUTO_INCREMENT,
  user_id         INT(11)      NOT NULL,
  ticket_id       INT(11)      DEFAULT NULL,
  kind            VARCHAR(30)  NOT NULL,
  title           VARCHAR(150) NOT NULL,
  body            VARCHAR(400) NOT NULL,
  link            VARCHAR(120) NOT NULL DEFAULT '',
  is_read         TINYINT(1)   NOT NULL DEFAULT 0,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id),
  -- The unread count sits in the top bar of every page, so it is the one
  -- query in the system that runs on every single request.
  KEY ix_inbox (user_id, is_read, created_at),
  CONSTRAINT fk_notification_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE,
  CONSTRAINT fk_notification_ticket FOREIGN KEY (ticket_id)
    REFERENCES tickets (ticket_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------- audit log
-- Administrative acts are recorded here rather than only in the PHP error
-- log, because a log file is not something a non technical administrator can
-- be asked to read, and because the questions asked afterwards are about
-- rows: who deactivated this account, when did this category move units.
--
-- The actor is nullable so that a record outlives the account that made it;
-- the name is copied in beside the reference for the same reason.
CREATE TABLE audit_logs (
  log_id      INT(11)      NOT NULL AUTO_INCREMENT,
  actor_id    INT(11)      DEFAULT NULL,
  actor_name  VARCHAR(150) NOT NULL DEFAULT 'System',
  actor_role  VARCHAR(20)  NOT NULL DEFAULT '',
  action      VARCHAR(60)  NOT NULL,
  entity      VARCHAR(40)  NOT NULL,
  entity_ref  VARCHAR(60)  NOT NULL DEFAULT '',
  detail      VARCHAR(500) NOT NULL DEFAULT '',
  ip_address  VARCHAR(45)  NOT NULL DEFAULT '',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY ix_audit_time (created_at),
  KEY ix_audit_actor (actor_id, created_at),
  KEY ix_audit_entity (entity, entity_ref),
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id)
    REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
