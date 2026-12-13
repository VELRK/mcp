-- Rollback Migration: Drop Call Centre tables
DROP TABLE IF EXISTS `vendor_cc_audit_logs`;
DROP TABLE IF EXISTS `vendor_cc_campaigns`;
DROP TABLE IF EXISTS `vendor_cc_scripts`;
DROP TABLE IF EXISTS `vendor_cc_callbacks`;
DROP TABLE IF EXISTS `vendor_cc_call_legs`;
DROP TABLE IF EXISTS `vendor_cc_employees`;
DROP TABLE IF EXISTS `vendor_cc_departments`;
