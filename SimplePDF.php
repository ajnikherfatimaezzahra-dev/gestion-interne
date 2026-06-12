<?php
/**
 * SimplePDF - Simple PDF Generator with text and tables
 */
class SimplePDF {
    private $pages = [];
    private $currentPage = [];
    private $currentY = 20;
    private $pageHeight = 277;
    private $pageWidth = 190;
    private $margin = 10;

    public function __construct() {
        $this->addPage();
    }

    private function addPage() {
        if (!empty($this->currentPage)) {
            $this->pages[] = $this->currentPage;
        }
        $this->currentPage = [];
        $this->currentY = $this->margin;
    }

    public function addTitle($text, $fontSize = 16) {
        $this->addText($text, $fontSize, true);
        $this->currentY += 3;
    }

    public function addText($text, $fontSize = 10, $bold = false) {
        if ($this->currentY + 5 > $this->pageHeight - $this->margin) {
            $this->addPage();
        }

        $this->currentPage[] = [
            'type' => 'text',
            'text' => $text,
            'size' => $fontSize,
            'bold' => $bold,
            'y' => $this->currentY
        ];
        $this->currentY += 5;
    }

    public function addTable($headers, $rows) {
        if (empty($rows)) return;

        $numCols = count($headers);
        $colWidth = ($this->pageWidth - 2 * $this->margin) / $numCols;
        $cellHeight = 5;
        $headerHeight = 7;

        if ($this->currentY + $headerHeight > $this->pageHeight - $this->margin) {
            $this->addPage();
        }

        $this->currentPage[] = [
            'type' => 'table_header',
            'headers' => $headers,
            'colWidth' => $colWidth,
            'y' => $this->currentY,
            'height' => $headerHeight
        ];
        $this->currentY += $headerHeight;

        foreach ($rows as $row) {
            if ($this->currentY + $cellHeight > $this->pageHeight - $this->margin) {
                $this->addPage();
                $this->currentPage[] = [
                    'type' => 'table_header',
                    'headers' => $headers,
                    'colWidth' => $colWidth,
                    'y' => $this->currentY,
                    'height' => $headerHeight
                ];
                $this->currentY += $headerHeight;
            }

            $this->currentPage[] = [
                'type' => 'table_row',
                'cells' => $row,
                'colWidth' => $colWidth,
                'y' => $this->currentY,
                'height' => $cellHeight
            ];
            $this->currentY += $cellHeight;
        }
    }

    public function output() {
        if (!empty($this->currentPage)) {
            $this->pages[] = $this->currentPage;
        }

        return $this->generatePdf();
    }

    private function generatePdf() {
        $pdf = "%PDF-1.4\n%âãÏÓ\n";
        $objects = [];

        $objects[1] = "1 0 obj\n<</Type/Catalog/Pages 2 0 R>>\nendobj\n";

        $kids = '';
        for ($i = 0; $i < count($this->pages); $i++) {
            $kids .= (3 + $i) . " 0 R ";
        }
        $objects[2] = "2 0 obj\n<</Type/Pages/Kids[" . trim($kids) . "]/Count " . count($this->pages) . ">>\nendobj\n";

        $objNum = 3;
        $contentObjNum = 3 + count($this->pages);

        for ($p = 0; $p < count($this->pages); $p++) {
            $objects[$objNum] = $objNum . " 0 obj\n<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents " . ($contentObjNum + $p) . " 0 R/Resources<</Font<</F1 " . ($contentObjNum + count($this->pages)) . " 0 R>>>>\nendobj\n";
            $objNum++;
        }

        for ($p = 0; $p < count($this->pages); $p++) {
            $content = $this->renderPage($this->pages[$p]);
            $objects[$contentObjNum + $p] = ($contentObjNum + $p) . " 0 obj\n<</Length " . strlen($content) . ">>\nstream\n" . $content . "\nendstream\nendobj\n";
        }

        $fontObjNum = $contentObjNum + count($this->pages);
        $objects[$fontObjNum] = $fontObjNum . " 0 obj\n<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>\nendobj\n";

        $offsets = [0];
        $pdfContent = $pdf;

        foreach ($objects as $i => $obj) {
            $offsets[$i] = strlen($pdfContent);
            $pdfContent .= $obj;
        }

        $xrefOffset = strlen($pdfContent);
        $pdfContent .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdfContent .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdfContent .= str_pad($offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }

        $pdfContent .= "trailer\n<</Size " . (count($objects) + 1) . "/Root 1 0 R>>\nstartxref\n" . $xrefOffset . "\n%%EOF";

        return $pdfContent;
    }

    private function renderPage($page) {
        $stream = "BT\n/F1 10 Tf\n";

        foreach ($page as $element) {
            if ($element['type'] === 'text') {
                $fontSize = $element['size'];
                $y = $this->mmToPoints($element['y']);
                $text = $this->escapePdfString($element['text']);
                $stream .= "50 " . (842 - $y) . " Td\n/" . $fontSize . " Tf\n(" . $text . ") Tj\n";

            } elseif ($element['type'] === 'table_header') {
                $stream .= $this->renderTableRow(
                    $element['headers'],
                    $element['y'],
                    $element['colWidth'],
                    $element['height'],
                    true
                );

            } elseif ($element['type'] === 'table_row') {
                $stream .= $this->renderTableRow(
                    $element['cells'],
                    $element['y'],
                    $element['colWidth'],
                    $element['height'],
                    false
                );
            }
        }

        $stream .= "ET\n";
        return $stream;
    }

    private function renderTableRow($cells, $y, $colWidth, $height, $isHeader = false) {
        $stream = "";
        $x = $this->mmToPoints($this->margin);
        $yPoints = 842 - $this->mmToPoints($y + $height);
        $colWidthPt = $this->mmToPoints($colWidth);
        $heightPt = $this->mmToPoints($height);
        $fontSize = $isHeader ? 9 : 8;

        $stream .= "0 0 0 RG\n0.5 w\n";
        foreach ($cells as $cell) {
            $stream .= $x . " " . $yPoints . " " . $colWidthPt . " " . $heightPt . " re\nS\n";
            $stream .= ($x + 2) . " " . ($yPoints + $heightPt - 2) . " Td\n";
            $stream .= "/" . $fontSize . " Tf\n";
            $text = $this->escapePdfString(substr((string)$cell, 0, 20));
            $stream .= "(" . $text . ") Tj\n";
            $x += $colWidthPt;
        }

        return $stream;
    }

    private function mmToPoints($mm) {
        return round($mm * 2.834645669, 2);
    }

    private function escapePdfString($str) {
        $str = str_replace('\\', '\\\\', $str);
        $str = str_replace('(', '\\(', $str);
        $str = str_replace(')', '\\)', $str);
        return $str;
    }
}
