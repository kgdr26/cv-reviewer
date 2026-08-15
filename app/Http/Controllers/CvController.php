<?php

namespace App\Http\Controllers;

use App\Models\Cv;
use Illuminate\Http\Request;
use App\Services\PdfParserService;
use App\Services\OllamaService;

class CvController extends Controller
{
    public function index()
    {
        return view('cv.index');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'cv' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $file = $request->file('cv');

        $path = $file->store('cvs', 'public');

        Cv::create([
            'cvs_file_name' => $file->getClientOriginalName(),
            'cvs_file_path' => $path,
        ]);

        return back()->with(
            'success',
            'CV berhasil diupload dan disimpan!'
        );
    }

    public function testPdf(PdfParserService $pdfParser)
    {
        $cv = Cv::latest('cvs_id')->first();

        if (!$cv) {
            return 'Belum ada CV yang diupload.';
        }

        $filePath = storage_path('app/public/' . $cv->cvs_file_path);

        if (!file_exists($filePath)) {
            return 'File CV tidak ditemukan.';
        }

        $text = $pdfParser->extractText($filePath);

        return nl2br(e($text));
    }

    public function reviewWithAi(
        PdfParserService $pdfParser,
        OllamaService $ollama
    ) {
        $cv = Cv::latest('cvs_id')->first();

        if (!$cv) {
            return 'Belum ada CV yang diupload.';
        }

        $filePath = storage_path(
            'app/public/' . $cv->cvs_file_path
        );

        if (!file_exists($filePath)) {
            return 'File CV tidak ditemukan.';
        }

        $cvText = $pdfParser->extractText($filePath);

        $prompt = <<<PROMPT
            Kamu adalah AI untuk melakukan screening Curriculum Vitae.

            Analisis CV berikut:

            --- CV START ---
            {$cvText}
            --- CV END ---

            Kembalikan hasil HANYA dalam format JSON yang valid.

            Gunakan struktur JSON berikut:

            {
                "candidate_name": "Nama kandidat",
                "summary": "Deskripsi singkat kandidat",
                "skills": [
                    "skill 1",
                    "skill 2",
                    "skill 3"
                ],
                "experience": [
                    {
                        "company": "Nama perusahaan",
                        "position": "Posisi",
                        "period": "Periode kerja"
                    }
                ],
                "education": [
                    {
                        "degree": "Pendidikan",
                        "institution": "Institusi",
                        "period": "Periode"
                    }
                ],
                "recommended_jobs": [
                    "Posisi pekerjaan 1",
                    "Posisi pekerjaan 2",
                    "Posisi pekerjaan 3",
                    "Posisi pekerjaan 4",
                    "Posisi pekerjaan 5"
                ]
            }

            Aturan:
            - Gunakan bahasa Indonesia.
            - Jangan menambahkan markdown.
            - Jangan menambahkan ```json.
            - Jangan memberikan penjelasan di luar JSON.
            - Jika informasi tidak tersedia di CV, gunakan string kosong atau array kosong.
            PROMPT;

        // $result = $ollama->chat($prompt);

        // return nl2br(e($result));

        $result = $ollama->chat($prompt);

        return response($result)
            ->header('Content-Type', 'application/json');
    }

    public function screen(
        Request $request,
        PdfParserService $pdfParser,
        OllamaService $ollama
    ) {
        $request->validate([
            'cv' => 'required|file|mimes:pdf|max:10240',

            'positions' => 'required|array|max:3',

            'positions.*.name' => 'required|string|max:100',

            'positions.*.description' => 'nullable|string|max:500',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Upload CV
        |--------------------------------------------------------------------------
        */

        $file = $request->file('cv');

        $positions = $request->input('positions', []);

        $path = $file->store('cvs', 'public');

        $filePath = storage_path('app/public/' . $path);

        /*
        |--------------------------------------------------------------------------
        | Extract CV Text
        |--------------------------------------------------------------------------
        */

        $cvText = $pdfParser->extractText($filePath);

        if (empty(trim($cvText))) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada teks yang berhasil dibaca dari CV.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Prepare Position Data
        |--------------------------------------------------------------------------
        */

        $positionText = '';

        foreach ($positions as $index => $position) {

            $number = $index + 1;

            $name = trim($position['name'] ?? '');

            $description = trim($position['description'] ?? '');

            $positionText .= <<<TEXT
            Posisi {$number}
            Nama posisi: {$name}
            Deskripsi posisi: {$description}

            TEXT;
        }

        /*
        |--------------------------------------------------------------------------
        | AI Prompt
        |--------------------------------------------------------------------------
        */

        $prompt = <<<PROMPT
        Kamu adalah AI untuk melakukan CV Screening dan Job Matching.

        Analisis CV berikut:

        --- CV START ---
        {$cvText}
        --- CV END ---

        Posisi yang tersedia:

        --- POSISI START ---
        {$positionText}
        --- POSISI END ---

        Tugas:

        1. Ambil nama kandidat dari CV.
        2. Buat ringkasan singkat kandidat berdasarkan CV.
        3. Ambil semua skill yang benar-benar ada di CV.
        4. Ambil semua pengalaman kerja dari CV.
        5. Ambil semua pendidikan dari CV.
        6. Bandingkan kandidat dengan setiap posisi yang tersedia.

        Untuk setiap posisi:

        - Posisi WAJIB tetap muncul dalam hasil.
        - Minimal 1 match.
        - Maksimal 3 match.
        - Jika tidak cocok, berikan 0%.
        - Jika cocok sebagian, berikan nilai sesuai tingkat kecocokan.
        - Jangan mengarang pengalaman, pendidikan, skill, atau perusahaan.
        - Pertimbangkan pengalaman, skill, pendidikan dan deskripsi posisi.
        - Jangan hanya mencocokkan berdasarkan nama posisi.
        - Urutkan match dari persentase tertinggi.

        Khusus posisi QC:

        Jika kandidat hanya pernah membuat sistem/aplikasi yang mendukung proses QC, jangan menganggap kandidat sebagai QC langsung. Jadikan pengalaman tersebut hanya sebagai faktor pendukung.

        Kembalikan HANYA JSON VALID.

        Struktur WAJIB:

        {
            "candidate_name": "",
            "summary": "",
            "skills": [],
            "experience": [
                {
                    "company": "",
                    "position": "",
                    "period": ""
                }
            ],
            "education": [
                {
                    "degree": "",
                    "institution": "",
                    "period": ""
                }
            ],
            "job_matching": [
                {
                    "input_position": "",
                    "input_description": "",
                    "matches": [
                        {
                            "position": "",
                            "match_percentage": 0,
                            "reason": ""
                        }
                    ]
                }
            ]
        }

        Aturan JSON:

        - candidate_name harus string.
        - summary harus string.
        - skills harus array.
        - experience harus array.
        - education harus array.
        - job_matching harus array.
        - matches harus array.
        - match_percentage harus integer 0 sampai 100.
        - Jika data tidak ditemukan, gunakan string kosong atau array kosong.
        - Jangan menggunakan Markdown.
        - Jangan menggunakan ```json.
        - Jangan memberikan teks di luar JSON.

        Pastikan candidate_name, summary, skills, experience, education DAN job_matching semuanya diisi berdasarkan CV.
        PROMPT;

        /*
        |--------------------------------------------------------------------------
        | Call Ollama
        |--------------------------------------------------------------------------
        */

        $result = $ollama->chat($prompt);

        /*
        |--------------------------------------------------------------------------
        | Decode JSON
        |--------------------------------------------------------------------------
        */

        $data = json_decode($result, true);

        if (json_last_error() !== JSON_ERROR_NONE) {

            return response()->json([
                'success' => false,
                'message' => 'AI menghasilkan JSON yang tidak valid.',
                'raw' => $result,
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Normalize AI Response
        |--------------------------------------------------------------------------
        */

        $data['candidate_name'] = is_string($data['candidate_name'] ?? null)
            ? trim($data['candidate_name'])
            : '';

        $data['summary'] = is_string($data['summary'] ?? null)
            ? trim($data['summary'])
            : '';

        $data['skills'] = is_array($data['skills'] ?? null)
            ? $data['skills']
            : [];

        $data['experience'] = is_array($data['experience'] ?? null)
            ? $data['experience']
            : [];

        $data['education'] = is_array($data['education'] ?? null)
            ? $data['education']
            : [];

        $data['job_matching'] = is_array($data['job_matching'] ?? null)
            ? $data['job_matching']
            : [];

        /*
        |--------------------------------------------------------------------------
        | Normalize Job Matching
        |--------------------------------------------------------------------------
        */

        foreach ($data['job_matching'] as &$job) {

            $job['input_position'] =
                $job['input_position'] ?? '';

            $job['input_description'] =
                $job['input_description'] ?? '';

            $job['matches'] =
                is_array($job['matches'] ?? null)
                    ? $job['matches']
                    : [];

            /*
            |--------------------------------------------------------------------------
            | Maximum 3 matches
            |--------------------------------------------------------------------------
            */

            $job['matches'] =
                array_slice($job['matches'], 0, 3);

            /*
            |--------------------------------------------------------------------------
            | Normalize Percentage
            |--------------------------------------------------------------------------
            */

            foreach ($job['matches'] as &$match) {

                $match['position'] =
                    $match['position'] ?? '';

                $match['reason'] =
                    $match['reason'] ?? '';

                $percentage =
                    (int) ($match['match_percentage'] ?? 0);

                $percentage =
                    max(0, min(100, $percentage));

                $match['match_percentage'] =
                    $percentage;
            }

            unset($match);
        }

        unset($job);

        /*
        |--------------------------------------------------------------------------
        | Return Result
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

}