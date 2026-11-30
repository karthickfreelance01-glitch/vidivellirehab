-- =====================================================================
-- Vidivelli Rehab - FL-5 changes (30-11-2026)
-- Same as migration 2026_11_30_000001_fl5_patient_billing_stock_progress.php
-- Run ONCE (phpMyAdmin > SQL). Take a database backup first.
-- =====================================================================

-- 1. Patients: 2nd contact number + date of birth (aadhar_number already exists)
ALTER TABLE `patients`
  ADD COLUMN `contact_number_2` varchar(15) COLLATE utf8mb4_general_ci DEFAULT NULL AFTER `contact_number`,
  ADD COLUMN `date_of_birth` date DEFAULT NULL AFTER `age`;

-- 2. Patient bill: rows coming from Medicine Issue / Nurse Charges
ALTER TABLE `patient_billings`
  ADD COLUMN `source` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL AFTER `notes`,
  ADD COLUMN `source_ref` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL AFTER `source`,
  MODIFY `payment_mode` varchar(50) COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  MODIFY `account_type` varchar(255) COLLATE utf8mb4_general_ci NULL DEFAULT NULL;

-- 3. Medicine stock log
CREATE TABLE `medicine_stock_movements` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicine_id` int UNSIGNED NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int NOT NULL,
  `balance_after` int NOT NULL,
  `patient_id` int UNSIGNED DEFAULT NULL,
  `reference` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medicine_stock_movements_medicine_id_index` (`medicine_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3a. Opening stock entry for every medicine (received - already issued)
INSERT INTO `medicine_stock_movements`
  (`medicine_id`, `type`, `quantity`, `balance_after`, `note`, `created_at`, `updated_at`)
SELECT
  m.id,
  'opening',
  CAST(m.stock AS SIGNED) - COALESCE(i.qty, 0),
  CAST(m.stock AS SIGNED) - COALESCE(i.qty, 0),
  CONCAT('Opening stock (received ', CAST(m.stock AS SIGNED), ' - issued ', COALESCE(i.qty, 0), ')'),
  NOW(), NOW()
FROM `medicines` m
LEFT JOIN (
  SELECT drug_id, CAST(SUM(drug_count) AS SIGNED) AS qty
  FROM `medicine_issues`
  GROUP BY drug_id
) i ON i.drug_id = m.id;

-- 3b. medicines.stock becomes the LIVE stock (run right after 3a, only once)
UPDATE `medicines` m
LEFT JOIN (
  SELECT drug_id, CAST(SUM(drug_count) AS SIGNED) AS qty
  FROM `medicine_issues`
  GROUP BY drug_id
) i ON i.drug_id = m.id
SET m.stock = CAST(m.stock AS SIGNED) - COALESCE(i.qty, 0);

-- 4. Nurse progress sheet
ALTER TABLE `nurse_notes`
  ADD COLUMN `staff_id` bigint UNSIGNED DEFAULT NULL AFTER `patient_id`,
  ADD COLUMN `shift` varchar(20) DEFAULT NULL AFTER `note_date`,
  ADD COLUMN `general_condition` varchar(100) DEFAULT NULL,
  ADD COLUMN `sleep` varchar(100) DEFAULT NULL,
  ADD COLUMN `appetite` varchar(100) DEFAULT NULL,
  ADD COLUMN `bowel_bladder` varchar(100) DEFAULT NULL,
  ADD COLUMN `medication_compliance` varchar(50) DEFAULT NULL,
  ADD COLUMN `withdrawal_symptoms` text,
  ADD COLUMN `behaviour` text,
  ADD COLUMN `progress_status` varchar(30) DEFAULT NULL;

-- 5. Counsellor progress sheet
ALTER TABLE `counsellor_notes`
  ADD COLUMN `session_no` int UNSIGNED DEFAULT NULL AFTER `note_date`,
  ADD COLUMN `session_type` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL AFTER `session_no`,
  ADD COLUMN `motivation_level` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  ADD COLUMN `craving_level` tinyint UNSIGNED DEFAULT NULL,
  ADD COLUMN `progress_status` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  ADD COLUMN `plan` text COLLATE utf8mb4_general_ci,
  ADD COLUMN `next_session_date` date DEFAULT NULL;

-- 6. Psychologist notes
CREATE TABLE `psychologist_notes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` bigint UNSIGNED NOT NULL,
  `staff_id` bigint UNSIGNED DEFAULT NULL,
  `note_date` date NOT NULL,
  `session_no` int UNSIGNED DEFAULT NULL,
  `presenting_complaints` text COLLATE utf8mb4_unicode_ci,
  `behaviour_observation` text COLLATE utf8mb4_unicode_ci,
  `mood_affect` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `thought_content` text COLLATE utf8mb4_unicode_ci,
  `insight_judgement` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `craving_level` tinyint UNSIGNED DEFAULT NULL,
  `assessment_tool` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assessment_score` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `therapy_given` text COLLATE utf8mb4_unicode_ci,
  `progress_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `plan` text COLLATE utf8mb4_unicode_ci,
  `next_session_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `document` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `psychologist_notes_patient_id_index` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Mark the Laravel migration as done, so "php artisan migrate" won't run it again
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_30_000001_fl5_patient_billing_stock_progress', IFNULL(MAX(`batch`), 0) + 1
FROM `migrations`;
