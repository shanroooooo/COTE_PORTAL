<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

$tutor_id = $_GET['tutor_id'] ?? null;
if (!$tutor_id && isset($_SESSION['user_id'])) {
    $tutor_id = $_SESSION['user_id'];
}

error_log("Payment details API called - tutor_id: $tutor_id");

$paymentDetails = [];

if ($tutor_id) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            SELECT u.first_name, u.last_name, tp.gcash_number, tp.gcash_account_name, 
                   tp.bank_name, tp.bank_account_name, tp.bank_account_number, tp.swift_code
            FROM tutor_profiles tp
            JOIN users u ON tp.user_id = u.id
            WHERE tp.user_id = ?
        ");
        $stmt->execute([$tutor_id]);
        $tutor = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$tutor) {
            error_log("No tutor profile found for user_id: $tutor_id");
        }
        
        if ($tutor) {
            error_log("Tutor found: {$tutor['first_name']} {$tutor['last_name']} - GCash: {$tutor['gcash_number']}, Bank: {$tutor['bank_name']}");
            // GCash Payment
            if (!empty($tutor['gcash_number'])) {
                $paymentDetails['gcash'] = [
                    'name' => 'GCash',
                    'icon' => 'fas fa-mobile-alt',
                    'number' => $tutor['gcash_number'],
                    'account_name' => !empty($tutor['gcash_account_name']) ? $tutor['gcash_account_name'] : ($tutor['first_name'] . ' ' . $tutor['last_name']),
                    'description' => 'Send payment via GCash',
                    'instructions' => [
                        '1. Open your GCash app',
                        '2. Go to "Send Money"',
                        '3. Enter the GCash number above',
                        '4. Enter the amount',
                        '5. Confirm and send'
                    ],
                    'color' => 'primary'
                ];
            }
            
            // Bank Transfer
            if (!empty($tutor['bank_name'])) {
                $paymentDetails['bank'] = [
                    'name' => 'Bank Transfer',
                    'icon' => 'fas fa-university',
                    'bank_name' => $tutor['bank_name'],
                    'account_number' => $tutor['bank_account_number'],
                    'account_name' => $tutor['bank_account_name'],
                    'swift_code' => $tutor['swift_code'],
                    'description' => 'Direct bank transfer',
                    'instructions' => [
                        '1. Login to your bank app',
                        '2. Select "Fund Transfer"',
                        '3. Add payee using account details',
                        '4. Enter the amount',
                        '5. Review and confirm transfer'
                    ],
                    'color' => 'warning'
                ];
            }
        }
    } catch (Exception $e) {
        error_log('Payment details fetch error: ' . $e->getMessage());
    }
}

// If no tutor-specific details found, provide system defaults
if (empty($paymentDetails)) {
    $paymentDetails = [
        'gcash' => [
            'name' => 'GCash',
            'icon' => 'fas fa-mobile-alt',
            'number' => '09171234567',
            'account_name' => 'CTU Tutoring Portal',
            'description' => 'Send payment via GCash',
            'instructions' => [
                '1. Open your GCash app',
                '2. Go to "Send Money"',
                '3. Enter the GCash number above',
                '4. Enter the amount',
                '5. Confirm and send'
            ],
            'color' => 'primary'
        ],
        'bank' => [
            'name' => 'Bank Transfer',
            'icon' => 'fas fa-university',
            'bank_name' => 'BDO Bank',
            'account_number' => '1234-5678-9012-3456',
            'account_name' => 'CTU Tutoring Inc.',
            'swift_code' => 'BDORUS',
            'description' => 'Direct bank transfer',
            'instructions' => [
                '1. Login to your bank app',
                '2. Select "Fund Transfer"',
                '3. Add payee using account details',
                '4. Enter the amount',
                '5. Review and confirm transfer'
            ],
            'color' => 'warning'
        ]
    ];
}

error_log("API Response - methods found: " . count($paymentDetails) . ", has_gcash: " . (isset($paymentDetails['gcash']) ? 'yes' : 'no') . ", has_bank: " . (isset($paymentDetails['bank']) ? 'yes' : 'no'));

echo json_encode($paymentDetails);
?>
