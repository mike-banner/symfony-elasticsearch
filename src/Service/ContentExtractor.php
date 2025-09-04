<?php

namespace App\Service;

use Smalot\PdfParser\Parser;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextRun;

class ContentExtractor
{
// Dans src/Service/ContentExtractor.php
public function extractContent(string $filePath, string $mimeType): ?string
{

    
    if (!file_exists($filePath)) {
        return "File not found for content extraction";
    }
    
    // Version simple pour débugger
    return match ($mimeType) {
        'text/plain' => file_get_contents($filePath),
        default => "Content extracted from: " . basename($filePath),
    };
}
    private function extractFromPdf(string $filePath): ?string
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($filePath);
            return $pdf->getText();
        } catch (\Exception $e) {
            return null;
        }
    }

    private function extractFromDocx(string $filePath): ?string
    {
        try {
            $phpWord = IOFactory::load($filePath);
            $content = '';
            
            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if ($element instanceof Text) {
                        $content .= $element->getText() . ' ';
                    } elseif ($element instanceof TextRun) {
                        foreach ($element->getElements() as $textElement) {
                            if ($textElement instanceof Text) {
                                $content .= $textElement->getText() . ' ';
                            }
                        }
                    }
                }
            }
            
            return trim($content);
        } catch (\Exception $e) {
            return null;
        }
    }
}