<?php
header('Content-Type: application/json');

$code = $_POST['code'] ?? '';
// $language = $_POST['language'] ?? '';

if (empty($code)) {
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

$apiKey = getenv('OPENAI_API_KEY');

if (!$apiKey) {
    echo json_encode(['error' => 'OpenAI API key not found']);
    exit;
}

$url = 'https://api.openai.com/v1/chat/completions';

$prompt = "Explain this python or javascipt code snippet in 2–4 plain-English sentences.
Also list key parts (functions, conditions, loops).
Respond strictly in JSON:
{\"explanation\":\"...\",\"keyParts\":[\"...\"]}

Code:
$code";

$data = [
    'model' => 'gpt-4o-mini',
    'messages' => [
        ['role' => 'system', 'content' => 'You are a helpful code explainer'],
        ['role' => 'user', 'content' => $prompt]
    ],
    'temperature' => 0.2
];

$options = [
    'http' => [
        'header' => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        'method' => 'POST',
        'content' => json_encode($data)
    ]
];

$context = stream_context_create($options);
$result = file_get_contents($url, false, $context);

if ($result === false) {
    $error = error_get_last();
    echo json_encode(['error' => $error['message']]);
    exit;
}

$response = json_decode($result, true);
$content = $response['choices'][0]['message']['content'] ?? '';

$parsed = json_decode($content, true);
if (!$parsed) {
    echo json_encode(['error' => 'Invalid AI JSON', 'raw' => $content]);
    exit;
}

echo json_encode($parsed);
