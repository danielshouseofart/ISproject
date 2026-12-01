<?php
// Load session access checks, database access and the shared crop/rule catalogue.
require __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'conn.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'audit.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'agricultural_data.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'agricultural_seed.php';

header('Content-Type: application/json; charset=utf-8');

// Send one JSON response and stop, so every API branch has a consistent exit.
function respond($data, $status = 200) {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

// Decode JSON sent by the browser; invalid JSON becomes an empty input object.
function request_data() {
  $data = json_decode(file_get_contents('php://input'), true);
  return is_array($data) ? $data : [];
}

// Create the request/report tables used by this prototype and keep older schemas compatible.
function ensure_tables($conn) {
  // Create the append-only activity table when an existing installation lacks it.
  ensure_audit_table($conn);
  $conn->exec("CREATE TABLE IF NOT EXISTS agro_advisory_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    farmer_name VARCHAR(255) NOT NULL,
    farmer_email VARCHAR(255) NOT NULL,
    crop VARCHAR(80) NOT NULL,
    county VARCHAR(100) NOT NULL,
    country VARCHAR(80) NOT NULL DEFAULT 'Kenya',
    zone VARCHAR(80) NOT NULL,
    soil VARCHAR(80) NOT NULL,
    stage VARCHAR(80) NOT NULL,
    weather VARCHAR(80) NOT NULL,
    advice TEXT NOT NULL,
    sources TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $conn->exec("CREATE TABLE IF NOT EXISTS farmer_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    farmer_name VARCHAR(255) NOT NULL,
    farmer_email VARCHAR(255) NOT NULL,
    report_type VARCHAR(20) NOT NULL,
    crop VARCHAR(80) NOT NULL DEFAULT '',
    stage VARCHAR(80) NOT NULL DEFAULT '',
    rating TINYINT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $requestColumns = $conn->query("SHOW COLUMNS FROM agro_advisory_requests")->fetchAll(PDO::FETCH_COLUMN);
  if (!in_array('country', $requestColumns, true)) {
    $conn->exec("ALTER TABLE agro_advisory_requests ADD country VARCHAR(80) NOT NULL DEFAULT 'Kenya' AFTER county");
  }
  $userColumns = $conn->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
  if (!in_array('profile_photo', $userColumns, true)) {
    $conn->exec("ALTER TABLE users ADD profile_photo MEDIUMBLOB NULL");
  }
  if (!in_array('profile_photo_mime', $userColumns, true)) {
    $conn->exec("ALTER TABLE users ADD profile_photo_mime VARCHAR(32) NULL");
  }
  seed_agricultural_data($conn);
}

// Reject administrator-only API actions unless the signed-in session has that role.
function require_admin() {
  if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    respond(['error' => 'Administrator access is required.'], 403);
  }
}

// Reject farmer-only API actions unless the signed-in session has that role.
function require_farmer() {
  if (($_SESSION['user']['role'] ?? '') !== 'farmer') {
    respond(['error' => 'Farmer access is required.'], 403);
  }
}

// Check that a supplied value is both text and an exact member of the allowed list.
function allowed_value($value, $allowed) {
  return is_string($value) && in_array($value, $allowed, true);
}

// Split stored rule text into its stage, crop and optional county guidance sections.
function split_rule_message($message) {
  $parts = explode("\nCrop-specific practice: ", $message, 2);
  if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '') {
    return null;
  }
  $cropAndCounty = explode("\nCounty context: ", $parts[1], 2);
  if (trim($cropAndCounty[0]) === '') {
    return null;
  }
  if (isset($cropAndCounty[1]) && trim($cropAndCounty[1]) === '') {
    return null;
  }
  return [
    'stage' => trim($parts[0]),
    'crop' => trim($cropAndCounty[0]),
    'county' => isset($cropAndCounty[1]) ? trim($cropAndCounty[1]) : null,
  ];
}

// Find an approved rule and combine it with weather and county context for the response.
function make_advice($conn, $context, $countyProfile) {
  $stmt = $conn->prepare("SELECT message_en FROM rules WHERE crop = ? AND stage = ? AND STATUS = 'Approved' AND message_en IS NOT NULL AND message_en <> '' AND (county = ? OR county = '*') AND (zone = '*' OR zone = ?) AND (soil = '*' OR soil = ?) ORDER BY (county = ?) DESC LIMIT 1");
  $stmt->execute([$context['crop'], $context['stage'], $context['county'], $countyProfile['region'], 'County profile', $context['county']]);
  $rule = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$rule || trim((string)$rule['message_en']) === '') {
    respond(['error' => 'No approved crop and stage rule is available. Please contact your county extension officer.'], 503);
  }
  $ruleParts = split_rule_message($rule['message_en']);
  if (!$ruleParts) {
    respond(['error' => 'The selected advisory rule needs review. Please contact your county extension officer.'], 503);
  }

  $weatherAdvice = [
    'Normal rains' => 'Check the Kenya Meteorological Department forecast and the moisture in your own field before timing the next operation.',
    'Dry spell' => 'Check soil moisture around the active roots. Conserve moisture with crop-appropriate mulch, avoid unnecessary disturbance and do not plant unless establishment moisture is dependable.',
    'Heavy rains' => 'Keep drainage outlets clear, avoid working saturated soil and inspect for standing water, erosion and signs of disease after rain.',
    'Uncertain' => 'Conditions are not confirmed. Check the current local forecast and inspect field moisture before making a time-sensitive decision.',
  ];

  $openers = [
    "For {$context['crop']} in {$context['county']}, start with these field actions:",
    "Let’s focus on {$context['crop']} at {$context['stage']} in {$context['county']}:",
    "Your {$context['crop']} checklist for {$context['county']} County:",
  ];
  $headings = [
    ['stage' => 'At this stage', 'crop' => 'Crop-specific tip', 'weather' => 'Check the weather'],
    ['stage' => 'First, in the field', 'crop' => 'For this crop', 'weather' => 'Adjust for conditions'],
    ['stage' => 'What to do now', 'crop' => 'Keep in mind', 'weather' => 'Season check'],
  ];
  $variant = random_int(0, count($openers) - 1);
  $text = $openers[$variant] . "\n\n";
  $text .= $headings[$variant]['stage'] . "\n- " . $ruleParts['stage'] . "\n\n";
  $text .= $headings[$variant]['crop'] . "\n- " . $ruleParts['crop'] . "\n\n";
  $text .= $headings[$variant]['weather'] . "\n- " . $weatherAdvice[$context['weather']] . "\n\n";
  $countyContext = $ruleParts['county'] !== null ? $ruleParts['county'] : $countyProfile['context'];
  $text .= "Local conditions\n- " . $countyContext . "\n\n";
  $text .= "Before applying fertiliser or crop-protection products, check current county guidance and follow the product label. Do not guess rates or spray based on symptoms alone.";

  return ['text' => $text, 'sources' => agro_source_list()];
}

