<?php
// Seeds email_templates with the copy that used to be hardcoded inline across
// fastquid-admin and fastquid-user's sendMail() call sites. Safe to re-run:
// uses INSERT IGNORE, so it only fills in keys that don't exist yet and never
// clobbers an admin's edits.
// Usage: php database/seed_email_templates.php
require_once __DIR__ . '/../config/db.php';

$templates = [];

$templates[] = [
    'template_key' => 'admin_password_reset_request',
    'category' => 'Admin Account',
    'name' => 'Admin Password Reset Request',
    'description' => 'Sent to an admin when they request a password reset link.',
    'subject' => 'Admin Password Reset Request',
    'variables' => 'name, reset_link, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;border-radius:8px;overflow:hidden;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://backoffice.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:30px;'>
                                    <h2 style='color:#0E0E0E;font-size:20px;margin:0 0 10px;'>Password Reset Request</h2>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px;'>Hello {{name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px;'>We received a request to reset your FastQuid Admin password. If you made this request, click the button below to reset your password.</p>
                                    <a href='{{reset_link}}' style='background:#0E0E0E;color:#fff;text-decoration:none;padding:12px 25px;border-radius:6px;font-size:14px;display:inline-block;'>Reset Password</a>
                                    <p style='margin-top:20px;font-size:13px;color:#666;'>Or copy this link:</p>
                                    <p style='font-size:13px;color:#0E0E0E;word-break:break-all;'>{{reset_link}}</p>
                                    <p style='font-size:12px;color:#aaa;margin-top:25px;'>If you did not request this, please ignore this email.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px;background:#f9f9f9;'>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'admin_password_changed',
    'category' => 'Admin Account',
    'name' => 'Admin Password Changed',
    'description' => 'Confirmation sent to an admin after their password is successfully changed.',
    'subject' => 'Admin Password Changed',
    'variables' => 'name, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://backoffice.fastquid.ng'>
                                        <img class='email-logo' src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:40px 30px 0 30px;'>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px 0;'>Hello {{name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px 0;'>Your FastQuid Admin password has been changed successfully.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px 30px 40px 30px;'>
                                    <a href='https://backoffice.fastquid.ng' style='display:inline-block;background:#0e0e0e;color:#fff;padding:10px 20px;text-decoration:none;border-radius:6px;font-size:14px;'>Login Now</a>
                                    <p style='font-size:12px;color:#aaa;margin-top:15px;'>If you didn't perform this action, please contact support immediately.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table class='email-footer' style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'support_ticket_reply',
    'category' => 'Support',
    'name' => 'Support Ticket Reply',
    'description' => "Sent to a customer when support replies to their ticket.",
    'subject' => 'Reply to your support request #{{ticket_number}}',
    'variables' => 'first_name, ticket_number, ticket_subject, reply_message, year',
    'body_html' => <<<'HTML'
    <table style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:40px 30px 20px 30px;font-size:14px;color:#666;'>
                                    <p>Hi {{first_name}},</p>
                                    <p>Our support team replied to your request (Ticket #{{ticket_number}} &middot; {{ticket_subject}}):</p>
                                    <p style='background:#f5f6fa;padding:12px;border-radius:6px;'>{{reply_message}}</p>
                                    <p>You can view and reply to this ticket from your FastQuid dashboard.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'loan_approved',
    'category' => 'Loans',
    'name' => 'Loan Approved',
    'description' => 'Sent when a loan application is approved. Includes the full repayment schedule.',
    'subject' => 'Your FastQuid Loan Has Been Approved',
    'variables' => 'name, loan_type, amount, duration, total_repayment, repayment_table, year',
    'body_html' => <<<'HTML'
    <table style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table style='margin:0 auto;max-width:600px;background:#fff;border-radius:8px;overflow:hidden;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:30px;'>
                                    <h2 style='color:#0E0E0E;font-size:20px;margin:0 0 10px;text-align:center;'>Loan Approved</h2>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px;'>Hello {{name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 20px;'>Great news — your {{loan_type}} application has been approved. Here's a summary of your loan:</p>
                                    <table style='width:100%;margin-bottom:20px;font-size:14px;color:#333;'>
                                        <tr><td style='padding:4px 0;color:#666;'>Approved Amount</td><td style='padding:4px 0;text-align:right;font-weight:bold;'>&#8358;{{amount}}</td></tr>
                                        <tr><td style='padding:4px 0;color:#666;'>Tenure</td><td style='padding:4px 0;text-align:right;font-weight:bold;'>{{duration}}</td></tr>
                                        <tr><td style='padding:4px 0;color:#666;'>Total Repayment</td><td style='padding:4px 0;text-align:right;font-weight:bold;'>&#8358;{{total_repayment}}</td></tr>
                                    </table>
                                    <p style='font-size:14px;color:#666;margin:0 0 10px;'>Repayment Schedule:</p>
                                    <table style='width:100%;border-collapse:collapse;margin-bottom:25px;'>
                                        <thead>
                                            <tr style='background:#f9f9f9;'>
                                                <th style='padding:10px 12px;text-align:left;font-size:12px;color:#999;text-transform:uppercase;'>Month</th>
                                                <th style='padding:10px 12px;text-align:left;font-size:12px;color:#999;text-transform:uppercase;'>Due Date</th>
                                                <th style='padding:10px 12px;text-align:right;font-size:12px;color:#999;text-transform:uppercase;'>Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>{{repayment_table}}</tbody>
                                    </table>
                                    <div style='text-align:center;'>
                                        <a href='https://app.fastquid.ng/loan' style='background:#0E0E0E;color:#fff;text-decoration:none;padding:12px 25px;border-radius:6px;font-size:14px;display:inline-block;'>View Loan Details</a>
                                    </div>
                                    <p style='font-size:12px;color:#aaa;margin-top:25px;'>Please ensure repayments are made on or before each due date to stay in good standing.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px;background:#f9f9f9;'>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$loanStatusWrapper = function (string $heading, string $message): string {
    return <<<HTML
    <table style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table style='margin:0 auto;max-width:600px;background:#fff;border-radius:8px;overflow:hidden;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:30px;'>
                                    <h2 style='color:#0E0E0E;font-size:20px;margin:0 0 10px;text-align:center;'>{$heading}</h2>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px;'>Hello {{name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 20px;'>{$message}</p>
                                    <table style='width:100%;margin-bottom:10px;font-size:14px;color:#333;'>
                                        <tr><td style='padding:4px 0;color:#666;'>Loan Type</td><td style='padding:4px 0;text-align:right;font-weight:bold;'>{{loan_type}}</td></tr>
                                        <tr><td style='padding:4px 0;color:#666;'>Amount</td><td style='padding:4px 0;text-align:right;font-weight:bold;'>&#8358;{{amount}}</td></tr>
                                        <tr><td style='padding:4px 0;color:#666;'>Status</td><td style='padding:4px 0;text-align:right;font-weight:bold;text-transform:capitalize;'>{{status}}</td></tr>{{bank_details_block}}
                                    </table>
                                    <div style='text-align:center;margin-top:20px;'>
                                        <a href='https://app.fastquid.ng/loan' style='background:#0E0E0E;color:#fff;text-decoration:none;padding:12px 25px;border-radius:6px;font-size:14px;display:inline-block;'>View Loan Details</a>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px;background:#f9f9f9;'>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML;
};

$loanStatuses = [
    'loan_status_reviewing' => [
        'name' => 'Loan Application Under Review',
        'subject' => 'Your FastQuid Loan Application Is Under Review',
        'heading' => 'Application Under Review',
        'message' => "Your loan application is now being reviewed by our team. We'll notify you as soon as a decision has been made.",
    ],
    'loan_status_declined' => [
        'name' => 'Loan Application Declined',
        'subject' => 'Update on Your FastQuid Loan Application',
        'heading' => 'Application Declined',
        'message' => "After careful review, we're unable to approve your loan application at this time. You're welcome to apply again in the future.",
    ],
    'loan_status_disbursed' => [
        'name' => 'Loan Disbursed',
        'subject' => 'Your FastQuid Loan Has Been Disbursed',
        'heading' => 'Loan Disbursed',
        'message' => 'Your loan has been disbursed to your registered bank account. Please check your repayment schedule and ensure installments are paid on or before each due date.',
    ],
    'loan_status_repaid' => [
        'name' => 'Loan Fully Repaid',
        'subject' => 'Your FastQuid Loan Has Been Fully Repaid',
        'heading' => 'Loan Repaid',
        'message' => "Congratulations! Your loan has been fully repaid. Thank you for staying on top of your repayments.",
    ],
    'loan_status_defaulted' => [
        'name' => 'Loan Defaulted',
        'subject' => 'Important: Your FastQuid Loan Is in Default',
        'heading' => 'Loan Defaulted',
        'message' => 'Your loan has been marked as defaulted due to missed repayments. Please contact our support team as soon as possible to resolve this.',
    ],
    'loan_status_pending' => [
        'name' => 'Loan Status Updated (Generic)',
        'subject' => 'Your FastQuid Loan Application Status Has Changed',
        'heading' => 'Application Status Updated',
        'message' => 'Your loan application status has been updated. Log in to your dashboard to view the details.',
    ],
];

foreach ($loanStatuses as $key => $copy) {
    $variables = 'name, loan_type, amount, status, year';
    $description = "Sent to the borrower when their loan status changes to \"{$copy['heading']}\".";
    if ($key === 'loan_status_disbursed') {
        $variables = 'name, loan_type, amount, status, bank_details_block, year';
        $description .= ' Includes disbursement bank details when available (via {{bank_details_block}}).';
    }

    $templates[] = [
        'template_key' => $key,
        'category' => 'Loans',
        'name' => $copy['name'],
        'description' => $description,
        'subject' => $copy['subject'],
        'variables' => $variables,
        'body_html' => $loanStatusWrapper($copy['heading'], $copy['message']),
    ];
}

$templates[] = [
    'template_key' => 'user_signup_otp',
    'category' => 'User Account',
    'name' => 'Signup Verification OTP',
    'description' => 'Sent right after signup with the OTP needed to verify the new account.',
    'subject' => 'FastQuid Verification',
    'variables' => 'first_name, otp, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img class='email-logo' src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding:30px 30px 20px 30px;'>
                                    <h2 class='email-heading' style='font-size:22px;color:#333;margin:0;'>FastQuid Account Verification</h2>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:0 30px 0px 30px;'>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px 0;'>Hello {{first_name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px 0;'>Thank you for signing up with FastQuid.</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px 0;'>To complete your account verification, please use the One-Time Password (OTP) below. This code is valid for the next 10 minutes:</p>
                                    <div style='font-size:32px;font-weight:bold;color:#000;margin:20px 0;'>{{otp}}</div>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px 30px 40px 30px;'>
                                    <p style='font-size:13px;color:#888;margin-bottom:15px;'>If you did not request this, please ignore this email. <br />For your security, do not share this code with anyone.</p>
                                    <p style='font-size:12px;color:#aaa;'>Need help? Reach out to our support team anytime at <b>support@fastquid.ng</b></p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table class='email-footer' style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_resend_otp',
    'category' => 'User Account',
    'name' => 'Resend Verification OTP',
    'description' => 'Sent when an unverified user requests a new OTP code.',
    'subject' => 'FastQuid Verification',
    'variables' => 'first_name, otp, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:30px 30px 20px 30px;'>
                                    <h2 style='font-size:22px;color:#333;margin:0;'>FastQuid Account Verification</h2>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:0 30px 20px 30px;'>
                                    <p style='font-size:14px;color:#666;'>Hi {{first_name}},</p>
                                    <p style='font-size:14px;color:#666;'>Use the verification code below to complete your account setup:</p>
                                    <div style='font-size:32px;font-weight:bold;color:#000;margin:20px 0;'>{{otp}}</div>
                                    <p style='font-size:13px;color:#888;'>This code will expire in 10 minutes.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:0 30px 40px 30px;'>
                                    <p style='font-size:12px;color:#aaa;'>Didn't request this code? Please ignore this email or contact support@fastquid.ng.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table class='email-footer' style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_account_verified',
    'category' => 'User Account',
    'name' => 'Account Verified',
    'description' => 'Confirmation sent once a user successfully verifies their account with the OTP.',
    'subject' => 'FastQuid Account Verified',
    'variables' => 'first_name, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img class='email-logo' src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:30px 30px 20px 30px;'>
                                    <h2 class='email-heading' style='font-size:22px;color:#333;margin:0;'>Account Verified Successfully</h2>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:0 30px 0px 30px;'>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px 0;'>Hello {{first_name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px 0;'>Your FastQuid account has been successfully verified.</p>
                                    <p style='font-size:14px;color:#666;'>You can now log in to complete KYC.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px 30px 40px 30px;'>
                                    <a href='https://app.fastquid.ng/login' style='display:inline-block;background:#0e0e0e;color:#fff;padding:10px 20px;text-decoration:none;border-radius:6px;font-size:14px;'>Complete KYC</a>
                                    <p style='font-size:13px;color:#888;margin-top:15px;'>If you didn't verify this account, please contact our support immediately.</p>
                                    <p style='font-size:12px;color:#aaa;'>Need help? Reach out to our support team anytime. support@fastquid.ng</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table class='email-footer' style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_password_reset_request',
    'category' => 'User Account',
    'name' => 'Password Reset Request',
    'description' => 'Sent to a user who requests a password reset link.',
    'subject' => 'Password Reset Request',
    'variables' => 'first_name, reset_link, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;border-radius:8px;overflow:hidden;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:30px;'>
                                    <h2 style='color:#0E0E0E;font-size:20px;margin:0 0 10px;'>Password Reset Request</h2>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px;'>Hello {{first_name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px;'>We received a request to reset your FastQuid password. If you made this request, click the button below to reset your password.</p>
                                    <a href='{{reset_link}}' style='background:#0E0E0E;color:#fff;text-decoration:none;padding:12px 25px;border-radius:6px;font-size:14px;display:inline-block;'>Reset Password</a>
                                    <p style='margin-top:20px;font-size:13px;color:#666;'>Or copy this link:</p>
                                    <p style='font-size:13px;color:#0E0E0E;word-break:break-all;'>{{reset_link}}</p>
                                    <p style='font-size:12px;color:#aaa;margin-top:25px;'>If you did not request this, please ignore this email.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px;background:#f9f9f9;'>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_password_changed',
    'category' => 'User Account',
    'name' => 'Password Changed (Reset Flow)',
    'description' => 'Confirmation sent after a user completes the "forgot password" reset flow.',
    'subject' => 'Password Changed',
    'variables' => 'first_name, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img class='email-logo' src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:40px 30px 0 30px;'>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px 0;'>Hello {{first_name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px 0;'>Your FastQuid password has been changed successfully.</p>
                                    <p style='font-size:14px;color:#666;'>Login now and start enjoying fast and low interest loans from FastQuid.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px 30px 40px 30px;'>
                                    <a href='https://app.fastquid.ng' style='display:inline-block;background:#0e0e0e;color:#fff;padding:10px 20px;text-decoration:none;border-radius:6px;font-size:14px;'>Login Now</a>
                                    <p style='font-size:12px;color:#aaa;margin-top:15px;'>If you didn't perform this action, please contact support immediately at support@fastquid.ng.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table class='email-footer' style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_password_change_notification',
    'category' => 'User Account',
    'name' => 'Password Changed (Account Settings)',
    'description' => 'Security alert sent when a logged-in user changes their password from account settings.',
    'subject' => 'Password Change Notification',
    'variables' => 'first_name, time, ip, location, device, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:40px 30px 20px 30px;font-size:14px;color:#666;'>
                                    <p>Hi {{first_name}},</p>
                                    <p>This is to notify you that your FastQuid account password was recently changed.</p>
                                    <p>Here are the details of the activity:</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:0 30px 30px 30px;'>
                                    <p>Time: <b>{{time}}</b></p>
                                    <p>IP: <b>{{ip}}</b></p>
                                    <p>Location: <b>{{location}}</b></p>
                                    <p>Device: <b>{{device}}</b></p>
                                    <p>If this was you, no action is needed. If you did not initiate this change, please reset your password immediately.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px 30px;'>
                                    <p style='font-size:12px;color:#aaa;'>If this wasn't you, contact support@fastquid.ng immediately.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table class='email-footer' style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_login_notification',
    'category' => 'User Account',
    'name' => 'Login Notification',
    'description' => 'Security alert sent to a user every time they successfully log in.',
    'subject' => 'Login Notification',
    'variables' => 'first_name, time, ip, location, device, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:40px 30px 20px 30px;font-size:14px;color:#666;'>
                                    <p>Hi {{first_name}},</p>
                                    <p>This is to notify that we noticed you have just logged in to your FastQuid account. Here are the login details:</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:0 30px 30px 30px;'>
                                    <p>Time: <b>{{time}}</b></p>
                                    <p>IP: <b>{{ip}}</b></p>
                                    <p>Location: <b>{{location}}</b></p>
                                    <p>Device: <b>{{device}}</b></p>
                                    <p>If this was you, no action is needed. If you didn't initiate this login, please change your password immediately.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px 30px;'>
                                    <p style='font-size:12px;color:#aaa;'>If you didn't sign in, please reset your password or contact support@fastquid.ng immediately.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table class='email-footer' style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_kyc_completed',
    'category' => 'User Account',
    'name' => 'KYC Completed',
    'description' => 'Sent when a user finishes submitting their KYC details.',
    'subject' => 'KYC Completed',
    'variables' => 'first_name, year',
    'body_html' => <<<'HTML'
    <table class='email-wraper' style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table class='email-body' style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img class='email-logo' src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:40px 30px 0 30px;'>
                                    <p style='font-size:14px;color:#666;margin:0 0 15px 0;'>Hello {{first_name}},</p>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px 0;'>Your KYC information has been successfully updated.</p>
                                    <p style='font-size:14px;color:#666;'>You can now enjoy the full features of FastQuid.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px 30px 40px 30px;'>
                                    <a href='https://app.fastquid.ng/dashboard' style='display:inline-block;background:#0e0e0e;color:#fff;padding:10px 20px;text-decoration:none;border-radius:6px;font-size:14px;'>Go to Dashboard</a>
                                    <p style='font-size:12px;color:#aaa;margin-top:15px;'>If you didn't perform this action, please contact support immediately.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table class='email-footer' style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_support_ticket_confirmation',
    'category' => 'Support',
    'name' => 'Support Ticket Received',
    'description' => 'Confirmation sent to a customer right after they submit a new support ticket.',
    'subject' => "We've received your request (Ticket #{{ticket_number}})",
    'variables' => 'first_name, ticket_number, ticket_subject, time, message, year',
    'body_html' => <<<'HTML'
    <table style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:40px 30px 20px 30px;font-size:14px;color:#666;'>
                                    <p>Hi {{first_name}},</p>
                                    <p>We've received your support request (Ticket #{{ticket_number}}) and our team will get back to you shortly.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:0 30px 30px 30px;font-size:14px;color:#666;'>
                                    <p>Subject: <b>{{ticket_subject}}</b></p>
                                    <p>Submitted: <b>{{time}}</b></p>
                                    <p>Message:</p>
                                    <p style='background:#f5f6fa;padding:12px;border-radius:6px;'>{{message}}</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'internal_ticket_reply_notification',
    'category' => 'Support',
    'name' => 'Internal: New Customer Reply',
    'description' => "Internal notification sent to support@fastquid.ng when a customer replies to their own ticket — not sent to the customer.",
    'subject' => 'New reply on ticket #{{ticket_number}}',
    'variables' => 'ticket_number, ticket_subject, message',
    'body_html' => <<<'HTML'
    <table style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='padding:30px;font-size:14px;color:#666;'>
                                    <p>New reply on ticket #{{ticket_number}} ({{ticket_subject}}):</p>
                                    <p style='background:#f5f6fa;padding:12px;border-radius:6px;'>{{message}}</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$templates[] = [
    'template_key' => 'user_work_email_otp',
    'category' => 'Loans',
    'name' => 'Work Email Verification OTP',
    'description' => 'Sent to a loan applicant\'s work email during the loan application flow.',
    'subject' => 'FastQuid Loan Work Email Verification',
    'variables' => 'otp, year',
    'body_html' => <<<'HTML'
    <table style='width:100%;background:#f5f6fa;font-family:Arial,sans-serif;padding:20px;'>
        <tbody>
            <tr>
                <td>
                    <table style='margin:0 auto;max-width:600px;background:#fff;'>
                        <tbody>
                            <tr>
                                <td style='text-align:center;padding-top:30px;'>
                                    <a href='https://app.fastquid.ng'>
                                        <img src='https://res.cloudinary.com/dzow7ui7e/image/upload/v1760400813/fastquidLogo_1_guuxoe.png' alt='FastQuid' width='200'>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:40px 30px 0 30px;'>
                                    <h2 style='color:#0e0e0e;margin:0 0 15px 0;'>Verify Your Work Email</h2>
                                    <p style='font-size:14px;color:#666;margin:0 0 25px 0;'>Please use this OTP to verify your work email for your loan application. Expires in 10 minutes:</p>
                                    <div style='font-size:32px;font-weight:bold;color:#ef2c5a;margin:20px 0;'>{{otp}}</div>
                                </td>
                            </tr>
                            <tr>
                                <td style='text-align:center;padding:20px 30px 40px 30px;'>
                                    <p style='font-size:12px;color:#aaa;margin-top:15px;'>If you didn't request this, please ignore this email or contact support.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table style='margin:0 auto;max-width:600px;text-align:center;padding:20px;'>
                        <tbody>
                            <tr>
                                <td>
                                    <p style='font-size:12px;color:#aaa;margin:0;'>&copy; {{year}} FastQuid. All rights reserved.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    HTML,
];

$stmt = $pdo->prepare("
    INSERT IGNORE INTO email_templates (template_key, category, name, description, subject, body_html, variables)
    VALUES (:template_key, :category, :name, :description, :subject, :body_html, :variables)
");

$inserted = 0;
foreach ($templates as $t) {
    $stmt->execute($t);
    if ($stmt->rowCount() > 0) {
        $inserted++;
    }
}

echo "Seeded {$inserted} new email template(s) (" . count($templates) . " defined, existing keys left untouched).\n";
