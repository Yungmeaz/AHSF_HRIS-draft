-- AHSF-HRIS Database Schema
-- Clean structure-only export
-- Generated from project dump (structure only)
-- Database: ahsf_hris

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Late','On Leave') NOT NULL DEFAULT 'Present',
  `clock_in` time DEFAULT NULL,
  `clock_out` time DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `certificate_reminders` (
  `id` int(11) NOT NULL,
  `qualification_id` int(11) NOT NULL,
  `reminder_date` date NOT NULL,
  `reminder_status` enum('Pending','Sent','Completed') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `department_supervisors` (
  `id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `supervisor_user_id` int(11) NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `date_assigned` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `staff_id` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `department_id` int(11) NOT NULL,
  `job_title` varchar(150) NOT NULL,
  `project_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `employment_status` enum('Active','Inactive','On Leave') NOT NULL DEFAULT 'Active',
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employee_contracts` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `contract_type` varchar(100) DEFAULT 'One-Year Renewable',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `monthly_salary` decimal(12,2) DEFAULT NULL,
  `contract_status` enum('Draft','Active','Renewed','Expired','Terminated') NOT NULL DEFAULT 'Draft',
  `renewal_notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `contract_duration` varchar(100) DEFAULT NULL,
  `benefits` text DEFAULT NULL,
  `contract_terms` longtext DEFAULT NULL,
  `renewal_status` enum('Pending','Due for Renewal','Renewed','Not Renewed','Expired') NOT NULL DEFAULT 'Pending',
  `letter_path` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employee_contract_history` (
  `id` int(11) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `action_type` varchar(100) NOT NULL,
  `previous_details` longtext DEFAULT NULL,
  `new_details` longtext DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employee_qualifications` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `qualification_name` varchar(150) NOT NULL,
  `institution` varchar(200) NOT NULL,
  `course_of_study` varchar(150) DEFAULT NULL,
  `graduation_year` year(4) DEFAULT NULL,
  `certificate_number` varchar(100) DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `record_type` enum('Academic','Professional','Other') NOT NULL DEFAULT 'Academic',
  `start_date` date DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `verification_status` enum('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employee_record_correction_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `record_type` varchar(100) NOT NULL,
  `field_name` varchar(150) NOT NULL,
  `current_value` text DEFAULT NULL,
  `requested_value` text NOT NULL,
  `reason` text NOT NULL,
  `request_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employee_supervisors` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `supervisor_user_id` int(11) NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `date_assigned` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `leave_applications` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type` enum('Annual','Sick','Maternity','Paternity','Casual','Compassionate','Other') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text NOT NULL,
  `status` enum('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  `decision_reason` text DEFAULT NULL,
  `applied_by` int(11) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `timesheets` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `project_name` varchar(150) DEFAULT NULL,
  `work_description` text DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `break_minutes` int(11) NOT NULL DEFAULT 0,
  `regular_hours` decimal(6,2) NOT NULL DEFAULT 0.00,
  `overtime_hours` decimal(6,2) NOT NULL DEFAULT 0.00,
  `work_days` decimal(4,2) NOT NULL DEFAULT 1.00,
  `timesheet_status` enum('Draft','Submitted','Approved','Returned') NOT NULL DEFAULT 'Draft',
  `entered_by` int(11) DEFAULT NULL,
  `supervisor_id` int(11) DEFAULT NULL,
  `supervisor_notes` text DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `timesheet_approvals` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `week_start` date NOT NULL,
  `week_end` date NOT NULL,
  `submission_status` enum('Submitted','Approved','Returned') NOT NULL DEFAULT 'Submitted',
  `submitted_by` int(11) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewer_notes` text DEFAULT NULL,
  `submitted_at` datetime DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','hr','finance','supervisor','viewer','employee','management') NOT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `employee_id` int(11) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Indexes and Constraints

ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_user` (`user_id`),
  ADD KEY `idx_activity_employee` (`employee_id`),
  ADD KEY `idx_activity_action` (`action`),
  ADD KEY `idx_activity_created` (`created_at`);

ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_attendance` (`employee_id`,`attendance_date`);

ALTER TABLE `certificate_reminders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reminder_date` (`reminder_date`),
  ADD KEY `idx_qualification` (`qualification_id`);

ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_name` (`department_name`);

ALTER TABLE `department_supervisors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_department_supervisor` (`department_id`),
  ADD KEY `fk_dept_supervisor_user` (`supervisor_user_id`),
  ADD KEY `fk_dept_supervisor_assigned_by` (`assigned_by`);

ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`),
  ADD KEY `fk_employee_department` (`department_id`);

ALTER TABLE `employee_contracts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_contract_employee` (`employee_id`);

ALTER TABLE `employee_contract_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_history_contract` (`contract_id`),
  ADD KEY `idx_history_employee` (`employee_id`);

ALTER TABLE `employee_qualifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_qualification_employee` (`employee_id`);

ALTER TABLE `employee_record_correction_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_correction_employee` (`employee_id`),
  ADD KEY `idx_correction_status` (`request_status`),
  ADD KEY `idx_correction_date` (`created_at`);

ALTER TABLE `employee_supervisors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_employee_supervisor` (`employee_id`),
  ADD KEY `fk_employee_supervisor_user` (`supervisor_user_id`),
  ADD KEY `fk_employee_supervisor_assigned_by` (`assigned_by`);

ALTER TABLE `leave_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_leave_employee` (`employee_id`);

ALTER TABLE `timesheets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_timesheet_entered_by` (`entered_by`),
  ADD KEY `fk_timesheet_supervisor` (`supervisor_id`),
  ADD KEY `idx_timesheet_date` (`work_date`),
  ADD KEY `idx_timesheet_status` (`timesheet_status`),
  ADD KEY `idx_timesheet_employee` (`employee_id`);

ALTER TABLE `timesheet_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_employee_week` (`employee_id`,`week_start`),
  ADD KEY `fk_weekly_timesheet_submitter` (`submitted_by`),
  ADD KEY `fk_weekly_timesheet_reviewer` (`reviewed_by`),
  ADD KEY `idx_weekly_submission_status` (`submission_status`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `employee_id` (`employee_id`);

ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=303;

ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=485;

ALTER TABLE `certificate_reminders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

ALTER TABLE `department_supervisors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

ALTER TABLE `employee_contracts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

ALTER TABLE `employee_contract_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `employee_qualifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

ALTER TABLE `employee_record_correction_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `employee_supervisors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `leave_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

ALTER TABLE `timesheets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

ALTER TABLE `timesheet_approvals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON UPDATE CASCADE;

ALTER TABLE `department_supervisors`
  ADD CONSTRAINT `fk_dept_supervisor_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_dept_supervisor_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_dept_supervisor_user` FOREIGN KEY (`supervisor_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employee_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);

ALTER TABLE `employee_contracts`
  ADD CONSTRAINT `fk_contract_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

ALTER TABLE `employee_qualifications`
  ADD CONSTRAINT `fk_qualification_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

ALTER TABLE `employee_supervisors`
  ADD CONSTRAINT `fk_employee_supervisor_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_employee_supervisor_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_employee_supervisor_user` FOREIGN KEY (`supervisor_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `leave_applications`
  ADD CONSTRAINT `fk_leave_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON UPDATE CASCADE;

ALTER TABLE `timesheets`
  ADD CONSTRAINT `fk_timesheet_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_timesheet_entered_by` FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_timesheet_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `timesheet_approvals`
  ADD CONSTRAINT `fk_weekly_timesheet_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_weekly_timesheet_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_weekly_timesheet_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;
