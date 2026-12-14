<?php

namespace App\Services;

use App\Models\CsmResponse;
use RuntimeException;

class CsmPdfRenderer
{
    private $sourcePath;
    private $pdf;
    private $objectOffsets = [];
    private $fontMaps = [];
    private $pageWidth;
    private $pageHeight;
    private $longPageWidth = 612;
    private $longPageHeight = 936;
    private $pageOffsetX;
    private $pageOffsetY;
    private $content = '';

    public function render(CsmResponse $response)
    {
        $this->sourcePath = resource_path('csm/V2_Client-Satisfaction-Measurement-CSM-3-1-1.pdf');
        if (!is_file($this->sourcePath)) {
            throw new RuntimeException('The official CSM PDF template is missing.');
        }

        $this->pdf = file_get_contents($this->sourcePath);
        if ($this->pdf === false) {
            throw new RuntimeException('The official CSM PDF template could not be read.');
        }

        $this->readObjectOffsets();
        $trailer = $this->readTrailer();
        $page = $this->readPage();
        $pageNumber = $page['number'];
        $pageDictionary = $page['dictionary'];
        $this->pageWidth = $page['width'];
        $this->pageHeight = $page['height'];
        $this->pageOffsetX = ($this->longPageWidth - $this->pageWidth) / 2;
        $this->pageOffsetY = ($this->longPageHeight - $this->pageHeight) / 2;

        $this->readFontMaps($pageDictionary);
        $sourceContent = $this->readPageContent($pageDictionary);
        $overlay = $this->makeOverlay($response);

        $contentId = $trailer['size'];
        $fallbackFontId = $contentId + 1;
        $pageDictionary = $this->replaceMediaBox($pageDictionary);
        $pageDictionary = $this->replaceContents($pageDictionary, $contentId);
        $pageDictionary = $this->addFallbackFont($pageDictionary, $fallbackFontId);

        $combinedContent = "q\n1 0 0 1 {$this->pageOffsetX} {$this->pageOffsetY} cm\n"
            . $sourceContent . "\nQ\n"
            . $overlay;

        $output = $this->pdf;
        $contentOffset = strlen($output);
        $output .= "\n{$contentId} 0 obj\n<< /Length " . strlen($combinedContent) . " >>\nstream\n"
            . $combinedContent . "\nendstream\nendobj\n";

        $fontOffset = strlen($output);
        $output .= "{$fallbackFontId} 0 obj\n"
            . '<</Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding>>'
            . "\nendobj\n";

        $pageOffset = strlen($output);
        $output .= "{$pageNumber} 0 obj\n{$pageDictionary}\nendobj\n";
        $xrefOffset = strlen($output);
        $output .= "xref\n{$pageNumber} 1\n"
            . sprintf("%010d 00000 n \n", $pageOffset)
            . "{$contentId} 2\n"
            . sprintf("%010d 00000 n \n", $contentOffset)
            . sprintf("%010d 00000 n \n", $fontOffset)
            . "trailer\n<</Size " . ($fallbackFontId + 1)
            . " /Root {$trailer['root']} /Prev {$trailer['previous_xref']}>>\n"
            . "startxref\n{$xrefOffset}\n%%EOF\n";

        return $output;
    }

    private function readObjectOffsets()
    {
        if (!preg_match('/startxref\s+(\d+)\s*%%EOF\s*$/s', $this->pdf, $startMatch)) {
            throw new RuntimeException('The CSM PDF template has no readable cross-reference table.');
        }

        $xrefOffset = (int) $startMatch[1];
        if (!preg_match('/\Axref\s+0\s+(\d+)\s+([\s\S]*?)trailer\b/', substr($this->pdf, $xrefOffset), $xrefMatch)) {
            throw new RuntimeException('The CSM PDF template uses an unsupported cross-reference format.');
        }

        $entries = preg_split('/\r?\n/', trim($xrefMatch[2]));
        $this->objectOffsets = [];
        foreach ($entries as $number => $entry) {
            if (preg_match('/^(\d{10})\s+\d{5}\s+n\s*$/', trim($entry), $entryMatch)) {
                $this->objectOffsets[$number] = (int) $entryMatch[1];
            }
        }
    }

