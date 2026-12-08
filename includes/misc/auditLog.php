<?php

namespace misc\auditLog;
use misc\mysql;
use dashboard\primary;

function send($event)
{

        $query = mysql\query("SELECT `auditLogWebhook` FROM `apps` WHERE `secret` = ?",[$_SESSION['app']]);

        $row = mysqli_fetch_array($query->result);
        if(!is_null($row['auditLogWebhook'])) {
                primary\wh_log($row['auditLogWebhook'], "**User:** " . $_SESSION['username'] . "**Event:** $event", "");
        }
        else {
                $query = mysql\query("INSERT INTO `auditLog` (`user`, `event`, `time`, `app`) VALUES (?, ?, ?, ?)",[$_SESSION['username'], $event, time(), $_SESSION['app']]);
        }
}

function panelLog($action, $details = null)
{
    $username = $_SESSION['username'] ?? 'System';
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
    $timestamp = time();
    mysql\query("INSERT INTO `panel_audit_logs` (`username`, `action`, `details`, `ip`, `timestamp`) VALUES (?, ?, ?, ?, ?)", [$username, $action, $details, $ip, $timestamp]);
}
