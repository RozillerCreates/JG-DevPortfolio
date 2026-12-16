<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

$respond = static function (bool $ok, string $message, int $status = 200) use ($isAjax): never {
    if ($isAjax) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    set_flash($ok ? 'success' : 'error', $message);
    redirect('index.php#contact');
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respond(false, 'Method not allowed.', 405);
}

if (!verify_csrf()) {
    $respond(false, 'Your session expired. Please refresh the page and try again.', 403);
}

// Honeypot anti-spam trap
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    $respond(true, 'Thank you! Your message has been received.');
}

$firstName = trim((string) ($_POST['first_name'] ?? ''));
$middleName = trim((string) ($_POST['middle_name'] ?? ''));
$lastName = trim((string) ($_POST['last_name'] ?? ''));
$email = trim((string) ($_POST['sender_email'] ?? ''));
$phone = trim((string) ($_POST['sender_phone'] ?? ''));
$company = trim((string) ($_POST['sender_company'] ?? ''));
$social = trim((string) ($_POST['sender_social'] ?? ''));
$preferred = trim((string) ($_POST['preferred_contact'] ?? 'Email'));
$subject = trim((string) ($_POST['subject'] ?? ''));
$body = trim((string) ($_POST['body'] ?? ''));

$allowedPreferred = ['Email', 'Phone / SMS', 'Facebook / Messenger', 'Any'];
if (!in_array($preferred, $allowedPreferred, true)) {
    $preferred = 'Email';
}

if ($firstName === '' || mb_strlen($firstName) > 60) {
    $respond(false, 'Please provide your first name (up to 60 characters).', 422);
}
if ($middleName !== '' && mb_strlen($middleName) > 60) {
    $respond(false, 'Middle name must be 60 characters or fewer.', 422);
}
if ($lastName === '' || mb_strlen($lastName) > 60) {
    $respond(false, 'Please provide your last name (up to 60 characters).', 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $respond(false, 'Please provide a valid email address.', 422);
}
if ($phone === '' || mb_strlen($phone) < 7 || mb_strlen($phone) > 40) {
    $respond(false, 'Please provide a valid phone or mobile number.', 422);
}
if (mb_strlen($company) > 120) {
    $respond(false, 'Company / organization must be 120 characters or fewer.', 422);
}
if (mb_strlen($social) > 255) {
    $respond(false, 'Social / website link must be 255 characters or fewer.', 422);
}
if ($subject === '' || mb_strlen($subject) > 180) {
    $respond(false, 'Please provide a subject (up to 180 characters).', 422);
}
if ($body === '' || mb_strlen($body) < 5 || mb_strlen($body) > 4000) {
    $respond(false, 'Please write a message between 5 and 4000 characters.', 422);
}

$fullName = trim(preg_replace('/\s+/', ' ', $firstName . ' ' . $middleName . ' ' . $lastName) ?? '');
$ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

$stmt = db()->prepare(
    'INSERT INTO messages
     (first_name, middle_name, last_name, sender_name, sender_email, sender_phone, sender_company, sender_social, preferred_contact, subject, body, ip_address)
     VALUES (:fn, :mn, :ln, :name, :email, :phone, :company, :social, :pref, :subject, :body, :ip)'
);
$stmt->execute([
    ':fn'      => $firstName,
    ':mn'      => $middleName !== '' ? $middleName : null,
    ':ln'      => $lastName,
    ':name'    => $fullName,
    ':email'   => $email,
    ':phone'   => $phone,
    ':company' => $company !== '' ? $company : null,
    ':social'  => $social !== '' ? $social : null,
    ':pref'    => $preferred,
    ':subject' => $subject,
    ':body'    => $body,
    ':ip'      => $ip,
]);

$respond(true, 'Message sent! Thanks for reaching out — I will get back to you soon.');
