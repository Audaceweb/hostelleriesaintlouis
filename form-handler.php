<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Anti-spam
if (!empty($_POST['website'])) {
    echo json_encode(['ok' => true, 'message' => 'OK']);
    exit;
}

$lang = (($_POST['lang'] ?? 'fr') === 'en') ? 'en' : 'fr';
$formType = $_POST['form_type'] ?? 'contact';
$to = 'contact@hostelleriesaintlouis.com';
$from = 'noreply@hostelleriesaintlouis.com';

$clean = fn($k) => trim(strip_tags((string)($_POST[$k] ?? '')));

$email = filter_var($clean('email'), FILTER_VALIDATE_EMAIL);
if (!$email) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $lang === 'en' ? 'Please enter a valid email address.' : 'Veuillez saisir un e-mail valide.'
    ]);
    exit;
}

$headers = "From: Hostellerie Saint-Louis <{$from}>\r\n"
         . "Reply-To: {$email}\r\n"
         . "Content-Type: text/plain; charset=UTF-8\r\n";

// 1. NEWSLETTER
if ($formType === 'newsletter') {
    $subject = '[Hostellerie Saint-Louis] Nouvelle inscription Newsletter';
    $body = "Nouvelle inscription newsletter\nEmail : {$email}\nLangue : {$lang}\nDate : " . date('d/m/Y H:i');

    if (@mail($to, $subject, $body, $headers)) {
        echo json_encode([
            'ok' => true,
            'message' => $lang === 'en' ? 'Thank you! You are subscribed.' : 'Merci ! Votre inscription est enregistrée.'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => $lang === 'en' ? 'Sending error, please try again.' : "Erreur d'envoi, réessayez plus tard."
        ]);
    }
    exit;
}

// 2. AUTRES FORMULAIRES (Mariages, Séminaires, Spa, Contact...)
$company = $clean('company');
$name = $clean('name');
$phone = $clean('phone');
$eventType = $clean('event_type');
$guests = $clean('guests');
$message = $clean('message');
$pageSource = $clean('page_source');

if ($name === '' || $message === '') {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $lang === 'en' ? 'Please enter your name and message.' : 'Veuillez renseigner votre nom et votre message.'
    ]);
    exit;
}

$subject = "[Hostellerie Saint-Louis] Demande ({$formType}) - {$name}";
$body = "Nouvelle demande depuis le site ({$pageSource})\n\n"
      . "Type : {$formType}\n"
      . "Langue : {$lang}\n"
      . ($company !== '' ? "Entreprise : {$company}\n" : '')
      . "Nom : {$name}\n"
      . "Email : {$email}\n"
      . "Téléphone : {$phone}\n"
      . "Catégorie : {$eventType}\n"
      . "Invités : {$guests}\n\n"
      . "Message :\n{$message}\n";

if (@mail($to, $subject, $body, $headers)) {
    echo json_encode([
        'ok' => true,
        'message' => $lang === 'en' ? 'Thank you! Your request has been sent.' : 'Merci ! Votre demande a bien été transmise.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => $lang === 'en' ? 'Sending error, please call us.' : "Erreur d'envoi, merci de nous appeler."
    ]);
}
