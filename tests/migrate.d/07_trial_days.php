<?php
// v7: أيام التجربة 30 (الافتراضي القديم) ← 14
check($pdo->query("SELECT setting_value FROM settings WHERE school_id = 0 AND setting_key = 'trial_days'")->fetchColumn() === '14', 'v7: أيام التجربة الافتراضية 14');
