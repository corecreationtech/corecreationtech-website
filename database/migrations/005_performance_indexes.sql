-- 005: index for the contact-form anti-spam check (enquiries per visitor in the last 30 s).
-- Safe to run once on databases created before Part 4.
ALTER TABLE `enquiries` ADD INDEX `idx_enq_ip` (`ip_hash`, `created_at`);
