-- Rollback Migration: Drop Multi-Tenant AI Voice Agent tables
DROP TABLE IF EXISTS `vendor_voice_agent_tools`;
DROP TABLE IF EXISTS `vendor_voice_usage`;
DROP TABLE IF EXISTS `vendor_voice_transcripts`;
DROP TABLE IF EXISTS `vendor_voice_call_events`;
DROP TABLE IF EXISTS `vendor_voice_calls`;
DROP TABLE IF EXISTS `vendor_voice_phone_numbers`;
DROP TABLE IF EXISTS `vendor_voice_agents`;