// Authenticate the API request, load the signed-in identity and dispatch by action.
try {
  if (empty($_SESSION['user'])) {
    respond(['error' => 'Please sign in to continue.'], 401);
  }
  $user = $_SESSION['user'];
  if (empty($user['name']) && !empty($user['id'])) {
    $identity = $conn->prepare("SELECT NAME AS name, email, consent FROM users WHERE id = ?");
    $identity->execute([(int)$user['id']]);
    $account = $identity->fetch(PDO::FETCH_ASSOC);
    if (!$account) respond(['error' => 'Please sign in to continue.'], 401);
    $user = array_merge($user, $account);
    $_SESSION['user'] = $user;
  }
  ensure_tables($conn);
  $method = $_SERVER['REQUEST_METHOD'];
  $action = $_GET['action'] ?? '';

// Validate and save the farmer's profile, then refresh the session copy.
if ($method === 'POST' && $action === 'update-profile') {
  require_farmer();
  $data = request_data();
  $fields = ['name', 'phone', 'county', 'farmSize', 'soilType', 'zone'];
  $profile = [];
  foreach ($fields as $field) {
    if (!is_string($data[$field] ?? '')) {
      respond(['error' => 'Enter valid text for every profile field.'], 422);
    }
    $profile[$field] = trim($data[$field] ?? '');
  }
  $limits = ['name' => 100, 'phone' => 20, 'farmSize' => 50, 'soilType' => 20, 'zone' => 10];
  if ($profile['name'] === '') {
    respond(['error' => 'Your name is required.'], 422);
  }
  foreach ($limits as $field => $limit) {
    if (strlen($profile[$field]) > $limit) {
      respond(['error' => 'One or more profile fields are too long.'], 422);
    }
  }
  $countyProfiles = agro_county_profiles();
  if ($profile['county'] !== '' && !array_key_exists($profile['county'], $countyProfiles)) {
    respond(['error' => 'Choose a valid county.'], 422);
  }
  $stmt = $conn->prepare('UPDATE users SET NAME = ?, phone = ?, county = ?, farm_size = ?, soil_type = ?, zone = ? WHERE id = ?');
  $conn->beginTransaction();
  $stmt->execute([
    $profile['name'],
    $profile['phone'] !== '' ? $profile['phone'] : null,
    $profile['county'] !== '' ? $profile['county'] : null,
    $profile['farmSize'] !== '' ? $profile['farmSize'] : null,
    $profile['soilType'] !== '' ? $profile['soilType'] : null,
    $profile['zone'] !== '' ? $profile['zone'] : null,
    (int)$user['id'],
  ]);
  write_audit_event($conn, (int)$user['id'], 'FARMER_PROFILE_UPDATED', 'farm_and_contact_details');
  $conn->commit();
  $user['name'] = $profile['name'];
  $user['phone'] = $profile['phone'];
  $user['county'] = $profile['county'];
  $user['farmSize'] = $profile['farmSize'];
  $user['soilType'] = $profile['soilType'];
  $user['zone'] = $profile['zone'];
  $_SESSION['user'] = $user;
  respond(['user' => $user]);
}

// Save the administrator's editable name and phone number.
if ($method === 'POST' && $action === 'update-admin-profile') {
  require_admin();
  $data = request_data();
  $name = trim(is_string($data['name'] ?? null) ? $data['name'] : '');
  $phone = trim(is_string($data['phone'] ?? null) ? $data['phone'] : '');
  if ($name === '') {
    respond(['error' => 'Your name is required.'], 422);
  }
  if (strlen($name) > 100 || strlen($phone) > 20) {
    respond(['error' => 'One or more profile fields are too long.'], 422);
  }
  $stmt = $conn->prepare('UPDATE users SET NAME = ?, phone = ? WHERE id = ?');
  $conn->beginTransaction();
  $stmt->execute([$name, $phone !== '' ? $phone : null, (int)$user['id']]);
  write_audit_event($conn, (int)$user['id'], 'ADMIN_PROFILE_UPDATED', 'contact_details');
  $conn->commit();
  $user['name'] = $name;
  $user['phone'] = $phone;
  $_SESSION['user'] = $user;
  respond(['user' => $user]);
}

// Return the signed-in user's saved profile photo with a safe image content type.
if ($method === 'GET' && $action === 'profile-photo') {
  $stmt = $conn->prepare('SELECT profile_photo, profile_photo_mime FROM users WHERE id = ?');
  $stmt->execute([(int)$user['id']]);
  $photo = $stmt->fetch(PDO::FETCH_ASSOC);
  $image = $photo['profile_photo'] ?? null;
  if (is_resource($image)) {
    $image = stream_get_contents($image);
  }
  $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
  if (!is_string($image) || $image === '' || !in_array($photo['profile_photo_mime'] ?? '', $allowedTypes, true)) {
    http_response_code(404);
    exit;
  }
  header('Content-Type: ' . $photo['profile_photo_mime']);
  header('Content-Length: ' . strlen($image));
  header('Cache-Control: private, no-store');
  header('X-Content-Type-Options: nosniff');
  echo $image;
  exit;
}

// Validate an uploaded image and store it against the current user's account.
if ($method === 'POST' && $action === 'update-profile-photo') {
  if (!in_array($_SESSION['user']['role'] ?? '', ['farmer', 'admin'], true)) {
    respond(['error' => 'Profile access is required.'], 403);
  }
  $file = $_FILES['photo'] ?? null;
  if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    respond(['error' => 'Choose a photo to upload.'], 422);
  }
  if (($file['size'] ?? 0) < 1 || $file['size'] > 2 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'] ?? '')) {
    respond(['error' => 'Choose an image smaller than 2 MB.'], 422);
  }
  $imageInfo = getimagesize($file['tmp_name']);
  $mime = $imageInfo['mime'] ?? '';
  $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
  if (
    !$imageInfo ||
    !in_array($mime, $allowedTypes, true) ||
    $imageInfo[0] > 4000 ||
    $imageInfo[1] > 4000
  ) {
    respond(['error' => 'Use a JPEG, PNG or WebP image no larger than 4,000 × 4,000 pixels.'], 422);
  }
  $image = file_get_contents($file['tmp_name']);
  if ($image === false) {
    respond(['error' => 'The photo could not be read. Please try again.'], 500);
  }
  $stmt = $conn->prepare('UPDATE users SET profile_photo = ?, profile_photo_mime = ? WHERE id = ?');
  $stmt->bindValue(1, $image, PDO::PARAM_LOB);
  $stmt->bindValue(2, $mime, PDO::PARAM_STR);
  $stmt->bindValue(3, (int)$user['id'], PDO::PARAM_INT);
  $conn->beginTransaction();
  $stmt->execute();
  write_audit_event($conn, (int)$user['id'], 'PROFILE_PHOTO_UPDATED', 'image_uploaded');
  $conn->commit();
  respond(['success' => true]);
}

