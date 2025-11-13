<?php
class TempStorage {
    public static function saveData($data) {
        $_SESSION['excel_data'] = $data;
    }

    public static function getData() {
        return $_SESSION['excel_data'] ?? [];
    }

    public static function clearData() {
        unset($_SESSION['excel_data']);
    }
}
