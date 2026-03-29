-- ============================================================
-- Trans World - Registration System DB Migration
-- Run this on top of your existing seniordb database
-- ============================================================

USE seniordb;

ALTER TABLE `users`
  ADD COLUMN `IDNumber`      varchar(50)   DEFAULT NULL AFTER `verified`,
  ADD COLUMN `SelfieImage`   varchar(255)  DEFAULT NULL AFTER `IDNumber`,
  ADD COLUMN `IDImage`       varchar(255)  DEFAULT NULL AFTER `SelfieImage`,
  ADD COLUMN `AccountExpiry` datetime      DEFAULT NULL AFTER `IDImage`,
  ADD COLUMN `VerifyToken`   varchar(255)  DEFAULT NULL AFTER `AccountExpiry`,
  ADD COLUMN `TokenExpiry`   datetime      DEFAULT NULL AFTER `VerifyToken`;

-- verified column already exists as 'yes'/'no' — we reuse it for email verification.
-- Admin approval will be tracked via Status ('Active' = approved, 'Suspended' = pending/rejected).
-- On registration: verified = 'no', Status = 'Suspended', AccountExpiry = NOW() + 7 days (grace period).
