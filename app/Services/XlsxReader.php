<?php

namespace App\Services;

use ZipArchive;

// Very small .xlsx reader (no extra packages). Returns ['Sheet name' => [rowNumber => [colIndex => value]]].
// Read only: it never changes the file.
class XlsxReader
{
    public static function read($path)
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Cannot open the file. Is it a real .xlsx file?');
        }

        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = simplexml_load_string($xml);
            foreach ($sx->si as $si) {
                $text = '';
                if (isset($si->t)) {
                    $text = (string) $si->t;
                } else {
                    foreach ($si->r as $r) {
                        $text .= (string) $r->t;
                    }
                }
                $shared[] = $text;
            }
        }

        $wb = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $rels = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));
        $targets = [];
        foreach ($rels->Relationship as $rel) {
            $targets[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $out = [];
        foreach ($wb->sheets->sheet as $sheet) {
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $target = ltrim($targets[$rid] ?? '', '/');
            $file = strpos($target, 'xl/') === 0 ? $target : 'xl/' . $target;
            $data = $zip->getFromName($file);
            $rows = [];

            if ($data !== false) {
                $sx = simplexml_load_string($data);
                foreach ($sx->sheetData->row as $row) {
                    $rn = (int) $row['r'];
                    foreach ($row->c as $c) {
                        $col = self::colIndex((string) $c['r']);
                        $t = (string) $c['t'];
                        if ($t === 's') {
                            $v = $shared[(int) $c->v] ?? '';
                        } elseif ($t === 'inlineStr') {
                            $v = (string) $c->is->t;
                        } elseif ($t === 'str' || $t === 'e') {
                            $v = (string) $c->v;
                        } elseif ($t === 'b') {
                            $v = (string) $c->v === '1' ? 'TRUE' : 'FALSE';
                        } else {
                            $raw = (string) $c->v;
                            $v = $raw === '' ? null : (is_numeric($raw) ? $raw + 0 : $raw);
                        }
                        if ($v !== null && $v !== '') {
                            $rows[$rn][$col] = $v;
                        }
                    }
                }
            }

            $out[(string) $sheet['name']] = $rows;
        }

        $zip->close();

        return $out;
    }

    private static function colIndex($ref)
    {
        preg_match('/^([A-Z]+)/', $ref, $m);
        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