    private function readTrailer()
    {
        if (!preg_match('/trailer\s*<<(.*?)>>\s*startxref\s+(\d+)/s', $this->pdf, $trailerMatch)) {
            throw new RuntimeException('The CSM PDF trailer could not be read.');
        }

        if (!preg_match('/\/Size\s+(\d+)/', $trailerMatch[1], $sizeMatch)
            || !preg_match('/\/Root\s+(\d+\s+\d+\s+R)/', $trailerMatch[1], $rootMatch)) {
            throw new RuntimeException('The CSM PDF trailer is missing required references.');
        }

        return [
            'size' => (int) $sizeMatch[1],
            'root' => $rootMatch[1],
            'previous_xref' => (int) $trailerMatch[2],
        ];
    }

    private function readPage()
    {
        foreach ($this->objectOffsets as $number => $offset) {
            if ($offset === 0) {
                continue;
            }
            $object = $this->readObject($number);
            if (preg_match('/\/Type\s*\/Page\b/', $object['dictionary'])
                && preg_match('/\/MediaBox\s*\[\s*0\s+0\s+([\d.]+)\s+([\d.]+)\s*\]/', $object['dictionary'], $boxMatch)) {
                return [
                    'number' => $number,
                    'dictionary' => $object['dictionary'],
                    'width' => (float) $boxMatch[1],
                    'height' => (float) $boxMatch[2],
                ];
            }
        }

        throw new RuntimeException('The original CSM PDF page could not be located.');
    }

    private function readFontMaps($pageDictionary)
    {
        if (!preg_match('/\/Font\s*<<(.*?)>>/s', $pageDictionary, $fontMatch)) {
            throw new RuntimeException('The original CSM PDF fonts could not be located.');
        }

        preg_match_all('/\/([A-Za-z0-9]+)\s+(\d+)\s+\d+\s+R/', $fontMatch[1], $fontReferences, PREG_SET_ORDER);
        foreach ($fontReferences as $fontReference) {
            $resourceName = $fontReference[1];
            $font = $this->readObject((int) $fontReference[2]);
            if (!preg_match('/\/ToUnicode\s+(\d+)\s+\d+\s+R/', $font['dictionary'], $unicodeReference)) {
                continue;
            }

            $cmap = $this->readStream((int) $unicodeReference[1]);
            $map = $this->parseUnicodeMap($cmap);
            if ($map) {
                $this->fontMaps[$resourceName] = $map;
            }
        }
    }

    private function parseUnicodeMap($cmap)
    {
        $map = [];
        if (preg_match('/beginbfchar([\s\S]*?)endbfchar/', $cmap, $characterBlock)) {
            preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $characterBlock[1], $characters, PREG_SET_ORDER);
            foreach ($characters as $character) {
                $map[hexdec($character[2])] = strtoupper($character[1]);
            }
        }

