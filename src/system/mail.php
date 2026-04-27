<?php
/**
 * mail.php - Centralni mail modul za HSS sustav
 * PHPMailer + SMTP (tournament@archery.hr)
 * Ručno uključivanje - bez Composera
 */

// Definiraj putanju do PHPMailer mape
define('PHPMailer_DIR', __DIR__ . '/phpmailer/src/');

// Uključi potrebne PHPMailer klase
require_once PHPMailer_DIR . 'Exception.php';
require_once PHPMailer_DIR . 'PHPMailer.php';
require_once PHPMailer_DIR . 'SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Funkcija za slanje emaila
 *
 * @param string $to Primatelj
 * @param string $subject Naslov
 * @param string $message Poruka (plain text)
 * @param string $from_name Ime pošiljatelja (opcionalno)
 * @return bool true ako je poslano, false ako nije
 */
function hss_send_mail($to, $subject, $message, $from_name = 'HSS Prijave')
{
    $mail = new PHPMailer(true);

    try {
        // SMTP postavke - TVOJE POSTAVKE
        $mail->isSMTP();
        $mail->Host       = 'mail.archery.hr';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'tournament@archery.hr';
        $mail->Password   = 'AJA42ne"';  // Tvoja lozinka
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
        $mail->Port       = 465;
        
        // Ostale postavke
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 30; // Timeout od 30 sekundi
        
        // Pošiljatelj i primatelj
        $mail->setFrom('tournament@archery.hr', $from_name);
        $mail->addAddress($to);
        $mail->addReplyTo('tournament@archery.hr', $from_name);
        
        // Sadržaj emaila
        $mail->isHTML(false); // Plain text
        $mail->Subject = $subject;
        $mail->Body    = $message;
        
        // Pošalji
        $mail->send();
        
        // Log uspjeha
        error_log("HSS MAIL: Email uspješno poslan na: $to");
        return true;

    } catch (Exception $e) {
        // Log greške
        error_log("HSS MAIL ERROR: " . $mail->ErrorInfo);
        return false;
    } catch (\Exception $e) {
        // Za slučaj da Exception klasa nije PHPMailerova
        error_log("HSS MAIL ERROR (generic): " . $e->getMessage());
        return false;
    }
}

/**
 * Test funkcija - pozovi je direktno za testiranje
 */
function hss_test_mail($test_email) {
    $subject = "Test mail iz HSS sustava";
    $message = "Ovo je testni mail.\n\n";
    $message .= "Vrijeme slanja: " . date('Y-m-d H:i:s') . "\n";
    $message .= "Server: " . ($_SERVER['SERVER_NAME'] ?? 'localhost') . "\n";
    
    $result = hss_send_mail($test_email, $subject, $message);
    
    if ($result) {
        return "OK - Test mail poslan na $test_email";
    } else {
        return "GREŠKA - Test mail nije poslan";
    }
}

// Ako se skripta pozove direktno za test
if (basename($_SERVER['PHP_SELF']) === 'mail.php' && isset($_GET['test'])) {
    header('Content-Type: text/plain');
    $test_email = $_GET['email'] ?? 'test@archery.hr';
    echo hss_test_mail($test_email);
    exit;
}