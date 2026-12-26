
<?php

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function sendResult($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function readInput() {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function supabaseRequest($method, $path, $body = null) {
    if (
        !defined('SUPABASE_SECRET_KEY') ||
        SUPABASE_SECRET_KEY === ''
    ) {
        sendResult(['error' => 'Server configuration is incomplete.'], 500);
    }

    $url = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . $path;
    $curl = curl_init($url);

    $headers = [
        'apikey: ' . SUPABASE_SECRET_KEY,
        'Authorization: Bearer ' . SUPABASE_SECRET_KEY,
        'Content-Type: application/json',
        'Accept: application/json'
    ];

    if ($method === 'POST' || $method === 'PATCH') {
        $headers[] = 'Prefer: return=representation';
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20
    ]);

    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);

    if ($response === false) {
        sendResult(['error' => 'Could not reach Supabase: ' . $error], 502);
    }

    $decoded = json_decode($response, true);

    if ($status < 200 || $status >= 300) {
        sendResult([
            'error' => $decoded['message'] ?? $decoded['details'] ?? 'Supabase request failed.',
            'status' => $status
        ], 502);
    }

    return $decoded;
}

function cleanForm($form) {
    if (!is_array($form)) {
        sendResult(['error' => 'Invalid form data.'], 400);
    }

    $title = trim($form['title'] ?? 'Untitled Form');
    $description = trim($form['description'] ?? '');
    $questions = $form['questions'] ?? [];

    if ($title === '') {
        $title = 'Untitled Form';
    }

    if (!is_array($questions) || count($questions) < 1) {
        sendResult(['error' => 'Add at least one question.'], 400);
    }

    $cleanQuestions = [];

    $allowed = [
        'multiple_choice',
        'checkboxes',
        'dropdown',
        'short_answer',
        'paragraph',
        'section'
    ];

    foreach ($questions as $i => $q) {
        if (!is_array($q)) {
            continue;
        }

        $type = $q['type'] ?? 'multiple_choice';

        if (!in_array($type, $allowed, true)) {
            sendResult(['error' => 'Invalid question type.'], 400);
        }

        $prompt = trim($q['prompt'] ?? '');

        if ($prompt === '') {
            sendResult(['error' => 'Every question needs a title.'], 400);
        }

        $options = is_array($q['options'] ?? null)
            ? array_values(array_filter(
                array_map('trim', $q['options']),
                fn($x) => $x !== ''
            ))
            : [];

        if (
            in_array($type, ['multiple_choice', 'checkboxes', 'dropdown'], true) &&
            count($options) < 2
        ) {
            sendResult([
                'error' => 'Choice questions need at least two non-empty options.'
            ], 400);
        }

        $correct = is_array($q['correct_answers'] ?? null)
            ? array_values(array_filter(
                array_map('trim', $q['correct_answers']),
                fn($x) => $x !== ''
            ))
            : [];

        foreach ($correct as $answer) {
            if (
                !in_array($answer, $options, true) &&
                in_array($type, ['multiple_choice', 'checkboxes', 'dropdown'], true)
            ) {
                sendResult([
                    'error' => 'A correct answer must match one of the listed options.'
                ], 400);
            }
        }

        $cleanQuestions[] = [
            'id' => $q['id'] ?? bin2hex(random_bytes(8)),
            'prompt' => $prompt,
            'description' => trim($q['description'] ?? ''),
            'type' => $type,
            'required' => $type === 'section' ? false : !empty($q['required']),
            'options' => $options,
            'points' => $type === 'section'
                ? 0
                : max(0, min(100, (int)($q['points'] ?? 0))),
            'correct_answers' => $type === 'section' ? [] : $correct
        ];
    }

    return [
        'title' => $title,
        'description' => $description,
        'quiz_mode' => !empty($form['quiz_mode']),
        'questions' => $cleanQuestions
    ];
}

