<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OllamaService
{
    protected string $baseUrl = 'http://localhost:11434';

    protected string $model = 'qwen3:4b';

    public function chat(string $prompt): string
    {
        $response = Http::timeout(0)
            ->post($this->baseUrl . '/api/generate', [
                'model' => $this->model,
                'prompt' => $prompt,
                'stream' => false,
            ]);

        $response->throw();

        return $response->json('response');
    }
}