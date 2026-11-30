<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Require a strong secret via .env (JWT_SECRET). Never ship a shared default.
$config['jwt_secret'] = getenv('JWT_SECRET') ?: '';
$config['jwt_expire'] = (int)(getenv('JWT_EXPIRE') ?: 86400);
$config['razorpay_key_id'] = getenv('RAZORPAY_KEY_ID') ?: '';
$config['razorpay_key_secret'] = getenv('RAZORPAY_KEY_SECRET') ?: '';
$config['razorpay_webhook_secret'] = getenv('RAZORPAY_WEBHOOK_SECRET') ?: '';
$config['smtp_host'] = getenv('SMTP_HOST') ?: '';
$config['smtp_user'] = getenv('SMTP_USER') ?: '';
$config['smtp_pass'] = getenv('SMTP_PASS') ?: '';
