<?php

namespace App\Services;

use App\Models\Setting;

class TableMapService
{
    public const SETTING_KEY = 'table_distribution_map';

    public static function getLayout(): array
    {
        $raw = Setting::where('key', self::SETTING_KEY)->value('value');
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['tables']) && isset($decoded['chairs'])) {
                return [
                    'stage' => $decoded['stage'] ?? self::defaultStage(),
                    'tables' => array_values($decoded['tables']),
                    'chairs' => array_values($decoded['chairs']),
                ];
            }
        }

        return self::getDefaultLayout();
    }

    public static function saveLayout(array $layout): void
    {
        $clean = [
            'stage' => [
                'label' => (string) ($layout['stage']['label'] ?? 'المسرح'),
                'x' => (float) ($layout['stage']['x'] ?? 300),
                'y' => (float) ($layout['stage']['y'] ?? 155),
                'width' => (float) ($layout['stage']['width'] ?? 670),
                'height' => (float) ($layout['stage']['height'] ?? 115),
            ],
            'tables' => array_values(array_map(function ($t) {
                return [
                    'id' => (string) ($t['id'] ?? uniqid('t_')),
                    'label' => (string) ($t['label'] ?? ''),
                    'x' => (float) ($t['x'] ?? 600),
                    'y' => (float) ($t['y'] ?? 360),
                ];
            }, $layout['tables'] ?? [])),
            'chairs' => array_values(array_map(function ($c) {
                return [
                    'id' => (string) ($c['id'] ?? uniqid('c_')),
                    'label' => (string) ($c['label'] ?? ''),
                    'x' => (float) ($c['x'] ?? 600),
                    'y' => (float) ($c['y'] ?? 430),
                    'rotation' => (float) ($c['rotation'] ?? 0),
                ];
            }, $layout['chairs'] ?? [])),
        ];

        Setting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => json_encode($clean, JSON_UNESCAPED_UNICODE)]
        );
    }

    public static function defaultStage(): array
    {
        return [
            'label' => 'المسرح',
            'x' => 300,
            'y' => 155,
            'width' => 670,
            'height' => 115,
        ];
    }

    public static function getDefaultLayout(): array
    {
        return [
            'stage' => self::defaultStage(),
            'tables' => [
                ['id' => 't_4', 'label' => '4', 'x' => 145, 'y' => 375],
                ['id' => 't_3', 'label' => '3', 'x' => 395, 'y' => 375],
                ['id' => 't_2', 'label' => '2', 'x' => 670, 'y' => 365],
                ['id' => 't_1', 'label' => '1', 'x' => 870, 'y' => 375],
                // Lower row
                ['id' => 't_5', 'label' => '', 'x' => 155, 'y' => 545],
                ['id' => 't_6', 'label' => '', 'x' => 400, 'y' => 545],
                ['id' => 't_7', 'label' => '', 'x' => 665, 'y' => 545],
                ['id' => 't_8', 'label' => '', 'x' => 875, 'y' => 545],
                // Right column
                ['id' => 't_9', 'label' => '', 'x' => 1090, 'y' => 475],
                ['id' => 't_10', 'label' => '', 'x' => 1090, 'y' => 620],
            ],
            'chairs' => [
                // Table 4 chairs
                ['id' => 'c_4_2', 'label' => '4-2', 'x' => 112, 'y' => 448, 'rotation' => 0],
                ['id' => 'c_4_1', 'label' => '4-1', 'x' => 178, 'y' => 448, 'rotation' => 0],

                // Table 3 chairs
                ['id' => 'c_3_4', 'label' => '3-4', 'x' => 322, 'y' => 375, 'rotation' => -90],
                ['id' => 'c_3_2', 'label' => '3-2', 'x' => 468, 'y' => 375, 'rotation' => 90],
                ['id' => 'c_3_3', 'label' => '3-3', 'x' => 362, 'y' => 448, 'rotation' => 0],
                ['id' => 'c_3_1', 'label' => '3-1', 'x' => 428, 'y' => 448, 'rotation' => 0],

                // Table 2 chairs
                ['id' => 'c_2_2', 'label' => '2-2', 'x' => 605, 'y' => 415, 'rotation' => -38],
                ['id' => 'c_2_1', 'label' => '2-1', 'x' => 702, 'y' => 432, 'rotation' => 32],

                // Table 1 chairs
                ['id' => 'c_1_3', 'label' => '1-3', 'x' => 792, 'y' => 418, 'rotation' => -40],
                ['id' => 'c_1_2', 'label' => '1-2', 'x' => 870, 'y' => 448, 'rotation' => 0],
                ['id' => 'c_1_1', 'label' => '1-1', 'x' => 948, 'y' => 415, 'rotation' => 42],

                // Lower row chairs
                ['id' => 'c_5_1', 'label' => '', 'x' => 122, 'y' => 625, 'rotation' => 0],
                ['id' => 'c_5_2', 'label' => '', 'x' => 188, 'y' => 625, 'rotation' => 0],

                ['id' => 'c_6_1', 'label' => '', 'x' => 300, 'y' => 625, 'rotation' => 0],
                ['id' => 'c_6_2', 'label' => '', 'x' => 367, 'y' => 625, 'rotation' => 0],
                ['id' => 'c_6_3', 'label' => '', 'x' => 434, 'y' => 625, 'rotation' => 0],
                ['id' => 'c_6_4', 'label' => '', 'x' => 501, 'y' => 625, 'rotation' => 0],

                ['id' => 'c_7_1', 'label' => '', 'x' => 632, 'y' => 625, 'rotation' => 0],
                ['id' => 'c_7_2', 'label' => '', 'x' => 698, 'y' => 625, 'rotation' => 0],

                ['id' => 'c_8_1', 'label' => '', 'x' => 808, 'y' => 625, 'rotation' => 0],
                ['id' => 'c_8_2', 'label' => '', 'x' => 875, 'y' => 625, 'rotation' => 0],
                ['id' => 'c_8_3', 'label' => '', 'x' => 942, 'y' => 625, 'rotation' => 0],

                // Right column chairs
                ['id' => 'c_9_1', 'label' => '', 'x' => 1162, 'y' => 442, 'rotation' => -90],
                ['id' => 'c_9_2', 'label' => '', 'x' => 1162, 'y' => 508, 'rotation' => -90],
                ['id' => 'c_10_1', 'label' => '', 'x' => 1162, 'y' => 587, 'rotation' => -90],
                ['id' => 'c_10_2', 'label' => '', 'x' => 1162, 'y' => 653, 'rotation' => -90],
            ],
        ];
    }
}
