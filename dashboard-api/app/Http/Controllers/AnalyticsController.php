<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TriageEncounter;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /**
     * Get high-level KPI metrics (Total Volume, Average Wait, Admit Rate)
     */
    public function getKpis()
    {
        $totalVolume = TriageEncounter::count();

        $avgWait = TriageEncounter::whereNotNull('wait_time_to_room_minutes')
            ->avg('wait_time_to_room_minutes');

        $admissions = TriageEncounter::where('disposition', 'Admitted')->count();
        $admitRate = $totalVolume > 0 ? ($admissions / $totalVolume) * 100 : 0;

        return response()->json([
            'total_volume' => $totalVolume,
            'average_wait_minutes' => round($avgWait),
            'admission_rate_percent' => round($admitRate, 1)
        ]);
    }

    /**
     * Get volume broken down by triage acuity level (1-5)
     */
    public function getAcuityBreakdown()
    {
        $breakdown = TriageEncounter::select('triage_level', DB::raw('count(*) as count'))
            ->groupBy('triage_level')
            ->orderBy('triage_level')
            ->get();

        return response()->json($breakdown);
    }

    /**
     * Get average wait time to room, grouped by triage level
     */
    public function getWaitTimesByAcuity()
    {
        $waitTimes = TriageEncounter::select('triage_level', DB::raw('AVG(wait_time_to_room_minutes) as avg_wait'))
            ->whereNotNull('wait_time_to_room_minutes')
            ->groupBy('triage_level')
            ->orderBy('triage_level')
            ->get()->map(function ($item) {
                // Round to the nearest whole minute for clean display
                $item->avg_wait = round($item->avg_wait);
                return $item;
            });

        return response()->json($waitTimes);
    }

    /**
     * Fetch Paginated, Sortable, and Searchable Encounters for Detail View
     */
    public function getEncounters(Request $request)
    {
        $query = TriageEncounter::query();

        // Server-Side Search
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $searchCol = $request->input('search_col', 'all');

            if ($searchCol === 'all') {
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('encounter_id', 'like', '%' . $searchTerm . '%')
                        ->orWhere('disposition', 'like', '%' . $searchTerm . '%')
                        ->orWhere('patient_age', 'like', '%' . $searchTerm . '%')
                        ->orWhere('triage_level', 'like', '%' . $searchTerm . '%');
                });
            } else {
                $allowedSearchCols = ['encounter_id', 'patient_age', 'triage_level', 'disposition'];
                if (in_array($searchCol, $allowedSearchCols)) {
                    $query->where($searchCol, 'like', '%' . $searchTerm . '%');
                }
            }
        }

        // Server-Side Sorting
        $sortColumn = $request->input('sort_by', 'arrival_time');
        $sortDir = $request->input('sort_dir', 'desc');

        $allowedColumns = ['encounter_id', 'patient_age', 'triage_level', 'arrival_time', 'triage_time', 'roomed_time', 'disposition_time', 'disposition'];
        $allowedDirs = ['asc', 'desc'];

        if (in_array($sortColumn, $allowedColumns) && in_array(strtolower($sortDir), $allowedDirs)) {
            $query->orderBy($sortColumn, $sortDir);
        } else {
            $query->orderBy('arrival_time', 'desc');
        }

        // Pagination (50 per page as requested)
        $perPage = $request->input('per_page', 50);
        $encounters = $query->paginate($perPage);

        return response()->json($encounters);
    }



    /**
     * Simulation: Generate 500 Mock CSV Rows on the fly
     */
    public function generateMockCsv()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=synthetic_er_data_' . time() . '.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $columns = ['encounter_id', 'patient_age', 'triage_level', 'arrival_time', 'triage_time', 'roomed_time', 'disposition_time', 'disposition'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $dispositions = ['Admitted', 'Discharged', 'Transfer', 'LWBS'];

            for ($i = 0; $i < 500; $i++) {
                $encounterId = 'ER-' . rand(100000, 999999) . '-' . str_pad($i, 4, '0', STR_PAD_LEFT);
                $age = rand(1, 99);
                $arrival = time() - (rand(1, 1440) * 60);

                $triageLevel = rand(1, 100);
                if ($triageLevel <= 5)
                    $acuity = 1;
                elseif ($triageLevel <= 20)
                    $acuity = 2;
                elseif ($triageLevel <= 60)
                    $acuity = 3;
                elseif ($triageLevel <= 85)
                    $acuity = 4;
                else
                    $acuity = 5;

                $triageTime = $arrival + (rand(2, 15) * 60);

                if ($acuity == 1)
                    $wait = rand(0, 5) * 60;
                elseif ($acuity == 2)
                    $wait = rand(5, 30) * 60;
                elseif ($acuity == 3)
                    $wait = rand(20, 120) * 60;
                elseif ($acuity == 4)
                    $wait = rand(45, 240) * 60;
                else
                    $wait = rand(60, 360) * 60;

                $roomedTime = $triageTime + $wait;
                $los = rand(30, 300) * 60;
                $dispositionTime = $roomedTime + $los;
                $disposition = $dispositions[array_rand($dispositions)];

                if ($wait > (120 * 60) && rand(1, 100) <= 25) {
                    $disposition = 'LWBS';
                    $roomedTime = null;
                    $dispositionTime = $triageTime + rand(30, 120) * 60;
                }

                if ($acuity == 1)
                    $disposition = 'Admitted';

                fputcsv($file, [
                    $encounterId,
                    $age,
                    $acuity,
                    date('Y-m-d H:i:s', $arrival),
                    date('Y-m-d H:i:s', $triageTime),
                    $roomedTime ? date('Y-m-d H:i:s', $roomedTime) : '',
                    date('Y-m-d H:i:s', $dispositionTime),
                    $disposition
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Simulation: Wipe Postgres Table
     */
    public function clearDatabase()
    {
        TriageEncounter::truncate();
        return response()->json(['message' => 'Database cleared successfully']);
    }

    /**
     * Simulation: Upload and Import CSV Data with Robust Validation
     */
    public function uploadCsv(Request $request)
    {
        if (!$request->hasFile('csv_file')) {
            return response()->json(['error' => 'No file uploaded'], 400);
        }

        $file = $request->file('csv_file');
        if ($file->getClientOriginalExtension() !== 'csv' && $file->getClientMimeType() !== 'text/csv') {
            return response()->json(['error' => 'Invalid file format. Please upload a .csv file.'], 422);
        }

        $handle = fopen($file->getPathname(), "r");

        // 1. Strict Header Validation
        $expectedHeaders = ['encounter_id', 'patient_age', 'triage_level', 'arrival_time', 'triage_time', 'roomed_time', 'disposition_time', 'disposition'];
        $headers = fgetcsv($handle, 1000, ",");

        if (!$headers) {
            fclose($handle);
            return response()->json(['error' => 'CSV file is empty.'], 422);
        }

        // Clean headers of BOM or whitespace
        $cleanHeaders = array_map(function ($h) {
            return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h)));
        }, $headers);

        if ($cleanHeaders !== $expectedHeaders) {
            fclose($handle);
            return response()->json([
                'error' => 'Invalid CSV Format. Headers must exactly match: ' . implode(', ', $expectedHeaders)
            ], 422);
        }

        $data = [];

        // 2. Row parsing and graceful omission
        while (($line = fgetcsv($handle, 1000, ",")) !== FALSE) {
            // Check if row is physically empty or missing the encounter_id field (index 0)
            if (empty($line) || count($line) < 8 || empty(trim($line[0]))) {
                continue; // Gracefully skip rows missing the crucial Encounter ID
            }

            $data[] = [
                'encounter_id' => trim($line[0]),
                'patient_age' => (int) $line[1],
                'triage_level' => (int) $line[2],
                'arrival_time' => $line[3],
                'triage_time' => $line[4],
                'roomed_time' => empty(trim($line[5])) ? null : $line[5], // Accept nulls gracefully
                'disposition_time' => $line[6],
                'wait_time_to_room_minutes' => empty(trim($line[5])) ? null : round((strtotime($line[6]) - strtotime($line[3])) / 60), // We approximate if needed, wait time uses arrival to roomed
                'total_length_of_stay_minutes' => round((strtotime($line[6]) - strtotime($line[3])) / 60),
                'disposition' => trim($line[7]),
                'created_at' => now(),
                'updated_at' => now()
            ];

            // Re-calc wait time properly
            if (!empty(trim($line[5]))) {
                $data[count($data) - 1]['wait_time_to_room_minutes'] = round((strtotime($line[5]) - strtotime($line[3])) / 60);
            }

            if (count($data) >= 500) {
                DB::table('triage_encounters')->insertOrIgnore($data);
                $data = [];
            }
        }

        if (!empty($data)) {
            DB::table('triage_encounters')->insertOrIgnore($data);
        }

        fclose($handle);
        return response()->json(['message' => 'CSV uploaded and parsed successfully. Invalid/Empty rows skipped.']);
    }
}