function requireEditForm() {
    $token = trim($_SERVER['HTTP_X_FORMLY_EDIT_TOKEN'] ?? '');

    if (!preg_match('/^[a-f0-9]{48}$/i', $token)) {
        sendResult([
            'error' => 'Edit access expired. Reopen your private edit link.'
        ], 401);
    }

    $tokenHash = hash('sha256', $token);

    $rows = supabaseRequest(
        'GET',
        'formly_forms?select=id,slug&edit_token_hash=eq.'
        . rawurlencode($tokenHash)
        . '&limit=1'
    );

    $form = $rows[0] ?? null;

    if (!$form) {
        sendResult(['error' => 'Invalid edit link.'], 401);
    }

    return $form;
}

function getFormById($id) {
    $rows = supabaseRequest(
        'GET',
        'formly_forms?select=*&id=eq.'
        . rawurlencode($id)
        . '&limit=1'
    );

    return $rows[0] ?? null;
}

$input = readInput();
$action = $_GET['action'] ?? $input['action'] ?? '';

if ($action === 'create') {
    $form = cleanForm($input['form'] ?? []);
    $password = $input['password'] ?? '';

    if (strlen($password) < 8) {
        sendResult([
            'error' => 'Edit password must contain at least 8 characters.'
        ], 400);
    }

    $editToken = bin2hex(random_bytes(24));
    $slug = bin2hex(random_bytes(12));

    $rows = supabaseRequest('POST', 'formly_forms', [[
        'slug' => $slug,
        'edit_token_hash' => hash('sha256', $editToken),
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'title' => $form['title'],
        'form_data' => $form,
        'is_published' => true,
        'accept_responses' => true
    ]]);

    $saved = $rows[0] ?? null;

    if (!$saved) {
        sendResult(['error' => 'Form could not be saved.'], 500);
    }

    sendResult([
        'success' => true,
        'edit_link' => APP_URL . '/create/?edit=' . rawurlencode($editToken),
        'view_link' => APP_URL . '/view/?form=' . rawurlencode($slug),
        'slug' => $slug,
        'edit_token' => $editToken
    ]);
}

if ($action === 'unlock') {
    $token = trim($input['edit_token'] ?? '');
    $password = $input['password'] ?? '';

    if ($token === '') {
        sendResult(['error' => 'Invalid edit link.'], 400);
    }

    $rows = supabaseRequest(
        'GET',
        'formly_forms?select=id,password_hash,form_data,slug,is_published,accept_responses&edit_token_hash=eq.'
        . rawurlencode(hash('sha256', $token))
        . '&limit=1'
    );

    $form = $rows[0] ?? null;

    if (!$form || !password_verify($password, $form['password_hash'])) {
        sendResult([
            'error' => 'Incorrect password or invalid edit link.'
        ], 403);
    }

    sendResult([
        'success' => true,
        'form' => $form['form_data'],
        'slug' => $form['slug'],
        'is_published' => $form['is_published'],
        'accept_responses' => $form['accept_responses']
    ]);
}

if ($action === 'save') {
    $owner = requireEditForm();
    $form = cleanForm($input['form'] ?? []);

    supabaseRequest(
        'PATCH',
        'formly_forms?id=eq.' . rawurlencode($owner['id']),
        [
            'title' => $form['title'],
            'form_data' => $form
        ]
    );

    sendResult(['success' => true]);
}

if ($action === 'public_form') {
    $slug = trim($_GET['form'] ?? $input['slug'] ?? '');

    $rows = supabaseRequest(
        'GET',
        'formly_forms?select=id,slug,title,form_data,is_published,accept_responses&slug=eq.'
        . rawurlencode($slug)
        . '&is_published=eq.true&accept_responses=eq.true&limit=1'
    );

    $row = $rows[0] ?? null;

    if (!$row) {
        sendResult([
            'error' => 'This form is unavailable or no longer accepting responses.'
        ], 404);
    }

    $publicForm = $row['form_data'];

    foreach ($publicForm['questions'] as &$q) {
        unset($q['correct_answers']);
    }

    unset($q);

    sendResult([
        'success' => true,
        'form' => $publicForm,
        'slug' => $row['slug']
    ]);
}

