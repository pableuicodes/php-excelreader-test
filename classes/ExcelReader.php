<?php
class ExcelReader {

    /**
     * Reads Excel .xlsx file (no external libraries).
     * Converts Excel date serials to Y-m-d.
     */
    public function readExcel($filePath) {
        if (!extension_loaded('zip')) {
            throw new Exception('PHP Zip extension not enabled.');
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) === TRUE) {
            // Read shared strings (for text values)
            $sharedStrings = [];
            if (($index = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                $xml = simplexml_load_string($zip->getFromIndex($index));
                foreach ($xml->si as $si) {
                    $t = '';
                    if (isset($si->t)) $t = (string)$si->t;
                    elseif (isset($si->r)) {
                        foreach ($si->r as $run) $t .= (string)$run->t;
                    }
                    $sharedStrings[] = $t;
                }
            }

            // Get sheet1.xml content
            if (($sheetIndex = $zip->locateName('xl/worksheets/sheet1.xml')) === false) {
                throw new Exception('Cannot find sheet1.xml in Excel file.');
            }

            $sheetXML = simplexml_load_string($zip->getFromIndex($sheetIndex));
            $rows = [];

            foreach ($sheetXML->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $cell) {
                    $value = (string)$cell->v;
                    $type = (string)$cell['t'];

                    if ($type === 's') {
                        // Shared string lookup
                        $value = isset($sharedStrings[(int)$value]) ? $sharedStrings[(int)$value] : $value;
                    } elseif ($value !== '') {
                        // Try to detect Excel date serials
                        if ($this->isLikelyExcelDate($value, $cell)) {
                            $value = $this->convertExcelSerialToDate($value);
                        }
                    }

                    $cells[] = trim($value);
                }

                $rows[] = $cells;
            }

            $zip->close();
            return $rows;

        } else {
            throw new Exception("Cannot open Excel file: $filePath");
        }
    }

    /**
     * Detects whether a numeric cell value might be an Excel date serial.
     */
    private function isLikelyExcelDate($value, $cell) {
        if (!is_numeric($value)) return false;
        $v = (float)$value;
        // Excel date serial numbers are roughly between these ranges
        return ($v > 25000 && $v < 60000); // ~dates between 1900–2070
    }

    /**
     * Converts Excel serial date number to Y-m-d.
     */
    private function convertExcelSerialToDate($serial) {
        // Excel serial 1 = 1900-01-01
        // Adjust by 25569 days (difference between 1900-01-01 and 1970-01-01)
        $unixTimestamp = ((float)$serial - 25569) * 86400;
        return gmdate("Y-m-d", $unixTimestamp);
    }
}
?>
