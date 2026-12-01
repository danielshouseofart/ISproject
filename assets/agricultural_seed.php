<?php

// Create compatible reference tables and seed the catalogue and approved rule records.
function seed_agricultural_data(PDO $conn) {
  // Define the crop, stage, county, rule and dataset-version tables if needed.
  $conn->exec("CREATE TABLE IF NOT EXISTS crops (
    crop_name VARCHAR(80) NOT NULL PRIMARY KEY,
    guidance TEXT NOT NULL,
    source_url VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $conn->exec("CREATE TABLE IF NOT EXISTS farming_stages (
    stage_name VARCHAR(80) NOT NULL PRIMARY KEY,
    stage_order SMALLINT UNSIGNED NOT NULL,
    guidance TEXT NOT NULL,
    source_url VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $conn->exec("CREATE TABLE IF NOT EXISTS county_profiles (
    county VARCHAR(100) NOT NULL PRIMARY KEY,
    region VARCHAR(80) NOT NULL,
    context TEXT NOT NULL,
    source VARCHAR(255) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $conn->exec("CREATE TABLE IF NOT EXISTS rules (
    id VARCHAR(20) NOT NULL PRIMARY KEY,
    crop VARCHAR(30) NOT NULL,
    county VARCHAR(50) NOT NULL,
    zone VARCHAR(10) NOT NULL,
    soil VARCHAR(20) NOT NULL,
    stage VARCHAR(30) NOT NULL,
    STATUS ENUM('Draft','Approved','Retired') NOT NULL DEFAULT 'Draft',
    VERSION VARCHAR(10) NOT NULL DEFAULT 'v1.0',
    SOURCE VARCHAR(255) NOT NULL,
    expiry DATE NULL,
    message_sw TEXT NOT NULL,
    message_en TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_agricultural_rule_match (crop, county, stage, STATUS)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $conn->exec("CREATE TABLE IF NOT EXISTS agricultural_dataset_meta (
    dataset_key VARCHAR(80) NOT NULL PRIMARY KEY,
    dataset_version VARCHAR(40) NOT NULL,
    seeded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  foreach (['crops' => 'crop_name', 'farming_stages' => 'stage_name'] as $table => $keyColumn) {
    // Normalize key-column collations so labels compare consistently.
    $columns = $conn->query("SHOW FULL COLUMNS FROM `" . $table . "`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
      if ($column['Field'] === $keyColumn && $column['Collation'] !== 'utf8mb4_unicode_ci') {
        $conn->exec("ALTER TABLE `" . $table . "` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        break;
      }
    }
  }

  $ruleColumns = $conn->query("SHOW COLUMNS FROM rules")->fetchAll(PDO::FETCH_ASSOC);
  $ruleFields = array_column($ruleColumns, 'Field');
  if (!in_array('message_en', $ruleFields, true)) {
    $conn->exec("ALTER TABLE rules ADD message_en TEXT NULL");
  }
  foreach ($ruleColumns as $column) {
    if ($column['Field'] === 'expiry' && $column['Null'] === 'NO') {
      $conn->exec("ALTER TABLE rules MODIFY expiry DATE NULL");
      break;
    }
  }

  $data = agro_crop_rules();
  // Avoid rewriting an already complete catalogue with the current dataset version.
  $counties = agro_county_profiles();
  $version = '2026.11.3';
  $expectedGlobalRuleCount = count($data['crops']) * count($data['stages']);
  $expectedCountyRuleCount = $expectedGlobalRuleCount * count($counties);
  $versionQuery = $conn->prepare("SELECT dataset_version FROM agricultural_dataset_meta WHERE dataset_key = ?");
  $versionQuery->execute(['kenya-agricultural-catalog']);
  $currentVersion = $versionQuery->fetchColumn();
  $cropCount = (int)$conn->query("SELECT COUNT(*) FROM crops")->fetchColumn();
  $stageCount = (int)$conn->query("SELECT COUNT(*) FROM farming_stages")->fetchColumn();
  $countyCount = (int)$conn->query("SELECT COUNT(*) FROM county_profiles")->fetchColumn();
  $globalRuleCount = (int)$conn->query("SELECT COUNT(*) FROM rules WHERE id LIKE 'AGRO%' AND county = '*' AND VERSION = 'v1.3'")->fetchColumn();
  $countyRuleCount = (int)$conn->query("SELECT COUNT(*) FROM rules WHERE id LIKE 'AGC%' AND VERSION = 'v1.3'")->fetchColumn();
  if (
    $currentVersion === $version &&
    $cropCount === count($data['crops']) &&
    $stageCount === count($data['stages']) &&
    $countyCount === count($counties) &&
    $globalRuleCount === $expectedGlobalRuleCount &&
    $countyRuleCount === $expectedCountyRuleCount
  ) {
    return [
      'crops' => $cropCount,
      'stages' => $stageCount,
      'counties' => $countyCount,
      'rules' => $globalRuleCount + $countyRuleCount,
      'county_rules' => $countyRuleCount,
      'already_seeded' => true,
    ];
  }

  $sourceUrl = 'https://kalro.org/';
  $startedTransaction = !$conn->inTransaction();
  if ($startedTransaction) {
    $conn->beginTransaction();
  }

  try {
    // Upsert reference data and create reusable rules for each supported context.
    $cropInsert = $conn->prepare("INSERT INTO crops (crop_name, guidance, source_url) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE guidance = VALUES(guidance), source_url = VALUES(source_url)");
    foreach ($data['crops'] as $crop => $guidance) {
      $cropInsert->execute([$crop, $guidance, $sourceUrl]);
    }

    $stageInsert = $conn->prepare("INSERT INTO farming_stages (stage_name, stage_order, guidance, source_url) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE stage_order = VALUES(stage_order), guidance = VALUES(guidance), source_url = VALUES(source_url)");
    $stageOrder = 0;
    foreach ($data['stages'] as $stage => $guidance) {
      $stageOrder++;
      $stageInsert->execute([$stage, $stageOrder, $guidance, $sourceUrl]);
    }

    $countyInsert = $conn->prepare("INSERT INTO county_profiles (county, region, context, source) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE region = VALUES(region), context = VALUES(context), source = VALUES(source)");
    foreach ($counties as $county => $profile) {
      $countyInsert->execute([
        $county,
        $profile['region'],
        $profile['context'],
        'https://meteo.go.ke/Services/agrometeorology/',
      ]);
    }

    // Store general crop/stage rules, then county-specific versions with local context.
    $ruleInsert = $conn->prepare("INSERT INTO rules (id, crop, county, zone, soil, stage, STATUS, VERSION, SOURCE, expiry, message_sw, message_en) VALUES (?, ?, ?, '*', '*', ?, 'Approved', 'v1.3', 'https://kalro.org/; general guidance, confirm county-specific recommendations', NULL, '', ?) ON DUPLICATE KEY UPDATE VERSION = VALUES(VERSION), SOURCE = VALUES(SOURCE), message_en = VALUES(message_en)");
    $cropIndex = 0;
    foreach ($data['crops'] as $crop => $cropGuidance) {
      $cropIndex++;
      $stageIndex = 0;
      foreach ($data['stages'] as $stage => $stageGuidance) {
        $stageIndex++;
        $ruleInsert->execute([
          'AGRO' . sprintf('%03d%02d', $cropIndex, $stageIndex),
          $crop,
          '*',
          $stage,
          $stageGuidance . "\nCrop-specific practice: " . $cropGuidance,
        ]);
      }
    }

    $countyIndex = 0;
    foreach ($counties as $county => $profile) {
      $countyIndex++;
      $cropIndex = 0;
      foreach ($data['crops'] as $crop => $cropGuidance) {
        $cropIndex++;
        $stageIndex = 0;
        foreach ($data['stages'] as $stage => $stageGuidance) {
          $stageIndex++;
          $ruleInsert->execute([
            'AGC' . sprintf('%02d%02d%02d', $countyIndex, $cropIndex, $stageIndex),
            $crop,
            $county,
            $stage,
            $stageGuidance . "\nCrop-specific practice: " . $cropGuidance . "\nCounty context: " . $profile['context'],
          ]);
        }
      }
    }

    $metaInsert = $conn->prepare("INSERT INTO agricultural_dataset_meta (dataset_key, dataset_version) VALUES (?, ?) ON DUPLICATE KEY UPDATE dataset_version = VALUES(dataset_version)");
    $metaInsert->execute(['kenya-agricultural-catalog', $version]);

    if ($startedTransaction) {
      $conn->commit();
    }
  } catch (Throwable $error) {
    // Roll back only the transaction started here, then let the failure surface.
    if ($startedTransaction && $conn->inTransaction()) {
      $conn->rollBack();
    }
    throw $error;
  }

  return [
    'crops' => count($data['crops']),
    'stages' => count($data['stages']),
    'counties' => count($counties),
    'rules' => $expectedGlobalRuleCount + $expectedCountyRuleCount,
    'county_rules' => $expectedCountyRuleCount,
    'already_seeded' => false,
  ];
}