if ($action === 'submit') {
    $slug = trim($input['slug'] ?? '');
    $answers = $input['answers'] ?? [];

    if (!is_array($answers)) {
        sendResult(['error' => 'Invalid answers.'], 400);
    }

    $rows = supabaseRequest(
        'GET',
        'formly_forms?select=id,form_data&slug=eq.'
        . rawurlencode($slug)
        . '&is_published=eq.true&accept_responses=eq.true&limit=1'
    );

    $row = $rows[0] ?? null;

    if (!$row) {
        sendResult([
            'error' => 'This form is unavailable or no longer accepting responses.'
        ], 404);
    }

    $form = $row['form_data'];
    $answerMap = [];

    foreach ($answers as $answer) {
        if (!isset($answer['question_id'])) {
            continue;
        }

        if (isset($answerMap[$answer['question_id']])) {
            sendResult(['error' => 'Duplicate answers were submitted.'], 400);
        }

        $answerMap[$answer['question_id']] = $answer['answer'] ?? null;
    }

    $questionIds = [];

    foreach ($form['questions'] as $q) {
        if (($q['type'] ?? '') !== 'section') {
            $questionIds[] = $q['id'];
        }
    }

    foreach (array_keys($answerMap) as $id) {
        if (!in_array($id, $questionIds, true)) {
            sendResult(['error' => 'Unknown question in response.'], 400);
        }
    }

    $score = 0;
    $maxScore = 0;
    $feedback = [];

    foreach ($form['questions'] as $q) {
        if (($q['type'] ?? '') === 'section') {
            continue;
        }

        $answer = $answerMap[$q['id']] ?? null;
        $empty = $answer === null || $answer === '' || $answer === [];

        if (!empty($q['required']) && $empty) {
            sendResult([
                'error' => 'Please answer every required question.'
            ], 400);
        }

        $isCorrect = null;
        $earned = 0;

        if (
            !empty($form['quiz_mode']) &&
            (int)$q['points'] > 0 &&
            count($q['correct_answers']) > 0
        ) {
            $maxScore += (int)$q['points'];
            $expected = $q['correct_answers'];

            if ($q['type'] === 'checkboxes') {
                $actual = is_array($answer)
                    ? array_map(fn($x) => strtolower(trim((string)$x)), $answer)
                    : [];

                $wanted = array_map(
                    fn($x) => strtolower(trim((string)$x)),
                    $expected
                );

                sort($actual);
                sort($wanted);

                $isCorrect = $actual === $wanted;
            } else {
                $isCorrect = in_array(
                    strtolower(trim((string)$answer)),
                    array_map(
                        fn($x) => strtolower(trim((string)$x)),
                        $expected
                    ),
                    true
                );
            }

            if ($isCorrect) {
                $score += (int)$q['points'];
                $earned = (int)$q['points'];
            }

            $feedback[] = [
                'question_id' => $q['id'],
                'is_correct' => $isCorrect,
                'correct_answers' => $expected,
                'points_awarded' => $earned
            ];
        }
    }

    supabaseRequest('POST', 'formly_responses', [[
        'form_id' => $row['id'],
        'answers' => $answers,
        'score' => !empty($form['quiz_mode']) ? $score : null,
        'max_score' => !empty($form['quiz_mode']) ? $maxScore : null,
        'feedback' => $feedback
    ]]);

    sendResult([
        'success' => true,
        'quiz_mode' => !empty($form['quiz_mode']),
        'score' => !empty($form['quiz_mode']) ? $score : null,
        'max_score' => !empty($form['quiz_mode']) ? $maxScore : null,
        'feedback' => $feedback
    ]);
}

if ($action === 'responses') {
    $owner = requireEditForm();

    $rows = supabaseRequest(
        'GET',
        'formly_responses?select=id,answers,score,max_score,feedback,submitted_at&form_id=eq.'
        . rawurlencode($owner['id'])
        . '&order=submitted_at.asc,id.asc'
    );

    sendResult([
        'success' => true,
        'responses' => $rows
    ]);
}

if ($action === 'close_responses') {
    $owner = requireEditForm();

    supabaseRequest(
        'PATCH',
        'formly_forms?id=eq.' . rawurlencode($owner['id']),
        ['accept_responses' => false]
    );

    sendResult(['success' => true]);
}

sendResult(['error' => 'Unknown action.'], 400);