        if (preg_match('/beginbfrange([\s\S]*?)endbfrange/', $cmap, $rangeBlock)) {
            preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $rangeBlock[1], $ranges, PREG_SET_ORDER);
            foreach ($ranges as $range) {
                $startCid = hexdec($range[1]);
                $endCid = hexdec($range[2]);
                $unicode = hexdec($range[3]);
                for ($cid = $startCid; $cid <= $endCid; $cid++) {
                    $map[$unicode + ($cid - $startCid)] = sprintf('%04X', $cid);
                }
            }
        }

        return $map;
    }

    private function readPageContent($pageDictionary)
    {
        if (!preg_match('/\/Contents\s+(\d+)\s+\d+\s+R/', $pageDictionary, $contentReference)) {
            throw new RuntimeException('The original CSM PDF drawing stream could not be located.');
        }

        return $this->readStream((int) $contentReference[1]);
    }

    private function readObject($number)
    {
        if (!isset($this->objectOffsets[$number])) {
            throw new RuntimeException("PDF object {$number} is missing from the template.");
        }

        $offset = $this->objectOffsets[$number];
        $end = strpos($this->pdf, 'endobj', $offset);
        if ($end === false) {
            throw new RuntimeException("PDF object {$number} is incomplete.");
        }
        $object = substr($this->pdf, $offset, $end - $offset);
        $dictionary = $this->extractDictionary($object);
        if ($dictionary === null) {
            throw new RuntimeException("PDF object {$number} has an unsupported structure.");
        }

        return ['dictionary' => $dictionary, 'object' => $object];
    }

    private function extractDictionary($object)
    {
        $start = strpos($object, '<<');
        if ($start === false) {
            return null;
        }

        $depth = 0;
        $length = strlen($object);
        for ($index = $start; $index < $length - 1; $index++) {
            $token = substr($object, $index, 2);
            if ($token === '<<') {
                $depth++;
                $index++;
            } elseif ($token === '>>') {
                $depth--;
                $index++;
                if ($depth === 0) {
                    return substr($object, $start, $index - $start + 1);
                }
            }
        }

        return null;
    }

    private function readStream($number)
    {
        $object = $this->readObject($number);
        if (!preg_match('/\/Length\s+(\d+)/', $object['dictionary'], $lengthMatch)
            || !preg_match('/stream\r?\n/', $object['object'], $streamMatch, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException("PDF stream {$number} has an unsupported structure.");
        }

        $start = $streamMatch[0][1] + strlen($streamMatch[0][0]);
        $stream = substr($object['object'], $start, (int) $lengthMatch[1]);
        if (strlen($stream) !== (int) $lengthMatch[1]) {
            throw new RuntimeException("PDF stream {$number} is incomplete.");
        }

        if (strpos($object['dictionary'], '/FlateDecode') !== false) {
            $stream = gzuncompress($stream);
            if ($stream === false) {
                throw new RuntimeException("PDF stream {$number} could not be decompressed.");
            }
        }

        return $stream;
    }

    private function replaceMediaBox($pageDictionary)
    {
        $replacement = '/MediaBox [0 0 ' . $this->longPageWidth . ' ' . $this->longPageHeight . ']';
        $updated = preg_replace('/\/MediaBox\s*\[[^\]]+\]/', $replacement, $pageDictionary, 1, $count);
        if ($count !== 1) {
            throw new RuntimeException('The original CSM page size could not be updated.');
        }

        return $updated;
    }

    private function replaceContents($pageDictionary, $contentId)
    {
        $updated = preg_replace('/\/Contents\s+\d+\s+\d+\s+R/', '/Contents ' . $contentId . ' 0 R', $pageDictionary, 1, $count);
        if ($count !== 1) {
            throw new RuntimeException('The original CSM drawing stream could not be updated.');
        }

        return $updated;
    }

    private function addFallbackFont($pageDictionary, $fontId)
    {
        $updated = preg_replace_callback('/\/Font\s*<<(.*?)>>/s', function ($match) use ($fontId) {
            return '/Font <<' . $match[1] . '/F23 ' . $fontId . ' 0 R>>';
        }, $pageDictionary, 1, $count);
        if ($count !== 1) {
            throw new RuntimeException('The fallback text font could not be added to the CSM page.');
        }

        return $updated;
    }

    private function makeOverlay(CsmResponse $response)
    {
        $this->content = "q\n0 G 0 g 0.8 w\n";
        $this->writeText('01', 80.5, 3.1, 7, 5, true);
        $this->writeText($response->created_at->format('y'), 86.8, 3.1, 7, 5, true);
        $this->writeText(str_pad($response->id, 6, '0', STR_PAD_LEFT), 94.5, 3.1, 6, 8, true);

        $this->writeMarkedChoice($response->client_type, ['Citizen' => [14.5, 13.45], 'Business' => [27.1, 13.45], 'Government' => [40.1, 13.45]]);
        if ($response->beneficiary_type === 'Individual') {
            $this->writeMark(8.2, 16.4);
        } elseif ($response->beneficiary_type === 'Group') {
            $this->writeMark(8.2, 17.65);
        }

        $beneficiaryPositions = [
            'Farmer' => [33.3, 16.4],
            'Fisher' => [42.8, 16.4],
            'AEW' => [52.4, 16.4],
            'Individual Others' => [58.8, 16.4],
            'FCA' => [33.3, 17.65],
            'Cluster' => [42.8, 17.65],
            'LGU' => [52.4, 17.65],
            'School' => [58.8, 17.65],
            'Group Other' => [68.3, 17.65],
        ];
        foreach ($beneficiaryPositions as $category => $position) {
            if (in_array($category, $response->beneficiary_categories ?: [], true)) {
                $this->writeMark($position[0], $position[1]);
            }
        }
        if ($response->beneficiary_type === 'Individual' && in_array('Individual Others', $response->beneficiary_categories ?: [], true)) {
            $this->writeText($response->beneficiary_other, 65, 16.4, 7, 15);
        } elseif ($response->beneficiary_type === 'Group' && in_array('Group Other', $response->beneficiary_categories ?: [], true)) {
            $this->writeText($response->beneficiary_other, 73, 17.65, 7, 14);
        }

        $this->writeText($response->registration_id, 37, 22.3, 7, 25);
        $this->writeText($response->contact_number, 69, 22.3, 7, 25);
        $this->writeText($response->registered_group_name, 31, 24.6, 7, 64);
        $this->writeMarkedChoice($response->women_members_percentage, ['le_50' => [29.9, 26.8], 'gt_50' => [61.5, 26.8]]);
        $this->writeText($response->client_first_name, 20, 29.2, 7, 20);
        $this->writeText($response->client_middle_name, 39, 29.2, 7, 21);
        $this->writeText($response->client_last_name, 61, 29.2, 7, 18);
        $this->writeText($response->name_extension, 84, 29.2, 7, 11);
        $this->writeText($response->address_region, 19, 33.1, 7, 14);
        $this->writeText($response->address_province, 34, 33.1, 7, 17);
        $this->writeText($response->address_city_municipality, 51, 33.1, 7, 21);
        $this->writeText($response->address_barangay, 73, 33.1, 7, 14);
        $this->writeText($response->address_street_purok, 88, 33.1, 7, 10);
        $this->writeMarkedChoice($response->sex, ['M' => [19.2, 35.8], 'F' => [25.5, 35.8]]);
        if ($response->birthdate) {
            $this->writeText($response->birthdate->format('M'), 42.5, 36.1, 7, 4, true);
            $this->writeText($response->birthdate->format('d'), 49, 36.1, 7, 4, true);
            $this->writeText($response->birthdate->format('Y'), 55, 36.1, 7, 9, true);
        }
        foreach (["ARB" => 74.4, "IP's" => 80.9, 'PWD' => 87.1, "4P's" => 93.4] as $flag => $left) {
            if (in_array($flag, $response->client_flags ?: [], true)) {
                $this->writeMark($left, 35.8);
            }
        }

        $interventionPositions = [
            'Production Support' => 5.3,
            'Training' => 20.8,
            'Market Services' => 30.3,
            'Irrigation Services' => 43.1,
            'Equipment/Machinery/Facility' => 59.4,
            'Others' => 82.4,
        ];
        foreach ($interventionPositions as $intervention => $left) {
            if (in_array($intervention, $response->interventions ?: [], true)) {
                $this->writeMark($left, 40.7);
            }
        }
        if (in_array('Others', $response->interventions ?: [], true)) {
            $this->writeText($response->intervention_other, 87, 40.7, 7, 10);
        }
        $this->writeText($response->quantity, 14, 43.1, 7, 18);
        $this->writeText($response->intervention_details, 42, 43.1, 7, 54);

        $this->writeMarkedChoice($response->cc1, [
            1 => [8.4, 50.7],
            3 => [41.5, 50.7],
            2 => [8.4, 52.1],
            4 => [41.5, 52.1],
        ]);
        $this->writeMarkedChoice($response->cc2, [1 => [8.4, 55.1], 2 => [31.7, 55.1], 3 => [50.7, 55.1], 4 => [67.6, 55.1], 5 => [80.5, 55.1]]);
        $this->writeMarkedChoice($response->cc3, [1 => [8.4, 58], 2 => [29.7, 58], 3 => [49.2, 58], 4 => [65.2, 58]]);

        $ratingPositions = [
            'overall_rating' => 68.7,
            'sqd1' => 71.2,
            'sqd2' => 73.5,
            'sqd3' => 75.8,
            'sqd4' => 78.1,
            'sqd5' => 80.4,
            'sqd6' => 82.7,
            'sqd7' => 85,
            'sqd8' => 87.3,
            'tdd1' => 89.8,
        ];
        foreach ($ratingPositions as $field => $top) {
            $rating = (int) $response->$field;
            if ($rating >= 1 && $rating <= 5) {
                $this->writeMark(54.8 + (($rating - 1) * 9.4), $top);
            }
        }

        $this->writeSuggestion($response->suggestions);

        return $this->content . "Q\n";
    }

    private function writeMarkedChoice($selected, array $positions)
    {
        if (isset($positions[$selected])) {
            $this->writeMark($positions[$selected][0], $positions[$selected][1]);
        }
    }

    private function writeMark($leftPercent, $topPercent)
    {
        list($x, $y) = $this->point($leftPercent, $topPercent);
        $this->content .= sprintf(
            "q 1.2 w %.3f %.3f m %.3f %.3f l %.3f %.3f l S Q\n",
            $x - 3.2,
            $y - 0.6,
            $x - 0.8,
            $y - 3.2,
            $x + 4.1,
            $y + 3.2
        );
    }

    private function writeText($text, $leftPercent, $topPercent, $size, $widthPercent, $center = false)
    {
        if ($text === null || $text === '') {
            return;
        }

        $text = str_replace(["\r", "\n"], ' ', (string) $text);
        list($size, $horizontalScale) = $this->fitText($text, $widthPercent, $size);

        $font = $this->fontFor($text);
        $encoded = $this->encodeText($text, $font);
        $x = $this->pageOffsetX + ($this->pageWidth * $leftPercent / 100);
        if ($center) {
            $estimatedWidth = $this->estimatedTextWidth($text, $size) * $horizontalScale / 100;
            $x -= min($estimatedWidth / 2, $this->pageWidth * $widthPercent / 200);
        }
        $y = $this->pageOffsetY + $this->pageHeight * (1 - $topPercent / 100) - ($size * 0.35);
        $this->content .= sprintf(
            "BT /%s %.2F Tf %.2F Tz 1 0 0 1 %.3f %.3f Tm <%s> Tj ET\n",
            $font,
            $size,
            $horizontalScale,
            $x,
            $y,
            $encoded
        );
    }

    private function fitText($text, $widthPercent, $fontSize)
    {
        $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) {
            throw new RuntimeException('A CSM response contains invalid text encoding.');
        }
        $availableWidth = $this->pageWidth * $widthPercent / 100;
        $fontSize = (float) $fontSize;
        $estimatedWidth = $this->estimatedTextWidth($text, $fontSize);

        while ($estimatedWidth > $availableWidth && $fontSize > 5) {
            $fontSize = max(5, $fontSize - 0.25);
            $estimatedWidth = $this->estimatedTextWidth($text, $fontSize);
        }

        $horizontalScale = $estimatedWidth > $availableWidth
            ? max(10, ($availableWidth / $estimatedWidth) * 100)
            : 100;

        return [$fontSize, $horizontalScale];
    }

    private function estimatedTextWidth($text, $fontSize)
    {
        $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) {
            throw new RuntimeException('A CSM response contains invalid text encoding.');
        }

        return count($characters) * $fontSize * 0.6;
    }

    private function fontFor($text)
    {
        foreach (['F19', 'F18', 'F20', 'F21', 'F22'] as $font) {
            if (empty($this->fontMaps[$font])) {
                continue;
            }
            $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
            $allPresent = true;
            foreach ($characters as $character) {
                $codepoint = $this->codepoint($character);
                if (!isset($this->fontMaps[$font][$codepoint])) {
                    $allPresent = false;
                    break;
                }
            }
            if ($allPresent) {
                return $font;
            }
        }

        return 'F23';
    }

    private function encodeText($text, $font)
    {
        if ($font !== 'F23') {
            $encoded = '';
            foreach (preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) as $character) {
                $encoded .= $this->fontMaps[$font][$this->codepoint($character)];
            }

            return $encoded;
        }

        $windowsText = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($windowsText === false) {
            throw new RuntimeException('A CSM response could not be converted to printable text.');
        }

        return strtoupper(bin2hex($windowsText));
    }

    private function codepoint($character)
    {
        $utf32 = iconv('UTF-8', 'UCS-4BE', $character);
        if ($utf32 === false || strlen($utf32) !== 4) {
            throw new RuntimeException('A CSM response contains a character that cannot be printed.');
        }
        $codepoint = unpack('N', $utf32);

        return $codepoint[1];
    }

    private function writeSuggestion($suggestions)
    {
        if (!$suggestions) {
            return;
        }

        $lines = explode("\n", wordwrap(str_replace(["\r", "\n"], ' ', $suggestions), 130, "\n", true));
        foreach (array_slice($lines, 0, 4) as $index => $line) {
            $this->writeText($line, 2.4, 94.2 + ($index * 0.8), 7, 94);
        }
    }

    private function point($leftPercent, $topPercent)
    {
        return [
            $this->pageOffsetX + ($this->pageWidth * $leftPercent / 100),
            $this->pageOffsetY + ($this->pageHeight * (1 - $topPercent / 100)),
        ];
    }
}
