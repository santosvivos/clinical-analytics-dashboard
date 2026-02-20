<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TriageEncounterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Go up one directory to find the generated CSV from step 1
        $csvFile = fopen(base_path('../synthetic_er_data.csv'), 'r');
        $firstline = true;

        $data = [];

        while (($line = fgetcsv($csvFile)) !== FALSE) {
            if (!$firstline) {
                $data[] = [
                    'encounter_id' => $line[0],
                    'patient_age' => (int) $line[1],
                    'triage_level' => (int) $line[2],
                    'arrival_time' => $line[3],
                    'triage_time' => $line[4],
                    'roomed_time' => empty($line[5]) ? null : $line[5],
                    'disposition_time' => $line[6],
                    'wait_time_to_room_minutes' => empty($line[5]) ? null : round((strtotime($line[5]) - strtotime($line[3])) / 60),
                    'total_length_of_stay_minutes' => round((strtotime($line[6]) - strtotime($line[3])) / 60),
                    'disposition' => $line[7],
                    'created_at' => now(),
                    'updated_at' => now()
                ];

                // Insert in chunks of 500 to keep memory overhead low and insertion speed high
                if (count($data) >= 500) {
                    \Illuminate\Support\Facades\DB::table('triage_encounters')->insert($data);
                    $data = [];
                }
            }
            $firstline = false;
        }

        // Insert any remaining records
        if (!empty($data)) {
            \Illuminate\Support\Facades\DB::table('triage_encounters')->insert($data);
        }

        fclose($csvFile);
    }
}
