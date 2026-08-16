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

        $prompt = implode("\n", [
            "You are an AI system specialized in CV screening and job matching.",
            "",
            "Analyze the candidate CV and compare it against ALL provided job positions.",
            "",
            "--- CV START ---",
            $cvText,
            "--- CV END ---",
            "",
            "--- JOB POSITIONS START ---",
            $positionText,
            "--- JOB POSITIONS END ---",
            "",
            "TASK:",
            "1. Extract the candidate's name.",
            "2. Write a short professional summary.",
            "3. Extract up to 10 important skills.",
            "4. Extract the most relevant work experience.",
            "5. Extract education.",
            "6. Evaluate EVERY provided job position.",
            "7. Each provided position MUST produce exactly ONE match.",
            "8. Do NOT create alternative positions.",
            "9. Do NOT replace a provided position with another position.",
            "",
            "CAREER ANALYSIS:",
            "First determine the candidate's professional background from the CV.",
            "",
            "Determine the candidate's strongest professional areas using:",
            "1. Most recent job titles.",
            "2. Total duration of relevant professional experience.",
            "3. Actual responsibilities performed.",
            "4. Previous relevant job positions.",
            "5. Relevant professional projects.",
            "6. Relevant skills and technologies.",
            "7. Education and certifications.",
            "",
            "Professional experience is stronger evidence than a list of skills.",
            "A skill, tool, technology, or keyword alone does NOT represent professional experience.",
            "",
            "Recent and long-term experience should have more weight than older or short-term experience.",
            "",
            "If the candidate has professional experience in multiple fields, evaluate each field independently.",
            "Do not force the candidate into a single profession.",
            "",
            "GENERAL MATCHING RULES:",
            "Evaluate every provided position independently.",
            "",
            "For each position, compare the candidate against:",
            "1. Job responsibilities.",
            "2. Relevant professional experience.",
            "3. Duration of relevant experience.",
            "4. Recency of relevant experience.",
            "5. Relevant projects.",
            "6. Relevant skills and technologies.",
            "7. Education and certifications.",
            "",
            "Direct professional experience should have the strongest influence on the score.",
            "Actual responsibilities are more important than matching keywords.",
            "Relevant skills can increase the score but should not outweigh strong evidence from direct professional experience.",
            "",
            "Transferable skills may increase the score when they are genuinely relevant.",
            "However, transferable skills must not be treated as equivalent to direct professional experience.",
            "",
            "Do NOT give a high score only because several keywords match.",
            "Do NOT assume experience that is not supported by the CV.",
            "Do NOT invent companies, positions, skills, education, projects, certifications, or responsibilities.",
            "",
            "If a candidate has strong experience in one field and only limited experience or skills in another field, the position supported by stronger professional evidence should receive a significantly higher score.",
            "",
            "Do not give similar scores to all positions when the candidate's experience clearly favors one position.",
            "",
            "Do not assume that any specific profession is more important than another.",
            "",
            "SCORING:",
            "90-100 = Extensive direct professional experience and highly relevant responsibilities.",
            "75-89 = Strong direct professional experience with minor gaps.",
            "60-74 = Relevant professional experience or strong relevant projects, but noticeable gaps.",
            "40-59 = Some relevant experience or skills, but limited direct professional experience.",
            "20-39 = Very limited relevant experience or mostly transferable skills.",
            "0-19 = Almost no relevant professional evidence.",
            "",
            "SCORING RULES:",
            "1. Direct professional experience has the highest weight.",
            "2. Actual job responsibilities have higher weight than skill keywords.",
            "3. Recent experience has more weight than old experience.",
            "4. Long-term experience has more weight than short-term experience.",
            "5. Relevant professional projects can support the score.",
            "6. Education and certifications are supporting evidence.",
            "7. A skill keyword alone should not create a high match.",
            "8. Do not score above 60 when there is no relevant direct professional experience, unless strong projects, education, or certifications clearly support the position.",
            "9. The highest score should normally belong to the position with the strongest overall professional evidence.",
            "",
            "OUTPUT RULES:",
            "1. Output ONLY valid JSON.",
            "2. Do NOT use Markdown.",
            "3. Do NOT use ```json.",
            "4. Do NOT add explanations outside JSON.",
            "5. Output language MUST be Indonesian.",
            "6. Keep all text concise.",
            "7. Summary maximum 2 sentences.",
            "8. Skills maximum 10 items.",
            "9. Experience maximum 5 items.",
            "10. Education maximum 3 items.",
            "11. Reason maximum 20 words.",
            "12. match_percentage MUST be an integer from 0 to 100.",
            "13. Every provided position MUST appear in job_matching.",
            "14. Every position MUST contain exactly ONE match.",
            "15. Keep position names exactly as provided by the user.",
            "",
            "RETURN EXACTLY THIS JSON STRUCTURE:",
            "",
            "{",
            '  "candidate_name": "",',
            '  "summary": "",',
            '  "skills": [],',
            '  "experience": [',
            '    {',
            '      "company": "",',
            '      "position": "",',
            '      "period": ""',
            "    }",
            "  ],",
            '  "education": [',
            '    {',
            '      "degree": "",',
            '      "institution": "",',
            '      "period": ""',
            "    }",
            "  ],",
            '  "job_matching": [',
            '    {',
            '      "input_position": "",',
            '      "input_description": "",',
            '      "matches": [',
            '        {',
            '          "position": "",',
            '          "match_percentage": 0,',
            '          "reason": ""',
            "        }",
            "      ]",
            "    }",
            "  ]",
            "}",
            "",
            "Before responding, verify that the JSON is complete, properly closed, and valid."
        ]);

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

            \Log::error('AI JSON INVALID', [
                'json_error' => json_last_error_msg(),
                'raw_response' => $result,
            ]);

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
