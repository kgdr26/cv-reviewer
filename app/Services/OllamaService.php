<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OllamaService
{
    protected string $baseUrl = 'http://127.0.0.1:11434';

    protected string $model = 'qwen3:1.7b';

    public function chat(string $prompt): string
    {
        $response = Http::timeout(180)
            ->post($this->baseUrl . '/api/generate', [
                'model' => $this->model,
                'prompt' => $prompt,
                'stream' => false,
                'think' => false,

                'options' => [
                    'num_predict' => 1000,
                    'temperature' => 0.2,
                ],
            ]);

        $response->throw();

        return $response->json('response');
    }
}
