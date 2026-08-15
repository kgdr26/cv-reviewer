<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

class PdfParserService
{
    public function extractText(string $filePath): string
    {
        $parser = new Parser();

        $pdf = $parser->parseFile($filePath);

        return $pdf->getText();
    }
}