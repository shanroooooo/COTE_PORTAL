<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$isModal = isset($_GET['modal']) && $_GET['modal'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .terms-container {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: #e2e8f0;
            min-height: 100vh;
            padding: 40px 20px;
            font-family: 'Inter', sans-serif;
        }

        .terms-content {
            max-width: 900px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 50px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
        }

        .terms-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .terms-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #4fd1c5 0%, #6366f1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
        }

        .terms-header p {
            color: #94a3b8;
            font-size: 1rem;
        }

        .terms-section {
            margin-bottom: 35px;
        }

        .terms-section h2 {
            color: #4fd1c5;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .terms-section h3 {
            color: #cbd5e1;
            font-size: 1.1rem;
            font-weight: 600;
            margin-top: 20px;
            margin-bottom: 10px;
        }

        .terms-section p {
            color: #cbd5e1;
            line-height: 1.8;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }

        .terms-section ul, .terms-section ol {
            color: #cbd5e1;
            margin-left: 20px;
            margin-bottom: 15px;
        }

        .terms-section li {
            margin-bottom: 10px;
            line-height: 1.8;
            font-size: 0.95rem;
        }

        .terms-section strong {
            color: #e2e8f0;
            font-weight: 600;
        }

        .terms-footer {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .terms-footer p {
            color: #94a3b8;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }

        .back-button {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #4fd1c5 0%, #6366f1 100%);
            color: white;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            cursor: pointer;
            margin-right: 10px;
        }

        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 209, 197, 0.3);
            color: white;
        }

        .accept-button {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .accept-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
            color: white;
        }

        @media (max-width: 768px) {
            .terms-content {
                padding: 30px;
            }

            .terms-header h1 {
                font-size: 1.8rem;
            }

            .terms-section h2 {
                font-size: 1.2rem;
            }
        }

        .highlight-box {
            background: rgba(79, 209, 197, 0.1);
            border-left: 4px solid #4fd1c5;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            color: #cbd5e1;
        }

        .highlight-box strong {
            color: #4fd1c5;
        }
    </style>
