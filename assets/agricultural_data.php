<?php

// Map Kenya's counties to broad regions and include cautious, non-farm-specific context.
function agro_county_profiles() {
  $regions = [
    'Coastal' => ['Kilifi', 'Kwale', 'Lamu', 'Mombasa', 'Taita Taveta', 'Tana River'],
    'North Eastern' => ['Garissa', 'Mandera', 'Wajir'],
    'Eastern' => ['Embu', 'Isiolo', 'Kitui', 'Machakos', 'Marsabit', 'Meru', 'Makueni', 'Tharaka Nithi'],
    'Central' => ['Kiambu', 'Kirinyaga', 'Murang\'a', 'Nyandarua', 'Nyeri'],
    'Rift Valley' => ['Baringo', 'Bomet', 'Elgeyo Marakwet', 'Kajiado', 'Kericho', 'Laikipia', 'Nakuru', 'Nandi', 'Narok', 'Samburu', 'Trans Nzoia', 'Turkana', 'Uasin Gishu', 'West Pokot'],
    'Western' => ['Bungoma', 'Busia', 'Kakamega', 'Vihiga'],
    'Nyanza' => ['Homa Bay', 'Kisii', 'Kisumu', 'Migori', 'Nyamira', 'Siaya'],
    'Nairobi' => ['Nairobi'],
  ];
  $regionalContext = [
    'Coastal' => 'Coastal and inland conditions can differ across short distances.',
    'North Eastern' => 'Dryland and semi-arid conditions are common, but local water access and seasonal rainfall vary.',
    'Eastern' => 'Dry lowlands and wetter highland areas both occur across this broad region.',
    'Central' => 'Highland and mid-altitude conditions vary with elevation and aspect.',
    'Rift Valley' => 'Valley, highland and drier areas have different rainfall and growing conditions.',
    'Western' => 'Rainfall and elevation vary across the western counties and between localities.',
    'Nyanza' => 'Lake-basin lowlands and nearby higher areas can have different rainfall and temperatures.',
    'Nairobi' => 'Urban and peri-urban growing conditions depend strongly on the specific site and water supply.',
  ];
  $profiles = [];
  foreach ($regions as $region => $counties) {
    foreach ($counties as $county) {
      $profiles[$county] = [
        'region' => $region,
        'context' => $county . ' County is grouped in the ' . $region . ' region. ' . $regionalContext[$region] . ' This is a broad regional pointer, not a county-wide soil or crop-suitability classification. Rainfall, elevation, soils and farming conditions vary between wards and individual farms; use the current local forecast and field observations before making input or planting decisions.',
      ];
    }
  }
  ksort($profiles);
  return $profiles;
}

