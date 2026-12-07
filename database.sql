-- ================================================================
-- BARANGAY HEALTH MANAGEMENT SYSTEM - DATABASE SCHEMA
-- Database Name: bs
-- ================================================================

CREATE DATABASE IF NOT EXISTS `bs` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `bs`;

-- ----------------------------------------------------------------
-- 1. USERS TABLE (Admin, BHW, Patient)
-- ----------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','health_worker','patient') NOT NULL DEFAULT 'patient',
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `gender` ENUM('Male','Female','Other') DEFAULT NULL,
  `date_of_birth` DATE DEFAULT NULL,
  `profile_picture` VARCHAR(255) DEFAULT 'default.png',
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 2. PATIENT MEDICAL HISTORY
-- ----------------------------------------------------------------
CREATE TABLE `medical_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `condition_name` VARCHAR(255) NOT NULL,
  `diagnosis_date` DATE DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `recorded_by` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 3. TREATMENTS
-- ----------------------------------------------------------------
CREATE TABLE `treatments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `treatment_name` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `treatment_date` DATE NOT NULL,
  `recorded_by` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 4. APPOINTMENTS
-- ----------------------------------------------------------------
CREATE TABLE `appointments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `health_worker_id` INT DEFAULT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `purpose` VARCHAR(255) NOT NULL,
  `status` ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `notes` TEXT DEFAULT NULL,
  `email_sent` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`health_worker_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 5. MEDICINES INVENTORY
-- ----------------------------------------------------------------
CREATE TABLE `medicines` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT 0,
  `unit` VARCHAR(50) DEFAULT 'pcs',
  `expiry_date` DATE DEFAULT NULL,
  `added_by` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`added_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 6. DISPENSED MEDICINES
-- ----------------------------------------------------------------
CREATE TABLE `dispensed_medicines` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `medicine_id` INT NOT NULL,
  `dosage` VARCHAR(100) NOT NULL,
  `frequency` VARCHAR(100) NOT NULL,
  `quantity_given` INT NOT NULL DEFAULT 1,
  `dispensed_date` DATE NOT NULL,
  `dispensed_by` INT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`dispensed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 7. IMMUNIZATION SCHEDULES
-- ----------------------------------------------------------------
CREATE TABLE `immunizations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `vaccine_name` VARCHAR(255) NOT NULL,
  `dose_number` INT DEFAULT 1,
  `scheduled_date` DATE NOT NULL,
  `administered_date` DATE DEFAULT NULL,
  `status` ENUM('scheduled','completed','missed') DEFAULT 'scheduled',
  `administered_by` INT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`administered_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 8. CHAT MESSAGES
-- ----------------------------------------------------------------
CREATE TABLE `chat_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sender_id` INT NOT NULL,
  `receiver_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 9. FEEDBACK
-- ----------------------------------------------------------------
CREATE TABLE `feedback` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `rating` INT DEFAULT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `status` ENUM('pending','reviewed') DEFAULT 'pending',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 10. SYSTEM SETTINGS (optional)
-- ----------------------------------------------------------------
CREATE TABLE `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- DEFAULT DATA
-- ----------------------------------------------------------------

-- Default Admin Account (password: admin123)
INSERT INTO `users` (`first_name`, `last_name`, `email`, `password`, `role`, `phone`, `address`, `gender`, `date_of_birth`, `status`)
VALUES ('System', 'Administrator', 'admin@barangay.com', '$2y$10$Zt4Bdq7H050Kg5hQyfsO4.6pqxv7WkwIGzmZdo47DZP6CWzA5A7dS', 'admin', '09171234567', 'Barangay Hall', 'Male', '1990-01-01', 'active');

-- Default Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('system_name', 'Barangay Health Management System'),
('barangay_name', 'Barangay Health Center'),
('contact_email', 'admin@barangay.com'),
('contact_phone', '09171234567');

-- ----------------------------------------------------------------
-- SAMPLE SEED DATA (All sample accounts use password: password123)
-- ----------------------------------------------------------------