// Return account records for the administrator's account-management table.
if ($method === 'GET' && $action === 'admin-users') {
  require_admin();
  $stmt = $conn->query("SELECT id, name, email, role, county FROM users ORDER BY name");
  respond(['users' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

// Delete another account while protecting the current and final administrator accounts.
if ($method === 'POST' && $action === 'delete-user') {
  require_admin();
  $data = request_data();
  $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
  if (!$id || $id === (int)$user['id']) {
    respond(['error' => 'Choose another valid account to delete.'], 422);
  }
  $check = $conn->prepare("SELECT role FROM users WHERE id = ?");
  $check->execute([$id]);
  $target = $check->fetch(PDO::FETCH_ASSOC);
  if (!$target) respond(['error' => 'User account was not found.'], 404);
  if ($target['role'] === 'admin') {
    $count = $conn->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','officer','curator')")->fetchColumn();
    if ((int)$count <= 1) respond(['error' => 'The last administrator account cannot be deleted.'], 409);
  }
  $conn->beginTransaction();
  $delete = $conn->prepare("DELETE FROM users WHERE id = ?");
  $delete->execute([$id]);
  write_audit_event(
    $conn,
    (int)$user['id'],
    'ACCOUNT_DELETED',
    'target_user_id=' . $id . ';target_role=' . $target['role']
  );
  $conn->commit();
  respond(['success' => true]);
}

// Show the most recent audit activity to administrators; there is deliberately no edit/delete action.
if ($method === 'GET' && $action === 'admin-audit-log') {
  require_admin();
  $stmt = $conn->query("SELECT audit_log.id, audit_log.user_id, COALESCE(users.NAME, audit_log.actor_name) AS actor_name, audit_log.ACTION AS action, audit_log.details, audit_log.created_at FROM audit_log LEFT JOIN users ON users.id = audit_log.user_id ORDER BY audit_log.id DESC LIMIT 500");
  respond(['events' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

// Return advisory requests and farmer reports for the administrator's reports page.
if ($method === 'GET' && $action === 'admin-reports') {
  require_admin();
  $requests = $conn->query("SELECT id, farmer_name, farmer_email, crop, county, country, zone, soil, stage, weather, advice, sources, created_at FROM agro_advisory_requests ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
  $reports = $conn->query("SELECT id, farmer_name, farmer_email, report_type, crop, stage, rating, content, created_at FROM farmer_reports ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
  respond(['advisories' => $requests, 'farmerReports' => $reports]);
}

// Return only advisory history owned by the signed-in farmer.
if ($method === 'GET' && $action === 'my-advisories') {
  require_farmer();
  $stmt = $conn->prepare("SELECT id, crop, county, country, zone, soil, stage, weather, advice, sources, created_at FROM agro_advisory_requests WHERE user_id = ? ORDER BY created_at DESC");
  $stmt->execute([(int)$user['id']]);
  respond(['advisories' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

// Return one advisory only when it belongs to the signed-in farmer.
if ($method === 'GET' && $action === 'advisory') {
  require_farmer();
  $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
  if (!$id) respond(['error' => 'A valid advisory ID is required.'], 422);
  $stmt = $conn->prepare("SELECT id, crop, county, country, zone, soil, stage, weather, advice, sources, created_at FROM agro_advisory_requests WHERE id = ? AND user_id = ?");
  $stmt->execute([$id, (int)$user['id']]);
  $record = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$record) respond(['error' => 'Advisory was not found.'], 404);
  respond(['advisory' => $record]);
}

// Validate selections, enforce consent, generate advice and persist the full result.
if ($method === 'POST' && $action === 'advisory') {
  require_farmer();
  $data = request_data();
  $cropRules = agro_crop_rules();
  $countyProfiles = agro_county_profiles();
  $allowed = [
    'crop' => array_keys($cropRules['crops']),
    'county' => array_keys($countyProfiles),
    'stage' => array_keys($cropRules['stages']),
    'weather' => ['Normal rains', 'Dry spell', 'Heavy rains', 'Uncertain']
  ];
  foreach ($allowed as $key => $values) {
    if (!allowed_value($data[$key] ?? null, $values)) {
      respond(['error' => 'Please select a valid value for every advisory field.'], 422);
    }
  }
  if (empty($user['consent'])) respond(['error' => 'Consent is required before requesting advice.'], 403);
  $countyQuery = $conn->prepare("SELECT region, context FROM county_profiles WHERE county = ?");
  $countyQuery->execute([$data['county']]);
  $countyProfile = $countyQuery->fetch(PDO::FETCH_ASSOC);
  if (!$countyProfile) respond(['error' => 'County profile was not found. Please choose one of Kenya’s listed counties.'], 422);
  $advice = make_advice($conn, $data, $countyProfile);
  $stmt = $conn->prepare("INSERT INTO agro_advisory_requests (user_id, farmer_name, farmer_email, crop, county, country, zone, soil, stage, weather, advice, sources) VALUES (?, ?, ?, ?, ?, 'Kenya', ?, 'County profile', ?, ?, ?, ?)");
  $conn->beginTransaction();
  $stmt->execute([
    (int)$user['id'], $user['name'], $user['email'], $data['crop'],
    $data['county'], $countyProfile['region'], $data['stage'],
    $data['weather'], $advice['text'], json_encode($advice['sources'])
  ]);
  write_audit_event(
    $conn,
    (int)$user['id'],
    'ADVISORY_REQUEST_CREATED',
    'crop=' . $data['crop'] . ';county=' . $data['county'] . ';stage=' . $data['stage']
  );
  $conn->commit();
  respond(['id' => (int)$conn->lastInsertId(), 'advice' => $advice['text'], 'sources' => $advice['sources']], 201);
}

// Match a free-text farmer question to supported topics and return cautious rule-based guidance.
if ($method === 'POST' && $action === 'chatbot') {
  require_farmer();
  $data = request_data();
  $question = trim((string)($data['message'] ?? ''));
  if ($question === '' || strlen($question) > 1500) {
    respond(['error' => 'Enter a question of up to 1,500 characters.'], 422);
  }

  $cropRules = agro_crop_rules();
  $countyProfiles = agro_county_profiles();
  $questionLower = strtolower($question);
  $crop = null;
  $county = null;
  foreach (array_keys($cropRules['crops']) as $cropName) {
    if (preg_match('/(^|[^a-z])' . preg_quote(strtolower($cropName), '/') . '([^a-z]|$)/', $questionLower)) {
      $crop = $cropName;
      break;
    }
  }
  foreach (array_keys($countyProfiles) as $countyName) {
    if (preg_match('/(^|[^a-z])' . preg_quote(strtolower($countyName), '/') . '([^a-z]|$)/', $questionLower)) {
      $county = $countyName;
      break;
    }
  }
  if (!$crop) {
    if (preg_match('/livestock|cattle|cow|goat|sheep|chicken|poultry|animal|vet|dairy/i', $question)) {
      respond([
        'reply' => 'For a general livestock concern, make clean water available, keep housing clean and well ventilated, and separate a visibly sick animal while arranging assessment. Record when the problem began and any recent feed or management changes. I cannot diagnose illness or recommend drug doses; contact a veterinary or livestock extension officer promptly, especially if several animals are affected.',
        'sources' => agro_source_list(),
      ]);
    }
    if (preg_match('/fertili[sz]|nutrient|manure|compost|soil test|soil fertility/i', $question)) {
      respond([
        'reply' => 'Start with a representative soil test and identify the crop and field history. Add mature, well-decomposed organic matter where suitable, and use fertiliser only at a rate recommended from the soil result and current county guidance. Avoid placing concentrated fertiliser directly against seed or roots.',
        'sources' => agro_source_list(),
      ]);
    }
    if (preg_match('/water|rain|drought|irrigat|flood|weather/i', $question)) {
      respond([
        'reply' => 'Check the Kenya Meteorological Department agrometeorology forecast and inspect soil moisture at crop-root depth. Keep field drains clear during heavy rain; during dry spells, prioritise water for the most sensitive crop stage and use mulch or other locally suitable moisture-conservation practices.',
        'sources' => agro_source_list(),
      ]);
    }
    if (preg_match('/pest|disease|spot|yellow|wilting|insect|worm|symptom|spray|fungus/i', $question)) {
      respond([
        'reply' => 'Inspect several affected and healthy plants, note when symptoms began and how widely they have spread, and take clear photos of the whole plant and affected parts. A text description is not enough for reliable diagnosis. Contact a county extension officer before treatment; use only products registered for the crop and follow the label.',
        'sources' => agro_source_list(),
      ]);
    }
    if (preg_match('/price|market|sell|buyer|profit/i', $question)) {
      respond([
        'reply' => 'I do not have live market prices. Before harvest, compare prices and grades with more than one local buyer or cooperative, ask about transport and payment terms, and check current county or Ministry market information. Do not rely on an unverified price estimate to make a planting decision.',
        'sources' => agro_source_list(),
      ]);
    }
    if (preg_match('/what (should|can) i plant|which crop|recommend.*crop|planting choice/i', $question)) {
      respond([
        'reply' => 'Crop choice depends on your county and locality, current and expected rainfall, soil-test results, water access, season, seed availability and market. Share your county, field conditions, water access and available season; then confirm locally recommended varieties and planting windows with county extension staff rather than relying on a county-wide guess.',
        'sources' => agro_source_list(),
      ]);
    }
    respond([
      'reply' => 'I can help with crop and farm-management questions, but I need the crop name to give relevant guidance. Which crop are you asking about, what county is the farm in, and what stage is it at? For an urgent pest, disease or livestock-health problem, contact your county agricultural or veterinary extension officer.',
      'sources' => agro_source_list(),
    ]);
  }

  $matchedStage = 'Vegetative growth';
  foreach (array_keys($cropRules['stages']) as $stageName) {
    if (stripos($question, $stageName) !== false) {
      $matchedStage = $stageName;
      break;
    }
  }
  if (stripos($question, 'plant') !== false || stripos($question, 'sow') !== false) $matchedStage = 'Planting';
  if (stripos($question, 'harvest') !== false || stripos($question, 'store') !== false) $matchedStage = 'Harvest';

  $ruleQuery = $conn->prepare("SELECT message_en FROM rules WHERE crop = ? AND stage = ? AND county = '*' AND STATUS = 'Approved' LIMIT 1");
  $ruleQuery->execute([$crop, $matchedStage]);
  $matchedRule = $ruleQuery->fetch(PDO::FETCH_ASSOC);
  if (!$matchedRule || trim((string)$matchedRule['message_en']) === '') {
    respond(['error' => 'No approved chatbot guidance is available for that crop stage. Please contact your county extension officer.'], 503);
  }

  $ruleParts = split_rule_message($matchedRule['message_en']);
  if (!$ruleParts) {
    respond(['error' => 'The selected chatbot rule needs review. Please try again later.'], 503);
  }
  $replyOpeners = [
    "For {$crop}, here are useful next steps:",
    "Let’s make this practical for your {$crop}:",
    "A quick {$crop} checklist:",
  ];
  $replyVariant = random_int(0, count($replyOpeners) - 1);
  $reply = $replyOpeners[$replyVariant] . "\n\nStage action\n- " . $ruleParts['stage'] . "\n\nCrop tip\n- " . $ruleParts['crop'];
  if ($county !== null) {
    $reply .= "\n\nCounty context: " . $countyProfiles[$county]['context'];
  } else {
    $reply .= "\n\nFor a more location-specific checklist, include your county and the conditions in your field.";
  }
  if (preg_match('/pest|disease|spot|yellow|wilting|insect|worm|symptom|spray|fungus/i', $question)) {
    $reply .= "\n\nFor the problem you described, inspect several affected and healthy plants and note when symptoms began, recent weather and how widely the problem has spread. A text description alone is not enough to diagnose it. Take clear photos and ask your county extension officer to identify the cause before treating; use only products registered for that crop and follow the label.";
  } elseif (preg_match('/fertili[sz]|nutrient|manure|feed/i', $question)) {
    $reply .= "\n\nDo not guess a fertiliser or manure rate. Base the choice and quantity on a soil test, the crop’s growth stage and current local recommendations.";
  } elseif (preg_match('/water|rain|drought|irrigat/i', $question)) {
    $reply .= "\n\nCheck moisture in the crop’s root zone and the local Kenya Meteorological Department forecast. Avoid both standing water and unnecessary irrigation, and follow the crop’s local water-management guidance.";
  } else {
    $reply .= "\n\nIf you share your county, crop stage and the exact field symptoms or conditions, I can narrow the checklist. County and field conditions vary, so confirm time-sensitive or input-rate decisions with local extension staff.";
  }
  respond(['reply' => $reply, 'sources' => agro_source_list()]);
}

// Return the current farmer's progress or feedback records, optionally filtered by type.
if ($method === 'GET' && $action === 'my-reports') {
  require_farmer();
  $type = $_GET['type'] ?? '';
  if ($type !== '' && !in_array($type, ['progress', 'feedback'], true)) {
    respond(['error' => 'Choose a valid report type.'], 422);
  }
  $sql = "SELECT id, report_type, crop, stage, rating, content, created_at FROM farmer_reports WHERE user_id = ?";
  $params = [(int)$user['id']];
  if ($type !== '') {
    $sql .= " AND report_type = ?";
    $params[] = $type;
  }
  $stmt = $conn->prepare($sql . " ORDER BY created_at DESC");
  $stmt->execute($params);
  respond(['reports' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

// Validate and store either a crop-progress report or a 1-to-5 feedback rating.
if ($method === 'POST' && $action === 'farmer-report') {
  require_farmer();
  $data = request_data();
  $type = $data['type'] ?? '';
  $content = trim((string)($data['content'] ?? ''));
  $crop = trim((string)($data['crop'] ?? ''));
  $stage = trim((string)($data['stage'] ?? ''));
  $rating = isset($data['rating']) ? filter_var($data['rating'], FILTER_VALIDATE_INT) : null;
  if (!in_array($type, ['progress', 'feedback'], true) || $content === '' || strlen($content) > 4000) {
    respond(['error' => 'Enter a report type and a message of up to 4,000 characters.'], 422);
  }
  if ($type === 'progress' && ($crop === '' || $stage === '')) {
    respond(['error' => 'Choose a crop and stage for your progress report.'], 422);
  }
  if ($type === 'feedback' && ($rating === false || $rating < 1 || $rating > 5)) {
    respond(['error' => 'Choose a feedback rating from 1 to 5.'], 422);
  }
  $stmt = $conn->prepare("INSERT INTO farmer_reports (user_id, farmer_name, farmer_email, report_type, crop, stage, rating, content) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
  $conn->beginTransaction();
  $stmt->execute([
    (int)$user['id'], $user['name'], $user['email'], $type,
    $type === 'progress' ? $crop : '', $type === 'progress' ? $stage : '',
    $type === 'feedback' ? $rating : null, $content
  ]);
  write_audit_event(
    $conn,
    (int)$user['id'],
    strtoupper($type === 'progress' ? 'PROGRESS_REPORT_SUBMITTED' : 'FEEDBACK_SUBMITTED'),
    $type === 'progress' ? 'crop=' . $crop . ';stage=' . $stage : 'rating=' . $rating
  );
  $conn->commit();
  respond(['success' => true, 'id' => (int)$conn->lastInsertId()], 201);
}

// Report unknown actions and translate database failures into a logged, safe API error.
  respond(['error' => 'Unknown API action.'], 404);
} catch (PDOException $e) {
  if ($conn->inTransaction()) {
    $conn->rollBack();
  }
  error_log('Agro-Advisory API database error: ' . $e->getMessage());
  respond(['error' => 'The database could not complete this request. Please try again or contact the administrator.'], 500);
}