</head>
<body class="terms-body">
    <div class="terms-container">
        <div class="terms-content">
            <div class="terms-header">
                <h1><i class="fas fa-file-contract"></i> Terms and Conditions</h1>
                <p>C0TE Tutoring Portal - Version 1.0</p>
            </div>

            <div class="terms-body-content">
                <!-- 1. Introduction -->
                <div class="terms-section">
                    <h2><i class="fas fa-book"></i> 1. Introduction</h2>
                    <p>These Terms and Conditions govern the use of the Tutor Portal Platform by both Students and Tutors. By creating an account, users agree to follow the rules, policies, and guidelines outlined in this document.</p>
                </div>

                <!-- 2. User Accounts -->
                <div class="terms-section">
                    <h2><i class="fas fa-user-circle"></i> 2. User Accounts</h2>
                    
                    <h3>2.1 Students</h3>
                    <ul>
                        <li>Students must register using accurate and up-to-date information.</li>
                        <li>Students are responsible for maintaining the confidentiality of their account login credentials.</li>
                        <li>Students must behave respectfully toward tutors and comply with all policies.</li>
                    </ul>

                    <h3>2.2 Tutors</h3>
                    <ul>
                        <li>Tutors must provide truthful academic or professional information during registration.</li>
                        <li>Tutors are responsible for delivering lessons professionally and ethically.</li>
                        <li>Tutors must comply with all platform policies, including payment rules and earnings deductions.</li>
                    </ul>
                </div>

                <!-- 3. Membership Policy -->
                <div class="terms-section">
                    <h2><i class="fas fa-crown"></i> 3. Membership Policy (Tutors Only)</h2>
                    
                    <h3>3.1 Free 1-Month Membership</h3>
                    <p>Newly registered tutors receive a free 1-month membership, granting them full access to the platform's tutoring features without charges.</p>
                    <p>After the free month, tutors must follow the platform's standard membership rules and earnings deduction system.</p>
                </div>

                <!-- 4. Fees and Earnings -->
                <div class="terms-section">
                    <h2><i class="fas fa-coins"></i> 4. Fees and Earnings (Tutors)</h2>
                    
                    <h3>4.1 Earnings Deduction</h3>
                    <p>Tutors agree that the platform will deduct <strong>15%</strong> from their monthly income as an administrative fee.</p>

                    <h3>4.2 Payment Terms</h3>
                    <ul>
                        <li>Tutors must provide accurate payment details for disbursements.</li>
                        <li>Any disputes regarding payments must be reported within 7 days.</li>
                    </ul>
                </div>

                <!-- 5. Conduct and Behavior -->
                <div class="terms-section">
                    <h2><i class="fas fa-handshake"></i> 5. Conduct and Behavior</h2>
                    
                    <h3>5.1 Professional Use</h3>
                    <p>The platform must be used strictly for academic, tutoring, and educational purposes.</p>
                    <p>Users must not engage in harassment, discrimination, inappropriate content sharing, or any form of misconduct.</p>

                    <h3>5.2 Respectful Communication</h3>
                    <ul>
                        <li>Students and tutors must communicate in a respectful and professional manner.</li>
                        <li>Messages should remain academic and must not contain offensive or harmful content.</li>
                    </ul>
                </div>

                <!-- 6. Session Rules -->
                <div class="terms-section">
                    <h2><i class="fas fa-calendar-check"></i> 6. Session Rules</h2>
                    
                    <h3>6.1 Scheduling</h3>
                    <ul>
                        <li>All tutoring sessions must be scheduled through the platform.</li>
                        <li>Cancellations or rescheduling should be done in advance.</li>
                    </ul>

                    <h3>6.2 Session Responsibilities</h3>
                    <ul>
                        <li>Tutors must conduct sessions properly and provide the lesson materials required.</li>
                        <li>Students must attend sessions on time and follow instructions.</li>
                    </ul>
                </div>

                <!-- 7. Assessments and File Sharing -->
                <div class="terms-section">
                    <h2><i class="fas fa-file-upload"></i> 7. Assessments and File Sharing</h2>
                    <p>To prevent the platform from becoming a full LMS, tutors may only send assessments or quizzes through the chat feature.</p>
                    <p>Tutors must not upload large LMS-style modules or copyrighted materials without permission.</p>
                </div>

                <!-- 8. Reporting Violations -->
                <div class="terms-section">
                    <h2><i class="fas fa-flag"></i> 8. Reporting Violations</h2>
                    
                    <h3>8.1 Reporting Mechanism</h3>
                    <ul>
                        <li>Users may report tutors or students who violate platform rules.</li>
                        <li>Reports must be based on factual, truthful information.</li>
                    </ul>

                    <h3>8.2 Administrative Action</h3>
                    <p>The platform reserves the right to take appropriate action, including warnings, temporary suspension, or account termination.</p>
                </div>

                <!-- 9. Prohibited Activities -->
                <div class="terms-section">
                    <h2><i class="fas fa-ban"></i> 9. Prohibited Activities</h2>
                    <p>Users must not:</p>
                    <ul>
                        <li>Share personal contact information outside the platform.</li>
                        <li>Spread false information or engage in fraud.</li>
                        <li>Attempt hacking, manipulating, or damaging the system.</li>
                        <li>Impersonate another user.</li>
                    </ul>
                </div>

                <!-- 10. Privacy and Data Protection -->
                <div class="terms-section">
                    <h2><i class="fas fa-lock"></i> 10. Privacy and Data Protection</h2>
                    <ul>
                        <li>All personal data will be kept confidential and used only for platform purposes.</li>
                        <li>Users are prohibited from sharing session recordings or private information without consent.</li>
                    </ul>
                </div>

                <!-- 11. Administrative Rights -->
                <div class="terms-section">
                    <h2><i class="fas fa-gavel"></i> 11. Administrative Rights</h2>
                    <ul>
                        <li>The platform administrators may update, change, or modify the terms at any time.</li>
                        <li>The platform may suspend or block users who violate the terms.</li>
                    </ul>
                </div>

                <!-- 12. Acceptance -->
                <div class="terms-section">
                    <h2><i class="fas fa-check-circle"></i> 12. Acceptance</h2>
                    <p>By creating an account and using the platform, all students and tutors acknowledge that they have read, understood, and agreed to these Terms and Conditions.</p>
                </div>

                <div class="highlight-box">
                    <strong><i class="fas fa-info-circle"></i> Last Updated:</strong> December 2025 | <strong>Version:</strong> 1.0
                </div>
            </div>

            <div class="terms-footer">
                <div>
                    <?php if ($isModal): ?>
                        <button class="back-button" onclick="window.history.back()">
                            <i class="fas fa-arrow-left"></i> Back
                        </button>
                        <button class="accept-button" onclick="acceptTerms()">
                            <i class="fas fa-check"></i> I Accept Terms
                        </button>
                    <?php else: ?>
                        <a href="index.php" class="back-button">
                            <i class="fas fa-arrow-left"></i> Back to Home
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isModal): ?>
    <script>
        function acceptTerms() {
            const event = new CustomEvent('termsAccepted', {
                detail: { accepted: true }
            });
            window.parent.document.dispatchEvent(event);
            window.close();
        }
    </script>
    <?php endif; ?>
</body>
</html>
