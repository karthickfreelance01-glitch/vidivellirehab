-- Vidivelli Rehab: live DB update for migrations 2026_12_08_000001 and 2026_12_20_000001..000004
-- Back up the database (at least patient_bills and patients) before running.

-- 1) intake_forms
CREATE TABLE IF NOT EXISTS `intake_forms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `form_type` varchar(40) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `staff_id` bigint unsigned DEFAULT NULL,
  `form_date` date NOT NULL,
  `data` longtext,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `intake_forms_form_type_index` (`form_type`),
  KEY `intake_forms_patient_id_index` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) patients: father_name, mother_name  (skip this if the columns already exist)
ALTER TABLE `patients`
  ADD COLUMN `father_name` varchar(255) DEFAULT NULL AFTER `occupation`,
  ADD COLUMN `mother_name` varchar(255) DEFAULT NULL AFTER `father_name`;

-- 3) billing_receipts
CREATE TABLE IF NOT EXISTS `billing_receipts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `receipt_no` varchar(50) NOT NULL,
  `patient_id` int unsigned NOT NULL,
  `bill_date` date NOT NULL,
  `payment_mode` varchar(50) DEFAULT NULL,
  `account_type` varchar(255) DEFAULT NULL,
  `previous_pending` decimal(12,2) NOT NULL DEFAULT 0.00,
  `pending_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `new_charges` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_now` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(12,2) NOT NULL DEFAULT 0.00,
  `advance_after` decimal(12,2) NOT NULL DEFAULT 0.00,
  `details` longtext,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `billing_receipts_receipt_no_index` (`receipt_no`),
  KEY `billing_receipts_patient_id_index` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) payment_receipt_numbers
CREATE TABLE IF NOT EXISTS `payment_receipt_numbers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4b) Give existing payments in patient_bills.payments a receipt no (RCP00001...), oldest date first.
--     Safe to re-run: payments that already have a receipt_no are skipped.
DROP PROCEDURE IF EXISTS `number_old_payments`;
DELIMITER $$
CREATE PROCEDURE `number_old_payments`()
BEGIN
  DECLARE done INT DEFAULT 0;
  DECLARE v_bill BIGINT;
  DECLARE v_pay LONGTEXT;
  DECLARE v_item LONGTEXT;
  DECLARE v_rno VARCHAR(100);
  DECLARE v_idx INT;
  DECLARE v_len INT;
  DECLARE cur_bills CURSOR FOR
    SELECT id, payments FROM patient_bills
    WHERE payments IS NOT NULL AND JSON_VALID(payments) AND JSON_TYPE(payments) = 'ARRAY'
    ORDER BY id;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

  DROP TEMPORARY TABLE IF EXISTS tmp_old_payments;
  CREATE TEMPORARY TABLE tmp_old_payments (bill_id BIGINT, idx INT, pay_date VARCHAR(50));

  OPEN cur_bills;
  bills_loop: LOOP
    FETCH cur_bills INTO v_bill, v_pay;
    IF done THEN LEAVE bills_loop; END IF;
    SET v_len = JSON_LENGTH(v_pay);
    SET v_idx = 0;
    WHILE v_idx < v_len DO
      SET v_item = JSON_EXTRACT(v_pay, CONCAT('$[', v_idx, ']'));
      IF JSON_TYPE(v_item) = 'OBJECT' THEN
        SET v_rno = JSON_UNQUOTE(JSON_EXTRACT(v_item, '$.receipt_no'));
        IF (v_rno IS NULL OR v_rno IN ('', '0', 'null'))
           AND CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(v_item, '$.amount')), '0') AS DECIMAL(14,2)) > 0 THEN
          INSERT INTO tmp_old_payments
            VALUES (v_bill, v_idx, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(v_item, '$.date')), ''));
        END IF;
      END IF;
      SET v_idx = v_idx + 1;
    END WHILE;
  END LOOP;
  CLOSE cur_bills;

  BEGIN
    DECLARE done2 INT DEFAULT 0;
    DECLARE b BIGINT;
    DECLARE i INT;
    DECLARE new_id BIGINT;
    DECLARE cur_p CURSOR FOR SELECT bill_id, idx FROM tmp_old_payments ORDER BY pay_date, bill_id, idx;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done2 = 1;
    OPEN cur_p;
    p_loop: LOOP
      FETCH cur_p INTO b, i;
      IF done2 THEN LEAVE p_loop; END IF;
      INSERT INTO payment_receipt_numbers (created_at) VALUES (NOW());
      SET new_id = LAST_INSERT_ID();
      UPDATE patient_bills
        SET payments = JSON_SET(payments, CONCAT('$[', i, '].receipt_no'),
                                CONCAT('RCP', IF(new_id < 100000, LPAD(new_id, 5, '0'), new_id)))
        WHERE id = b;
    END LOOP;
    CLOSE cur_p;
  END;

  DROP TEMPORARY TABLE IF EXISTS tmp_old_payments;
END$$
DELIMITER ;

START TRANSACTION;
CALL `number_old_payments`();
COMMIT;
DROP PROCEDURE IF EXISTS `number_old_payments`;

-- 5) staff_salary_payments
CREATE TABLE IF NOT EXISTS `staff_salary_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int unsigned NOT NULL,
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_mode` varchar(50) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_salary_payments_staff_id_index` (`staff_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Mark the migrations as run, so "php artisan migrate" won't try them again
INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.name, b.nb
FROM (
  SELECT '2026_12_08_000001_create_intake_forms_table' AS name
  UNION ALL SELECT '2026_12_20_000001_add_parent_names_to_patients_table'
  UNION ALL SELECT '2026_12_20_000002_create_billing_receipts_table'
  UNION ALL SELECT '2026_12_20_000003_create_payment_receipt_numbers_table'
  UNION ALL SELECT '2026_12_20_000004_create_staff_salary_payments_table'
) m
CROSS JOIN (SELECT COALESCE(MAX(batch), 0) + 1 AS nb FROM `migrations`) b
WHERE m.name NOT IN (SELECT `migration` FROM `migrations`);
