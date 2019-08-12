<?php

$now = date('Y-m-d H:i:s');
$lang = $DOM->User->GetLanguage();
$settings = $DOM->Database->Query("
    INSERT INTO twilio_settings(id, twilio_account_id, name, twilio_number, twilio_number_prefix, twilio_record, allow_custom_number, is_deleted, created_at, updated_at) VALUES(:id, :twilio_account_id, :name, :twilio_number:, :twilio_number_prefix:, :twilio_record, :allow_custom_number, :is_deleted, :created_at, :updated_at)
    ON DUPLICATE KEY UPDATE twilio_account_id=:twilio_account_id, name=:name, twilio_number=:twilio_number:, twilio_number_prefix=:twilio_number_prefix:, twilio_record=:twilio_record, allow_custom_number=:allow_custom_number, is_deleted=:is_deleted, created_at=:created_at, updated_at=:updated_at
", array(
    ':id' => $post->settings->id,
    ':twilio_account_id' => $post->settings->twilio_account_id,
    ':name' => $post->settings->name,
    ':twilio_number:' => $post->settings->twilio_number,
    ':twilio_number_prefix:' => $post->settings->twilio_number_prefix,
    ':twilio_record' => $post->settings->twilio_record == 1 ? 1 : 0,
    ':allow_custom_number' => $post->settings->allow_custom_number == 1 ? 1 : 0,
    ':is_deleted' => 0,
    ':created_at' => $now,
    ':updated_at' => $now
));

$result = $DOM->Database->lastInsertId();