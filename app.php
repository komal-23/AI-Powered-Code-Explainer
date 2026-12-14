<?php
require_once 'constants.php';


header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

header('Content-Type: application/json');

$code = $_POST['code'] ?? '';

if (empty($code)) {
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

$apiKey = getenv('OPENAI_API_KEY');

if (!$apiKey) {
    echo json_encode(['error' => 'OpenAI API key not found']);
    exit;
}

$prompt = "
You are a strict code validator and explainer.

Task:
1. Check whether the given code is valid python or javascript code.
2. If the code is NOT python or javascript, respond ONLY in JSON:
   {\"error\":\"This code is not valid python or javascript. Please submit only python or javascript code.\"}

3. If the code IS valid:
   - Explain it in 2–4 simple English sentences
   - List key parts (functions, loops, conditions)

Respond STRICTLY in JSON:
{
  \"explanation\": \"...\",
  \"keyParts\": [\"...\"]
}

Code:
$code
";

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
