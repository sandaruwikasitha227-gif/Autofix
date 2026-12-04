<?php
// ---- AutoFix settings ----
define('BASE_URL', '/autofix');                 // folder name inside C:\wamp64\www
define('AI_URL', 'http://127.0.0.1:5000');      // Python AI service address
define('AI_TOKEN', 'change-this-secret-token'); // must match AI_TOKEN in python/.env
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);    // 5 MB photo limit
define('CURRENCY', 'Rs. ');
const SERVICE_CATEGORIES = ['General service','Engine diagnostics','Brakes','Tyres and alignment','Electrical and battery','Air conditioning','Oil change','Other'];
const JOB_STATUSES = ['Pending','Assigned','Diagnosing','In Repair','Completed','Delivered'];
date_default_timezone_set('Asia/Colombo');