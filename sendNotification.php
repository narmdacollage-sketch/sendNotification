<?php
// --- CONFIGURATION ---
$serviceAccountFile = 'service_account.json'; // Apni JSON file ka sahi path yahan dein

function getAccessToken($serviceAccountFile) {
    $data = json_decode(file_get_contents($serviceAccountFile), true);
    $privateKey = $data['private_key'];
    $clientEmail = $data['client_email'];

    $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
    $now = time();
    $payload = json_encode([
        'iss' => $clientEmail,
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'exp' => $now + 3600,
        'iat' => $now
    ]);

    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

    openssl_sign($base64UrlHeader . "." . $base64UrlPayload, $signature, $privateKey, OPENSSL_ALGO_SHA256);
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

    $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ]));

    $response = curl_exec($ch);
    $data = json_decode($response, true);
    return $data['access_token'];
}

// Data from Android App
$title = $_POST['title'] ?? 'Campus Connect';
$message = $_POST['message'] ?? 'New Update Available';
$topic = $_POST['topic'] ?? 'all';

$accessToken = getAccessToken($serviceAccountFile);
$projectId = json_decode(file_get_contents($serviceAccountFile), true)['project_id'];

$url = "https://fcm.googleapis.com/v1/projects/$projectId/messages:send";

$notification = [
    'message' => [
        'topic' => $topic,
        'notification' => [
            'title' => $title,
            'body' => $message
        ],
        'android' => [
            'notification' => [
                'click_action' => 'OPEN_ACTIVITY_1',
                'channel_id' => 'campus_connect_notif'
            ]
        ]
    ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $accessToken,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($notification));

$result = curl_exec($ch);
echo $result;
curl_close($ch);
?>