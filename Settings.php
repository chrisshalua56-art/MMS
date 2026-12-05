<?php

namespace Core;

class Settings {
    private static ?array $cache = null;

    public static function all(): array {
        if (self::$cache !== null) {
            return self::$cache;
        }
        try {
            $db = Database::getInstance();
            $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
            self::$cache = [];
            foreach ($rows as $row) {
                self::$cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (\Throwable $e) {
            self::$cache = [];
        }
        return self::$cache;
    }

    public static function get(string $key, $default = null) {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function getBool(string $key, bool $default = false): bool {
        $val = self::get($key, null);
        if ($val === null) {
            return $default;
        }
        return in_array(strtolower((string)$val), ['1', 'true', 'yes', 'on'], true);
    }

    public static function getFloat(string $key, float $default = 0.0): float {
        $val = self::get($key, null);
        return ($val !== null && is_numeric($val)) ? (float)$val : $default;
    }

    public static function clearCache(): void {
        self::$cache = null;
    }
}