// Keep the supported crops, their practical notes and crop-stage guidance in one catalogue.
function agro_crop_rules() {
  $cropNotes = [
    'Maize' => 'Start with certified seed recommended for your altitude and rainfall. Follow the packet and county guidance for spacing, planting time and fertiliser rates.',
    'Beans' => 'Pick a locally recommended, disease-free variety. Bush and climbing beans need different space and support; keep young plants weed-free and out of standing water.',
    'Rice' => 'Match the variety and growing system to your reliable water supply. Use clean seed and manage irrigation or field drainage carefully.',
    'Wheat' => 'Check that certified seed suits your growing area. Use the current seasonal outlook and county guidance to plan sowing and inputs.',
    'Sorghum' => 'Wait for dependable soil moisture before sowing an adapted variety. Weed early, protect seedlings from birds and avoid waterlogged ground.',
    'Finger millet' => 'Sow clean seed suited to local altitude and rainfall. Aim for an even stand, remove weeds while small and dry grain well after harvest.',
    'Pearl millet' => 'Plant a locally recommended variety once there is enough moisture for establishment. Keep the seedbed clear of weeds and guard ripening grain from birds.',
    'Cassava' => 'Plant healthy cuttings from a trusted source. Weed around young plants and report unusual symptoms instead of reusing cuttings from affected plants.',
    'Sweet potato' => 'Set healthy vines of a locally suitable variety into moist soil. Use ridges where drainage is needed, then watch for weevils and unusual leaf symptoms.',
    'Irish potato' => 'Choose certified seed tubers and a variety recommended locally. Keep ridges draining, earth up as advised and check leaves for late-blight symptoms.',
    'Banana' => 'Mulch around the plant without covering its stem. Keep water moving away from the roots, remove diseased leaves with clean tools and protect shallow roots.',
    'Coffee' => 'Match certified planting material to local altitude and rainfall. Maintain recommended shade and soil cover, and follow local pruning and pest-monitoring advice.',
    'Tea' => 'Choose approved planting material for the area’s elevation and rainfall. Protect soil with cover, maintain drainage and follow the clone-specific plucking and pruning plan.',
    'Sugarcane' => 'Plant clean, recommended seed cane where water and soil conditions are suitable. Control weeds early and use local advice for ratoon and nutrient management.',
    'Cotton' => 'Sow certified seed of a locally recommended variety when moisture is suitable. Scout often for pests and use integrated pest-management advice.',
    'Groundnut' => 'Sow clean, adapted seed in well-drained soil. Avoid disturbing pegs while weeding or lifting plants, then dry pods thoroughly before storage.',
    'Cowpea' => 'Choose clean seed of a recommended variety. Keep the young crop weed-free, scout flowers and pods for pests, and dry grain safely.',
    'Pigeon pea' => 'Grow an adapted variety in a field that does not stay waterlogged. Weed early and pick mature pods promptly to reduce shattering.',
    'Green gram' => 'Use clean seed suited to the season. Keep excess water off the field, control early weeds and pick mature pods in stages.',
    'Chickpea' => 'Give this crop a well-drained field and a locally suitable variety. Watch for pod borers and seek extension advice before treating them.',
    'Sunflower' => 'Sow certified seed suited to local conditions. Establish an even stand, suppress weeds early and protect developing heads from birds.',
    'Soya bean' => 'Choose certified seed adapted to your area. Follow inoculant instructions where recommended, weed early and harvest when pods are mature and dry.',
    'Tomato' => 'Use healthy seedlings of a variety suited to the season. Provide drainage and support, remove diseased material carefully and scout for pests before choosing controls.',
    'Onion' => 'Use clean seed or healthy transplants of a suitable variety. Maintain even moisture and drainage, control weeds early and cure dry bulbs before storage.',
    'Cabbage' => 'Use healthy seedlings of a locally suitable variety. Maintain even moisture, scout leaf undersides for caterpillars and rotate away from brassicas where practical.',
    'Kale' => 'Use healthy seed or seedlings. Harvest outer leaves without damaging the growing point, keep the crop watered and inspect regularly for aphids and caterpillars.',
    'Avocado' => 'Use certified grafted trees suited to local altitude and rainfall. Ensure drainage, mulch without piling against the trunk and protect young trees from wind and drought.',
    'Mango' => 'Use healthy grafted planting material suited to the location. Keep young trees mulched and watered during establishment, and monitor flowering and fruit for pests.',
    'Macadamia' => 'Plant certified grafted trees suited to the local climate. Maintain mulch and drainage, protect young trees and confirm polliniser and pruning advice with local extension staff.',
    'Pyrethrum' => 'Use certified planting material of a locally recommended variety. Maintain a healthy stand and follow current local guidance for disease monitoring, harvest and drying.',
    'Lentils' => 'Use clean seed and a locally suitable variety. Avoid waterlogged soil, keep young plants weed-free and dry harvested seed promptly.',
    'Jute mallow' => 'Use clean seed suited to local conditions. Maintain moisture during establishment, harvest tender leaves regularly and use clean containers after harvest.',
    'Pumpkin' => 'Use clean seed of a locally suitable variety. Allow adequate space for vines, keep young plants weed-free and harvest mature fruits carefully for storage.',
    'Watermelon' => 'Use quality seed suited to local conditions. Provide well-drained soil, monitor vines for pests and diseases, and harvest fruit at crop-appropriate maturity.',
    'Carrot' => 'Use fresh seed and a fine, stone-free seedbed. Maintain even moisture during germination, thin as locally advised and avoid damaging roots during harvest.',
    'Garlic' => 'Use healthy planting cloves of an adapted variety. Plant in well-drained soil, keep weeds under control and cure bulbs in a dry, ventilated place.',
  ];

  $stages = [
    'Land preparation' => 'Clear weeds and remove diseased residues safely. Check drains, low spots and erosion paths; do not cultivate soil that is sticky or saturated.',
    'Planting' => 'Check the seed label and local planting window. Plant into moist, workable soil at locally recommended depth and spacing; do not guess seed or fertiliser rates.',
    'Germination' => 'Check several rows for emergence and moisture. Protect seedlings from wash-off, crusting and pests; replant gaps only within the recommended window.',
    'Seedling establishment' => 'Count plants in a few representative spots and look under leaves for early pests. Remove young weeds carefully without disturbing crop roots.',
    'Vegetative growth' => 'Walk the field weekly. Compare strong and weak patches, check weeds and moisture, and note pest or disease symptoms before choosing a treatment.',
    'Flowering' => 'Keep moisture steady and prevent waterlogging. Check flowers for pests, and avoid unnecessary sprays that could harm pollinators.',
    'Fruit/grain development' => 'Check fruit or grain fill, plant lodging and signs of pests. Keep drains open and follow label pre-harvest intervals if an approved product was used.',
    'Harvest' => 'Pick or cut at crop-appropriate maturity with clean tools. Separate damaged produce and handle it gently to reduce bruising and spoilage.',
    'Post-harvest' => 'Dry produce thoroughly before storage. Clean the store, keep produce off floors and away from damp, and check regularly for pests.',
  ];

  return ['crops' => $cropNotes, 'stages' => $stages];
}

// Return the references displayed alongside advisory responses.
function agro_source_list() {
  return [
    ['title' => 'KALRO - agricultural research and e-library', 'url' => 'https://kalro.org/'],
    ['title' => 'Kenya Meteorological Department - agrometeorology', 'url' => 'https://meteo.go.ke/Services/agrometeorology/'],
    ['title' => 'FAO - Plant Production and Protection', 'url' => 'https://www.fao.org/plant-production-protection/en/'],
  ];
}
