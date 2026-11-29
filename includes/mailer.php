<?php
// includes/mailer.php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';

$MAILER_CONFIG = [
    'username' => (require __DIR__ . '/mail_config.php')['username'],
    'password' => (require __DIR__ . '/mail_config.php')['password'],
    'from_name' => 'Trace Events Tracker',
];

function send_ticket_confirmation(
    string $toEmail,
    string $toName,
    string $eventName,
    string $eventDate,
    string $startTime,
    string $venue,
    string $ticketRef
): bool {
    global $MAILER_CONFIG;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $MAILER_CONFIG['username'];
        $mail->Password   = $MAILER_CONFIG['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom($MAILER_CONFIG['username'], $MAILER_CONFIG['from_name']);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = 'Your ticket for ' . $eventName;

        $mail->Body = '
<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #1e1b4b; padding: 24px;">
  <h2 style="color: #7c3aed;">Trace Events Tracker</h2>
  <p>Hi ' . htmlspecialchars($toName, ENT_QUOTES, 'UTF-8') . ',</p>
  <p>Your registration is confirmed. Here are your ticket details:</p>
  <table style="border-collapse: collapse; width: 100%; max-width: 480px;">
    <tr>
      <td style="padding: 8px; font-weight: bold; background: #f3f0ff;">Event</td>
      <td style="padding: 8px;">' . htmlspecialchars($eventName, ENT_QUOTES, 'UTF-8') . '</td>
    </tr>
    <tr>
      <td style="padding: 8px; font-weight: bold; background: #f3f0ff;">Date</td>
      <td style="padding: 8px;">' . htmlspecialchars($eventDate, ENT_QUOTES, 'UTF-8') . '</td>
    </tr>
    <tr>
      <td style="padding: 8px; font-weight: bold; background: #f3f0ff;">Time</td>
      <td style="padding: 8px;">' . htmlspecialchars($startTime, ENT_QUOTES, 'UTF-8') . '</td>
    </tr>
    <tr>
      <td style="padding: 8px; font-weight: bold; background: #f3f0ff;">Venue</td>
      <td style="padding: 8px;">' . htmlspecialchars($venue, ENT_QUOTES, 'UTF-8') . '</td>
    </tr>
    <tr>
      <td style="padding: 8px; font-weight: bold; background: #f3f0ff;">Ticket Reference</td>
      <td style="padding: 8px; font-size: 1.1em; font-weight: bold; color: #7c3aed;">' . htmlspecialchars($ticketRef, ENT_QUOTES, 'UTF-8') . '</td>
    </tr>
  </table>
  <p style="margin-top: 20px;">Please present this ticket reference at the venue entrance for check-in.</p>
  <p style="color: #888; font-size: 0.85em;">This is an automated message from Trace Events Tracker, Strathmore University.</p>
</body>
</html>';

        $mail->AltBody = "Hi $toName,\n\nYour registration is confirmed.\n\nEvent: $eventName\nDate: $eventDate\nTime: $startTime\nVenue: $venue\nTicket Reference: $ticketRef\n\nPresent this reference at the venue entrance for check-in.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer error for ' . $toEmail . ': ' . $mail->ErrorInfo);
        return false;
    }
}