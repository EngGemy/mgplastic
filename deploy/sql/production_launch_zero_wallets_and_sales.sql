-- =============================================================================
-- MG Plastic — Production launch: zero wallets / points / buy-sell
-- =============================================================================
-- Preferred path: deploy YAML → post-deploy.sh → php artisan migrate --force
-- (migration 2027_01_01_220000_production_launch_reset_wallets_and_sales).
--
-- Use this SQL only as a manual fallback in phpMyAdmin.
-- Take a database backup first. Run the WHOLE script in one go.
--
-- KEEPS:  users, merchants, products, categories, stores, settings, network links
-- ZEROS:  wallet_accounts.balance_cents + balance_points
-- CLEARS: invoices, distributions, returns, orders, wallet history, points,
--         withdrawals, warranties/reputation tied to sales, OCR intake drafts
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

UPDATE `invoice_distributions` SET `parent_distribution_id` = NULL;
UPDATE `invoices` SET `parent_invoice_id` = NULL, `source_distribution_id` = NULL;
UPDATE `orders` SET `delivered_invoice_id` = NULL;

DELETE FROM `warranty_claims`;
DELETE FROM `warranty_items`;
DELETE FROM `warranties`;

DELETE FROM `invoice_return_items`;
DELETE FROM `invoice_returns`;
DELETE FROM `invoice_distribution_items`;
DELETE FROM `invoice_distributions`;
DELETE FROM `order_items`;
DELETE FROM `orders`;
DELETE FROM `invoice_items`;
DELETE FROM `invoices`;

DELETE FROM `withdrawal_requests`;
DELETE FROM `wallet_transactions`;
DELETE FROM `points_ledger`;

DELETE FROM `plumber_score_events`;
DELETE FROM `user_badges`;
DELETE FROM `plumber_scores`;
DELETE FROM `plumber_streaks`;

DELETE FROM `ocr_image_lines`;
DELETE FROM `ocr_images`;
DELETE FROM `ocr_batches`;
DELETE FROM `ocr_usage`;

DELETE FROM `notification_logs`;
DELETE FROM `notifications_inbox`;
DELETE FROM `notifications`;
DELETE FROM `reminder_logs`;
DELETE FROM `security_audit_logs`;

UPDATE `wallet_accounts`
SET `balance_cents` = 0, `balance_points` = 0, `updated_at` = NOW();

INSERT INTO `wallet_accounts` (`owner_id`, `currency`, `balance_cents`, `balance_points`, `created_at`, `updated_at`)
SELECT `u`.`id`, 'LYD', 0, 0, NOW(), NOW()
FROM `users` AS `u`
LEFT JOIN `wallet_accounts` AS `w` ON `w`.`owner_id` = `u`.`id` AND `w`.`currency` = 'LYD'
WHERE `w`.`id` IS NULL;

SET FOREIGN_KEY_CHECKS = 1;

-- Verify:
-- SELECT COUNT(*) AS users FROM users;
-- SELECT COUNT(*) AS products FROM products;
-- SELECT COALESCE(SUM(balance_cents),0) AS cents, COALESCE(SUM(balance_points),0) AS points FROM wallet_accounts;
-- SELECT COUNT(*) AS invoices FROM invoices;
-- SELECT COUNT(*) AS distributions FROM invoice_distributions;
-- SELECT COUNT(*) AS orders FROM orders;