-- Health Workers (IDs 2-4) & Patients (IDs 5-12)
INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `password`, `role`, `phone`, `address`, `gender`, `date_of_birth`, `status`) VALUES
(2, 'Maria', 'Santos', 'maria.santos@barangay.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'health_worker', '09181112233', 'Purok 1, Barangay Mabini', 'Female', '1988-05-14', 'active'),
(3, 'Jose', 'Reyes', 'jose.reyes@barangay.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'health_worker', '09192223344', 'Purok 2, Barangay Mabini', 'Male', '1984-09-22', 'active'),
(4, 'Elena', 'Cruz', 'elena.cruz@barangay.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'health_worker', '09203334455', 'Purok 3, Barangay Mabini', 'Female', '1991-11-08', 'active'),
(5, 'Juan', 'Dela Cruz', 'juan.delacruz@gmail.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'patient', '09174445566', 'Purok 1, Sitio Maligaya', 'Male', '1985-04-12', 'active'),
(6, 'Ana', 'Mendoza', 'ana.mendoza@gmail.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'patient', '09185556677', 'Purok 2, Sitio Pag-asa', 'Female', '1992-08-23', 'active'),
(7, 'Pedro', 'Bautista', 'pedro.bautista@gmail.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'patient', '09196667788', 'Purok 4, Sitio Bagong Silang', 'Male', '1968-11-05', 'active'),
(8, 'Rosa', 'Villanueva', 'rosa.villanueva@gmail.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'patient', '09217778899', 'Purok 3, Sitio Sampaguita', 'Female', '1998-02-19', 'active'),
(9, 'Carlo', 'Garcia', 'carlo.garcia@gmail.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'patient', '09228889900', 'Purok 1, Sitio Maligaya', 'Male', '2021-06-15', 'active'),
(10, 'Liza', 'Ramos', 'liza.ramos@gmail.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'patient', '09239990011', 'Purok 5, Sitio Masaya', 'Female', '1975-09-30', 'active'),
(11, 'Mark', 'Torres', 'mark.torres@gmail.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'patient', '09241110022', 'Purok 2, Sitio Pag-asa', 'Male', '2001-12-03', 'active'),
(12, 'Sofia', 'Aquino', 'sofia.aquino@gmail.com', '$2y$10$ke/ARKbWKXGSi7Vl1eB.JelTNYabdi5gQPW4/ydt.wiWGguvSW6nK', 'patient', '09252221133', 'Purok 4, Sitio Bagong Silang', 'Female', '2024-03-10', 'active');

-- Medical History
INSERT INTO `medical_history` (`patient_id`, `condition_name`, `diagnosis_date`, `notes`, `recorded_by`) VALUES
(5, 'Stage 1 Hypertension', '2025-03-15', 'Advised low-sodium diet and daily blood pressure monitoring.', 2),
(6, 'Iron Deficiency Anemia (Prenatal)', '2026-08-10', 'Second trimester pregnancy; prescribed ferrous sulfate with folic acid.', 2),
(7, 'Type 2 Diabetes Mellitus', '2024-07-20', 'Maintained on Metformin 500mg; regular fasting blood sugar checks.', 3),
(7, 'Essential Hypertension', '2023-11-12', 'Controlled with Losartan 50mg daily.', 3),
(8, 'Mild Persistent Asthma', '2025-01-18', 'Triggered by dust and cold weather; advised to keep salbutamol inhaler.', 4),
(9, 'Allergic Rhinitis', '2026-05-04', 'Mild seasonal sneezing and nasal congestion.', 2),
(10, 'Osteoarthritis (Right Knee)', '2025-09-22', 'Experiences mild joint stiffness in the morning; advised light stretching.', 3),
(11, 'Acute Gastritis', '2026-10-14', 'Advised regular meal schedule and avoiding spicy or acidic foods.', 4);

-- Treatments
INSERT INTO `treatments` (`patient_id`, `treatment_name`, `description`, `treatment_date`, `recorded_by`) VALUES
(5, 'Blood Pressure Monitoring & Lifestyle Counseling', 'BP recorded at 135/85 mmHg. Reviewed salt intake and walking routine.', '2026-11-10', 2),
(6, 'Prenatal Checkup & Fetal Heartbeat Monitoring', 'Fundal height normal for 28 weeks; fetal heart rate 144 bpm.', '2026-11-18', 2),
(7, 'Fasting Blood Sugar & Foot Exam', 'FBS 124 mg/dL. No signs of peripheral neuropathy or foot lesions.', '2026-11-20', 3),
(8, 'Salbutamol Nebulization Therapy', 'Administered 1 nebule due to mild wheezing; breathing stabilized after 15 mins.', '2026-11-25', 4),
(9, 'Pediatric Growth & Nutrition Assessment', 'Height and weight within normal percentile for age 5.', '2026-11-28', 2),
(10, 'Joint Pain Management & Warm Compress', 'Applied warm compress and provided stretching guidance for knee discomfort.', '2026-12-01', 3),
(11, 'Wound Cleaning & Dressing', 'Cleaned minor abrasion on left forearm and applied sterile dressing.', '2026-12-03', 4),
(12, 'Infant Wellness & Weight Check', 'Weight 11.4 kg, active and feeding well.', '2026-12-05', 2);

-- Appointments
INSERT INTO `appointments` (`patient_id`, `health_worker_id`, `appointment_date`, `appointment_time`, `purpose`, `status`, `notes`, `email_sent`) VALUES
(5, 2, '2026-11-10', '09:00:00', 'Monthly Blood Pressure Checkup', 'completed', 'BP stable; continue maintenance medication.', 1),
(6, 2, '2026-11-18', '10:00:00', 'Prenatal Follow-up Visit', 'completed', 'Given prenatal vitamins for 30 days.', 1),
(7, 3, '2026-11-20', '08:30:00', 'Diabetes & Hypertension Review', 'completed', 'Bring previous lab results.', 1),
(8, 4, '2026-11-25', '14:00:00', 'Asthma Consultation', 'completed', 'Nebulization done at the center.', 1),
(10, 3, '2026-12-01', '11:00:00', 'Knee Pain Follow-up', 'completed', 'Advised follow-up in 2 weeks if pain persists.', 1),
(5, 2, '2026-12-07', '09:30:00', 'BP Monitoring & Medicine Refill', 'confirmed', 'Scheduled for morning clinic.', 1),
(6, 2, '2026-12-08', '10:30:00', 'Third Trimester Prenatal Checkup', 'confirmed', 'Prepare maternal health booklet.', 1),
(9, 4, '2026-12-09', '13:30:00', 'Pediatric Checkup & Cough', 'pending', 'Parent requested afternoon slot.', 0),
(11, 3, '2026-12-10', '15:00:00', 'Wound Dressing Follow-up', 'pending', 'Check healing progress of forearm abrasion.', 0),
(7, 3, '2026-12-04', '09:00:00', 'Laboratory Referral Pickup', 'cancelled', 'Patient rescheduled for next week.', 1);

-- Medicines Inventory
INSERT INTO `medicines` (`id`, `name`, `description`, `quantity`, `unit`, `expiry_date`, `added_by`) VALUES
(1, 'Paracetamol 500mg', 'Analgesic and antipyretic for fever and mild pain', 450, 'tablets', '2028-06-30', 1),
(2, 'Amoxicillin 500mg', 'Broad-spectrum antibiotic for bacterial infections', 180, 'capsules', '2027-11-15', 1),
(3, 'Losartan 50mg', 'Angiotensin II receptor blocker for hypertension', 220, 'tablets', '2028-03-20', 2),
(4, 'Metformin 500mg', 'Oral hypoglycemic agent for Type 2 Diabetes', 200, 'tablets', '2028-01-31', 3),
(5, 'Salbutamol 2.5mg/2.5mL', 'Bronchodilator nebule for asthma and bronchospasm', 35, 'nebules', '2027-08-10', 4),
(6, 'Cetirizine 10mg', 'Antihistamine for allergies and rhinitis', 300, 'tablets', '2028-09-12', 2),
(7, 'Ferrous Sulfate + Folic Acid', 'Iron and folate supplement for prenatal care and anemia', 260, 'tablets', '2027-12-25', 2),
(8, 'Oral Rehydration Salts (ORS)', 'Electrolyte replacement powder for dehydration', 120, 'sachets', '2028-04-18', 3),
(9, 'Mefenamic Acid 500mg', 'NSAID for mild to moderate pain and inflammation', 15, 'capsules', '2027-02-28', 1),
(10, 'Ascorbic Acid 500mg', 'Vitamin C supplement for immune support', 500, 'tablets', '2028-10-05', 1);

-- Dispensed Medicines
INSERT INTO `dispensed_medicines` (`patient_id`, `medicine_id`, `dosage`, `frequency`, `quantity_given`, `dispensed_date`, `dispensed_by`, `notes`) VALUES
(5, 3, '50mg', 'Once daily in the morning', 30, '2026-11-10', 2, '30-day maintenance supply for hypertension.'),
(6, 7, '1 tablet', 'Once daily after meal', 30, '2026-11-18', 2, 'Prenatal iron supplementation.'),
(7, 4, '500mg', 'Twice daily with meals', 60, '2026-11-20', 3, '30-day diabetes maintenance supply.'),
(7, 3, '50mg', 'Once daily', 30, '2026-11-20', 3, 'Blood pressure maintenance refill.'),
(8, 5, '1 nebule', 'Every 6-8 hours as needed for wheezing', 3, '2026-11-25', 4, '1 used at clinic, 2 given for home nebulizer.'),
(9, 6, '5mg (half tablet)', 'Once daily at bedtime', 5, '2026-11-28', 2, 'For allergic rhinitis symptoms.'),
(10, 9, '500mg', 'Every 8 hours as needed for pain', 10, '2026-12-01', 3, 'Take after meals to avoid stomach upset.'),
(11, 1, '500mg', 'Every 6 hours as needed for fever/pain', 10, '2026-12-03', 4, 'For post-abrasion discomfort.');

-- Immunizations
INSERT INTO `immunizations` (`patient_id`, `vaccine_name`, `dose_number`, `scheduled_date`, `administered_date`, `status`, `administered_by`, `notes`) VALUES
(12, 'BCG Vaccine', 1, '2024-03-15', '2024-03-15', 'completed', 2, 'Administered at birth; no adverse reaction.'),
(12, 'Pentavalent (DPT-HepB-Hib)', 3, '2024-07-10', '2024-07-12', 'completed', 2, 'Completed primary series.'),
(12, 'MMR (Measles, Mumps, Rubella)', 1, '2026-12-12', NULL, 'scheduled', NULL, 'Scheduled booster dose at Barangay Health Center.'),
(9, 'Influenza Vaccine', 1, '2026-11-15', '2026-11-15', 'completed', 4, 'Annual flu shot administered.'),
(9, 'Oral Polio Vaccine (OPV) Booster', 1, '2026-12-18', NULL, 'scheduled', NULL, 'Routine pediatric booster.'),
(6, 'Tetanus Toxoid (TT)', 2, '2026-11-18', '2026-11-18', 'completed', 2, 'Maternal tetanus protection.'),
(7, 'Pneumococcal Vaccine (PPSV23)', 1, '2026-11-25', NULL, 'missed', NULL, 'Patient was unable to attend; needs rescheduling.'),
(10, 'Influenza Vaccine', 1, '2026-12-15', NULL, 'scheduled', NULL, 'Senior/adult preventive vaccination.');

-- Chat Messages
INSERT INTO `chat_messages` (`sender_id`, `receiver_id`, `message`, `is_read`, `created_at`) VALUES
(5, 2, 'Good morning Ma\'am Maria, pwede po ba magpa-BP checkup bukas ng umaga?', 1, '2026-12-06 08:15:00'),
(2, 5, 'Good morning po Mang Juan! Opo, 9:30 AM po bukas. Dalhin niyo po yung monitoring card ninyo.', 1, '2026-12-06 08:22:00'),
(5, 2, 'Sige po, maraming salamat!', 1, '2026-12-06 08:25:00'),
(6, 2, 'Hello po Nurse Maria, tuloy po ba prenatal checkup ko sa Dec 8?', 1, '2026-12-06 10:05:00'),
(2, 6, 'Yes Ana, confirmed na ang schedule mo sa Dec 8 at 10:30 AM. See you!', 0, '2026-12-06 10:12:00'),
(8, 4, 'Ma\'am Elena, nagamit ko na po yung isang nebule kagabi. Okay na po pakiramdam ko ngayon.', 1, '2026-12-06 14:30:00'),
(4, 8, 'Mabuti naman Rosa. Iwas muna sa alikabok at uminom ng maraming tubig.', 0, '2026-12-06 14:40:00'),
(11, 3, 'Sir Jose, kailangan ko po ba bumalik para palitan yung dressing ng sugat ko?', 1, '2026-12-07 09:00:00'),
(3, 11, 'Opo Mark, balik ka sa Dec 10 ng 3:00 PM para ma-check natin at mapalitan ang bandage.', 0, '2026-12-07 09:10:00'),
(1, 2, 'Maria, please submit the weekly medicine inventory report before 5 PM today.', 0, '2026-12-07 11:00:00');

-- Feedback
INSERT INTO `feedback` (`user_id`, `subject`, `message`, `rating`, `status`) VALUES
(5, 'Fast and friendly BP checkup', 'The health workers were very accommodating and explained my blood pressure readings clearly.', 5, 'reviewed'),
(6, 'Great prenatal care service', 'Thank you to Nurse Maria for guiding me through my prenatal checkups and providing free vitamins.', 5, 'reviewed'),
(8, 'Quick nebulization response', 'I was attended to immediately when I had mild asthma symptoms. Very grateful for the center.', 5, 'reviewed'),
(10, 'Helpful consultation', 'The staff listened patiently to my knee pain concerns, though the waiting area was a bit warm.', 4, 'pending'),
(11, 'Clean wound dressing service', 'Very clean and gentle when cleaning my wound. Thank you!', 5, 'pending'),
(7, 'Medicine refill reminder', 'Online appointment booking made it much easier to pick up my maintenance medicines.', 4, 'reviewed');
