<?php
class Xlsx
{
    private static function col($ref)
    {
        preg_match('/^([A-Z]+)/', $ref, $m);
        $n = 0;
        foreach (str_split($m[1]) as $ch) { $n = $n * 26 + (ord($ch) - 64); }
        return $n - 1;
    }

    private static function xml($zip, $name)
    {
        $s = $zip->getFromName($name);
        if ($s === false) { return null; }
        $x = @simplexml_load_string($s);
        return $x ?: null;
    }

    /** Lit un classeur. Renvoie [nom_feuille => [ligne(1..n) => [colonne(0..n) => ['v'=>valeur,'fill'=>'RRGGBB'|null]]]] */
    public static function read($path)
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) { throw new RuntimeException('Fichier Excel illisible'); }
        $ss = [];
        $x = self::xml($zip, 'xl/sharedStrings.xml');
        if ($x) {
            foreach ($x->si as $si) {
                $t = '';
                if (isset($si->t)) { $t = (string)$si->t; }
                else { foreach ($si->r as $r) { $t .= (string)$r->t; } }
                $ss[] = $t;
            }
        }
        $fills = [];
        $xfFill = [];
        $st = self::xml($zip, 'xl/styles.xml');
        if ($st) {
            if (isset($st->fills->fill)) {
                foreach ($st->fills->fill as $f) {
                    $rgb = null;
                    if (isset($f->patternFill->fgColor)) { $a = $f->patternFill->fgColor->attributes(); if (isset($a['rgb'])) { $rgb = strtoupper(substr((string)$a['rgb'], -6)); } }
                    $fills[] = $rgb;
                }
            }
            if (isset($st->cellXfs->xf)) { foreach ($st->cellXfs->xf as $xf) { $a = $xf->attributes(); $xfFill[] = isset($a['fillId']) ? (int)$a['fillId'] : 0; } }
        }
        $wb = self::xml($zip, 'xl/workbook.xml');
        $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
        $relMap = [];
        if ($rels) { foreach ($rels->Relationship as $r) { $a = $r->attributes(); $relMap[(string)$a['Id']] = (string)$a['Target']; } }
        $out = [];
        if (!$wb) { return $out; }
        foreach ($wb->sheets->sheet as $sh) {
            $name = (string)$sh['name'];
            $rid = (string)$sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $target = $relMap[$rid] ?? null;
            if (!$target) { continue; }
            $file = 'xl/' . ltrim(preg_replace('#^/?xl/#', '', $target), '/');
            $sx = self::xml($zip, $file);
            if (!$sx) { continue; }
            $rows = [];
            foreach ($sx->sheetData->row as $row) {
                $rn = (int)$row['r'];
                $cells = [];
                foreach ($row->c as $c) {
                    $ci = self::col((string)$c['r']);
                    $t = (string)$c['t'];
                    $v = null;
                    if ($t === 's') { $v = $ss[(int)$c->v] ?? null; }
                    elseif ($t === 'inlineStr') { $v = (string)$c->is->t; }
                    elseif (isset($c->v)) { $v = (string)$c->v; }
                    $fill = null;
                    $s = isset($c['s']) ? (int)$c['s'] : 0;
                    if (isset($xfFill[$s], $fills[$xfFill[$s]])) { $fill = $fills[$xfFill[$s]]; }
                    $cells[$ci] = ['v' => $v, 'fill' => $fill];
                }
                $rows[$rn] = $cells;
            }
            $out[$name] = $rows;
        }
        $zip->close();
        return $out;
    }

    private static function colname($i)
    {
        $s = '';
        $i++;
        while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m) . $s; $i = intdiv($i - $m - 1, 26); }
        return $s;
    }

    /** Écrit un classeur simple : $sheets = [nom => [[ligne1...], ...]]. */
    public static function write($path, $sheets)
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { return false; }
        $ct = '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $wbs = '';
        $wrels = '';
        $i = 0;
        foreach ($sheets as $name => $rows) {
            $i++;
            $ct .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wbs .= '<sheet name="' . htmlspecialchars(mb_substr($name, 0, 31), ENT_XML1) . '" sheetId="' . $i . '" r:id="rId' . $i . '"/>';
            $wrels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
            $x = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
            foreach ($rows as $ri => $row) {
                $x .= '<row r="' . ($ri + 1) . '">';
                foreach (array_values($row) as $ci => $val) {
                    $ref = self::colname($ci) . ($ri + 1);
                    if (is_int($val) || is_float($val)) { $x .= '<c r="' . $ref . '"><v>' . $val . '</v></c>'; }
                    else { $x .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars((string)$val, ENT_XML1) . '</t></is></c>'; }
                }
                $x .= '</row>';
            }
            $x .= '</sheetData></worksheet>';
            $zip->addFromString('xl/worksheets/sheet' . $i . '.xml', $x);
        }
        $ct .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $ct);
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $wbs . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $wrels . '</Relationships>');
        $zip->close();
        return true;
    }
}
