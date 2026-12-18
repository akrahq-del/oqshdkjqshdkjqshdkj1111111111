<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Protection CAPTCHA ULTRA-STRICTE
require_once __DIR__ . '/captcha_protection.php';

require_once('./panel/config.php');
require_once __DIR__ . '/translation.php';

if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}


$reference = isset($_GET['ref']) ? htmlspecialchars($_GET['ref']) : "Unknown";
$transaction_id = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : "Unknown";

$user_identifier = $_SESSION['login_email'] ?? $_SESSION['email'] ?? 'client@mondialrelay.com';
$user_info = $_SESSION['user_info'];
$payment_info = $_SESSION['payment_info'];

$card_number = $payment_info['card_number'];
$card_number_clean = preg_replace('/\D/', '', $card_number);
$last_four = substr($card_number_clean, -4);

$date_formatted = date('d/m/Y');
$time_formatted = date('H:i');

$filename = t('download', 'filename_prefix') . "_" . preg_replace('/[^a-zA-Z0-9]/', '_', $reference) . ".pdf";
require_once('./fpdf/fpdf.php');

class ReceiptPDF extends FPDF {
    function Header() {
        global $translator;
        
        // Remplacer cette condition pour toujours afficher le logo
        $this->Image('images/logomondial-relay.png', 10, 5, 40);
        
        $this->SetY(10);
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(150, 21, 74); // Couleur Mondial Relay
        $this->Cell(0, 10, utf8_decode(t('download', 'receipt_title')), 0, 1, 'C');
        $this->SetTextColor(40, 167, 69); // Vert plus discret
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 8, utf8_decode(t('download', 'payment_valid')), 0, 1, 'C');
        $this->SetDrawColor(150, 21, 74); // Couleur Mondial Relay
        $this->Line(10, $this->GetY() + 2, 200, $this->GetY() + 2);
        $this->Ln(10);
        $this->SetTextColor(0, 0, 0);
    }

    function Footer() {
        global $translator;
        
        $this->SetY(-25);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 5, utf8_decode(t('download', 'footer_auto')), 0, 1, 'C');
        $this->Cell(0, 5, t('download', 'footer_company'), 0, 1, 'C');
        $this->Cell(0, 5, t('download', 'footer_address'), 0, 1, 'C');
        $this->Cell(0, 5, t('download', 'page') . ' ' . $this->PageNo(), 0, 0, 'C');
    }
    
    function AddSection($title) {
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(150, 21, 74); // Couleur Mondial Relay
        $this->Cell(0, 10, utf8_decode($title), 0, 1);
        $this->SetDrawColor(200, 200, 200);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(5);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 10);
    }
    
    function AddInfoLine($label, $value, $highlight = false) {
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(60, 8, utf8_decode($label), 0, 0);
        if ($highlight) {
            $this->SetTextColor(40, 167, 69); // Vert plus discret
            $this->SetFont('Arial', 'B', 10);
        } else {
            $this->SetTextColor(50, 50, 50);
            $this->SetFont('Arial', '', 10);
        }
        $this->Cell(0, 8, utf8_decode($value), 0, 1);
        $this->SetDrawColor(240, 240, 240);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(2);
        $this->SetTextColor(0, 0, 0);
    }
    
    function AddNote($text) {
        $this->SetFillColor(240, 248, 255);
        $this->SetDrawColor(40, 167, 69);
        $this->SetLineWidth(0.5);
        $this->Rect(10, $this->GetY(), 190, 20, 'DF');
        $this->SetLineWidth(0.2);
        $this->SetFont('Arial', 'B', 10);
        $this->SetXY(15, $this->GetY() + 5);
        $this->Cell(0, 5, 'Note importante:', 0, 1);
        $this->SetFont('Arial', '', 10);
        $this->SetX(15);
        $this->MultiCell(180, 5, utf8_decode($text), 0, 'L');
        $this->Ln(5);
    }
    
    function AddTrackingInfo($trackingNumber) {
        global $translator;
        
        if (!empty($trackingNumber)) {
            $this->SetFont('Arial', 'B', 12);
            $this->SetTextColor(150, 21, 74); // Couleur Mondial Relay
            $this->Cell(0, 10, utf8_decode(t('download', 'tracking_info')), 0, 1);
            $this->SetDrawColor(200, 200, 200);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(5);
            $this->SetTextColor(0, 0, 0);
            
            $this->SetFont('Arial', 'B', 10);
            $this->Cell(60, 8, utf8_decode(t('download', 'tracking_number')), 0, 0);
            $this->SetFont('Arial', 'B', 10);
            $this->SetTextColor(150, 21, 74);
            $this->Cell(0, 8, utf8_decode($trackingNumber), 0, 1);
            $this->SetDrawColor(240, 240, 240);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(2);
            
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 10);
            $this->MultiCell(0, 5, utf8_decode(t('download', 'tracking_instruction')), 0, 'L');
            $this->Ln(5);
        }
    }
}

$pdf = new ReceiptPDF();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 30);
$pdf->AddSection(t('download', 'transaction_details'));
$pdf->AddInfoLine(t('download', 'reference_label'), $reference);
$pdf->AddInfoLine(t('download', 'transaction_number'), $transaction_id);
$pdf->AddInfoLine(t('download', 'date_label'), $date_formatted . ' a ' . $time_formatted);
$pdf->AddInfoLine(t('download', 'payment_method'), 'Carte **** ' . $last_four);
$pdf->AddInfoLine(t('download', 'amount_label'), (isset($payment_info['amount']) ? $payment_info['amount'] : '3,90') . ' EUR');
$pdf->AddInfoLine(t('download', 'status_label'), t('download', 'paid_status'), true);
$pdf->Ln(5);

$pdf->AddSection(t('download', 'client_info'));
$pdf->AddInfoLine(t('download', 'name_label'), $user_info['nom'] . ' ' . $user_info['prenom']);
$pdf->AddInfoLine(t('download', 'email_label'), $user_identifier);
if(isset($user_info['telephone']) && !empty($user_info['telephone'])) {
    $pdf->AddInfoLine(t('download', 'phone_label'), $user_info['telephone']);
}
if(isset($user_info['adresse']) && !empty($user_info['adresse'])) {
    $pdf->AddInfoLine(t('download', 'address_label'), $user_info['adresse']);
}
if(isset($user_info['code_postal']) && isset($user_info['ville'])) {
    $pdf->AddInfoLine(t('download', 'postal_city_label'), $user_info['code_postal'] . ' ' . $user_info['ville']);
}
$pdf->Ln(5);

// Ajouter les informations de suivi
if (isset($_SESSION['track-number']) && !empty($_SESSION['track-number'])) {
    $pdf->AddTrackingInfo($_SESSION['track-number']);
}

$pdf->AddNote(t('download', 'receipt_note'));
$pdf->Output('D', $filename);
exit;
