<?php
/**
 * Clinical Data Mock Generator
 * Synthesizes 5,000+ rows of realistic ER Triage data for the Analytics Dashboard.
 * 
 * Rules embedded below simulate true hospital operations:
 * - Higher acuity (Level 1/2) gets roomed faster.
 * - Lower acuity (Level 4/5) waits longer and is more likely to LWBS (Leave Without Being Seen).
 * - Admission rates scale logically with patient age and acuity.
 */

$rowCount = 5000;
$outputFile = 'synthetic_er_data.csv';

// Triage Level Distributions (Approximating typical ED spread)
// 1 = 2%, 2 = 20%, 3 = 45%, 4 = 25%, 5 = 8%
function getRandomTriageLevel() {
    $r = rand(1, 100);
    if ($r <= 2) return 1;
    if ($r <= 22) return 2;
    if ($r <= 67) return 3;
    if ($r <= 92) return 4;
    return 5;
}

// Age distributions
function getRandomAge() {
    // Basic bell-curve-ish attempt
    $ageGroups = [
        ['min' => 0, 'max' => 18, 'weight' => 20],
        ['min' => 19, 'max' => 45, 'weight' => 30],
        ['min' => 46, 'max' => 65, 'weight' => 25],
        ['min' => 66, 'max' => 95, 'weight' => 25]
    ];
    $r = rand(1, 100);
    $cumulative = 0;
    foreach ($ageGroups as $g) {
        $cumulative += $g['weight'];
        if ($r <= $cumulative) {
            return rand($g['min'], $g['max']);
        }
    }
    return 45; // fallback
}

// Core Generation Logic
$csvData = [];
// Header
$csvData[] = ['encounter_id', 'patient_age', 'triage_level', 'arrival_time', 'triage_time', 'roomed_time', 'disposition_time', 'disposition'];

$startDate = new DateTime('2026-01-01 00:00:00');
$endDate = new DateTime('2026-02-18 23:59:59');
$baseTimestamp = $startDate->getTimestamp();
$timeRange = $endDate->getTimestamp() - $baseTimestamp;

for ($i = 0; $i < $rowCount; $i++) {
    // Generate an ID
    $encounterId = 'ENC' . str_pad((string)($i + 10000), 6, '0', STR_PAD_LEFT);
    
    $age = getRandomAge();
    $triage = getRandomTriageLevel();
    
    // Arrival Time (Random within the 6 weeks)
    $arrivalTimeStamp = $baseTimestamp + rand(0, $timeRange);
    $arrDatetime = new DateTime("@$arrivalTimeStamp");
    
    // Triage Time (Usually 5-20 mins after arrival)
    $triageMins = ($triage == 1) ? rand(0, 2) : rand(5, 20);
    $triageTimeStamp = $arrivalTimeStamp + ($triageMins * 60);
    
    // Roomed Time (Acuity dependent)
    $lwbs = false;
    if ($triage == 1) $waitMins = rand(0, 5);
    else if ($triage == 2) $waitMins = rand(5, 30);
    else if ($triage == 3) $waitMins = rand(20, 120);
    else if ($triage == 4) {
        $waitMins = rand(45, 240);
        if (rand(1, 100) <= 5) $lwbs = true; // 5% LWBS rate for level 4
    } else {
        $waitMins = rand(60, 360);
        if (rand(1, 100) <= 15) $lwbs = true; // 15% LWBS rate for level 5
    }
    
    $roomTimeStamp = $triageTimeStamp + ($waitMins * 60);

    // Disposition Time and Type
    if ($lwbs) {
        $disposition = 'LWBS';
        $dispTimeStamp = $roomTimeStamp; // They left around when they would have been roomed, or earlier
        $roomTimeStamp = null; // Never roomed
    } else {
        $txMins = rand(30, 300); // Treatment time
        if ($triage <= 2 || $age > 65) {
            $txMins += rand(120, 600); // Sicker/older patients take longer
        }
        $dispTimeStamp = $roomTimeStamp + ($txMins * 60);
        
        // Decide Admit vs Discharge
        $admitRate = 0;
        if ($triage == 1) $admitRate = 80;
        else if ($triage == 2) $admitRate = 40;
        else if ($triage == 3) $admitRate = 15;
        else if ($triage == 4) $admitRate = 5;
        else $admitRate = 1;
        
        $disposition = (rand(1, 100) <= $admitRate) ? 'Admitted' : 'Discharged';
        
        // Small chance of Expired or Transfer for high acuity
        if ($triage == 1 && rand(1, 100) <= 5) $disposition = 'Expired';
        if ($triage <= 2 && rand(1, 100) <= 3) $disposition = 'Transfer';
    }

    $csvData[] = [
        $encounterId,
        $age,
        $triage,
        date('Y-m-d H:i:s', $arrivalTimeStamp),
        date('Y-m-d H:i:s', $triageTimeStamp),
        ($roomTimeStamp) ? date('Y-m-d H:i:s', $roomTimeStamp) : '',
        date('Y-m-d H:i:s', $dispTimeStamp),
        $disposition
    ];
}

$fp = fopen($outputFile, 'w');
foreach ($csvData as $fields) {
    fputcsv($fp, $fields);
}
fclose($fp);

echo "✅ Successfully generated $rowCount rows of synthetic ER data!\n";
echo "📄 File saved to: $outputFile\n";
?>
