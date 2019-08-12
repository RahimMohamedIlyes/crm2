<?php

$now = date('Y-m-d H:i:s');
$lang = $DOM->User->GetLanguage();
$accounts = $DOM->Database->Query("
    INSERT INTO twilio_accounts(id, name, twilio_account_sid, twilio_auth_token, twilio_app_sid, is_deleted, created_at, updated_at, organization_id) VALUES(:id, :name, :twilio_account_sid, :twilio_auth_token, :twilio_app_sid, :is_deleted, :created_at, :updated_at, :organization_id)
    ON DUPLICATE KEY UPDATE name=:name, twilio_account_sid=:twilio_account_sid, twilio_auth_token=:twilio_auth_token, twilio_app_sid=:twilio_app_sid, updated_at=:updated_at
", array(
    ':id' => $post->account->id,
    ':name' => $post->account->name,
    ':twilio_account_sid' => $post->account->twilio_account_sid,
    ':twilio_auth_token' => $post->account->twilio_auth_token,
    ':twilio_app_sid' => $post->account->twilio_app_sid,
    ':is_deleted' => 0,
    ':created_at' => $now,
    ':updated_at' => $now,
    ':organization_id'=> $DOM->User->GetOrganizationId(),
));

$result = $DOM->Database->lastInsertId();