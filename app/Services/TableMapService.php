<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Table;

class TableMapService
{
    public const SETTING_KEY = 'table_distribution_map';

    public static function settingKeyForSection(string $section): string
    {
        if ($section === '' || $section === 'صالة الحفلات') {
            return self::SETTING_KEY;
        }
        return self::SETTING_KEY . '_' . md5($section);
    }

    public static function getSections(): array
    {
        $excluded = ['طلبات الموظفين', 'الادارة'];
        $fromSections = \App\Models\Section::orderBy('id')
            ->whereNotIn('name', $excluded)
            ->pluck('name')
            ->toArray();

        $fromTables = Table::select('section')
            ->whereNotNull('section')
            ->where('section', '!=', '')
            ->whereNotIn('section', $excluded)
            ->distinct()
            ->pluck('section')
            ->toArray();

        $merged = array_values(array_unique(array_merge($fromSections, $fromTables)));
        if (empty($merged)) {
            return ['صالة الحفلات'];
        }
        return $merged;
    }

    public static function getLayout(string $section = 'صالة الحفلات'): array
    {
        $key = self::settingKeyForSection($section);
        $raw = Setting::where('key', $key)->value('value');
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['tables']) && isset($decoded['chairs'])) {
                return [
                    'canvas' => $decoded['canvas'] ?? self::defaultCanvas(count($decoded['tables'])),
                    'stage' => $decoded['stage'] ?? self::defaultStage(),
                    'tables' => array_values($decoded['tables']),
                    'chairs' => array_values($decoded['chairs']),
                    'lines' => array_values($decoded['lines'] ?? []),
                ];
            }
        }

        return self::buildLayoutFromDatabase($section);
    }

    public static function saveLayout(array $layout, string $section = 'صالة الحفلات'): void
    {
        $tables = array_values(array_map(function ($t) {
            return [
                'id' => (string) ($t['id'] ?? uniqid('t_')),
                'table_id' => isset($t['table_id']) && $t['table_id'] !== '' ? (int) $t['table_id'] : null,
                'label' => (string) ($t['label'] ?? ''),
                'x' => (float) ($t['x'] ?? 900),
                'y' => (float) ($t['y'] ?? 400),
            ];
        }, $layout['tables'] ?? []));

        $chairs = array_values(array_map(function ($c) {
            return [
                'id' => (string) ($c['id'] ?? uniqid('c_')),
                'chair_id' => isset($c['chair_id']) && $c['chair_id'] !== '' ? (int) $c['chair_id'] : null,
                'table_id' => isset($c['table_id']) && $c['table_id'] !== '' ? (int) $c['table_id'] : null,
                'label' => (string) ($c['label'] ?? ''),
                'x' => (float) ($c['x'] ?? 900),
                'y' => (float) ($c['y'] ?? 470),
                'rotation' => (float) ($c['rotation'] ?? 0),
            ];
        }, $layout['chairs'] ?? []));

        $lines = array_values(array_map(function ($l) {
            return [
                'id' => (string) ($l['id'] ?? uniqid('l_')),
                'x1' => (float) ($l['x1'] ?? 0),
                'y1' => (float) ($l['y1'] ?? 0),
                'x2' => (float) ($l['x2'] ?? 100),
                'y2' => (float) ($l['y2'] ?? 100),
                'color' => (string) ($l['color'] ?? '#d4af37'),
                'width' => (float) ($l['width'] ?? 2),
            ];
        }, $layout['lines'] ?? []));

        $maxY = 1550;
        foreach ($tables as $t) {
            if ($t['y'] + 160 > $maxY) {
                $maxY = (int) ceil($t['y'] + 160);
            }
        }
        foreach ($chairs as $c) {
            if ($c['y'] + 90 > $maxY) {
                $maxY = (int) ceil($c['y'] + 90);
            }
        }

        $clean = [
            'canvas' => [
                'width' => (int) ($layout['canvas']['width'] ?? 1800),
                'height' => max((int) ($layout['canvas']['height'] ?? 1550), $maxY),
            ],
            'stage' => [
                'label' => (string) ($layout['stage']['label'] ?? 'المسرح'),
                'x' => (float) ($layout['stage']['x'] ?? 450),
                'y' => (float) ($layout['stage']['y'] ?? 110),
                'width' => (float) ($layout['stage']['width'] ?? 900),
                'height' => (float) ($layout['stage']['height'] ?? 110),
                'rotation' => (float) ($layout['stage']['rotation'] ?? 0),
            ],
            'tables' => $tables,
            'chairs' => $chairs,
            'lines' => $lines,
        ];

        Setting::updateOrCreate(
            ['key' => self::settingKeyForSection($section)],
            ['value' => json_encode($clean, JSON_UNESCAPED_UNICODE)]
        );
    }

    public static function defaultCanvas(int $tableCount = 50): array
    {
        $cols = 7;
        $rows = max(4, (int) ceil($tableCount / $cols));
        $height = max(1450, 320 + ($rows * 195) + 80);

        return [
            'width' => 1800,
            'height' => $height,
        ];
    }

    public static function defaultStage(): array
    {
        return [
            'label' => 'المسرح',
            'x' => 450,
            'y' => 110,
            'width' => 900,
            'height' => 110,
            'rotation' => 0,
        ];
    }

    /**
     * Build a spacious, organized hall layout from all tables & chairs in the database.
     */
    public static function buildLayoutFromDatabase(string $section = 'صالة الحفلات'): array
    {
        $query = Table::with(['chairs' => function ($q) {
            $q->orderBy('number');
        }]);

        if ($section !== '') {
            $query->where('section', $section);
        } else {
            $query->whereNotIn('section', ['طلبات الموظفين', 'الادارة']);
        }

        $dbTables = $query->get()->sortBy(function ($t) {
            return is_numeric($t->number) ? (int) $t->number : 999999;
        })->values();

        if ($dbTables->isEmpty()) {
            return [
                'canvas' => ['width' => 1800, 'height' => 1100],
                'stage' => self::defaultStage(),
                'tables' => [],
                'chairs' => [],
            ];
        }

        $cols = 7;
        $startX = 180;
        $colSpacing = 240;
        $startY = 330;
        $rowSpacing = 195;

        $tables = [];
        $chairs = [];

        foreach ($dbTables as $index => $table) {
            $row = intdiv($index, $cols);
            $col = $index % $cols;
            // Right-to-left ordering so Table 1 starts on the right side of the hall!
            $tx = 1800 - ($startX + ($col * $colSpacing));
            $ty = $startY + ($row * $rowSpacing);

            $tables[] = [
                'id' => 'db_t_' . $table->id,
                'table_id' => $table->id,
                'label' => (string) $table->number,
                'x' => $tx,
                'y' => $ty,
            ];

            $tableChairs = $table->chairs->values();
            $chairCount = $tableChairs->count();

            foreach ($tableChairs as $cIdx => $chair) {
                $chairLabel = $table->number . '-' . $chair->number;
                // Position chairs neatly around the table
                if ($chairCount === 3) {
                    if ($cIdx === 0) {
                        $cx = $tx + 68;
                        $cy = $ty + 28;
                        $rot = 45;
                    } elseif ($cIdx === 1) {
                        $cx = $tx;
                        $cy = $ty + 70;
                        $rot = 0;
                    } else {
                        $cx = $tx - 68;
                        $cy = $ty + 28;
                        $rot = -45;
                    }
                } elseif ($chairCount === 2) {
                    $cx = $cIdx === 0 ? $tx + 36 : $tx - 36;
                    $cy = $ty + 68;
                    $rot = 0;
                } elseif ($chairCount === 4) {
                    $offsets = [
                        [68, 0, 90],
                        [34, 68, 0],
                        [-34, 68, 0],
                        [-68, 0, -90],
                    ];
                    $cx = $tx + $offsets[$cIdx][0];
                    $cy = $ty + $offsets[$cIdx][1];
                    $rot = $offsets[$cIdx][2];
                } else {
                    $angle = ($chairCount > 0) ? (($cIdx / $chairCount) * M_PI) : 0;
                    $cx = round($tx + cos($angle) * 68);
                    $cy = round($ty + sin($angle) * 68);
                    $rot = 0;
                }

                $chairs[] = [
                    'id' => 'db_c_' . $chair->id,
                    'chair_id' => $chair->id,
                    'table_id' => $table->id,
                    'label' => $chairLabel,
                    'x' => $cx,
                    'y' => $cy,
                    'rotation' => $rot,
                ];
            }
        }

        return [
            'canvas' => self::defaultCanvas($dbTables->count()),
            'stage' => self::defaultStage(),
            'tables' => $tables,
            'chairs' => $chairs,
            'lines' => $lines,
        ];
    }

    public static function getFallbackLayout(): array
    {
        return [
            'canvas' => ['width' => 1800, 'height' => 1450],
            'stage' => self::defaultStage(),
            'tables' => [
                ['id' => 't_1', 'table_id' => null, 'label' => '1', 'x' => 1500, 'y' => 350],
                ['id' => 't_2', 'table_id' => null, 'label' => '2', 'x' => 1200, 'y' => 350],
                ['id' => 't_3', 'table_id' => null, 'label' => '3', 'x' => 900, 'y' => 350],
                ['id' => 't_4', 'table_id' => null, 'label' => '4', 'x' => 600, 'y' => 350],
            ],
            'chairs' => [
                ['id' => 'c_1_1', 'chair_id' => null, 'table_id' => null, 'label' => '1-1', 'x' => 1568, 'y' => 378, 'rotation' => 45],
                ['id' => 'c_1_2', 'chair_id' => null, 'table_id' => null, 'label' => '1-2', 'x' => 1500, 'y' => 420, 'rotation' => 0],
                ['id' => 'c_1_3', 'chair_id' => null, 'table_id' => null, 'label' => '1-3', 'x' => 1432, 'y' => 378, 'rotation' => -45],
            ],
        ];
    }

    /**
     * Compute live chair statuses, table statuses, and summary counts for the map.
     */
    public static function computeStatusesAndCounts(array $layout, string $date, ?int $eventId = null, string $viewerPhone = ''): array
    {
        $isToday = $date === now()->toDateString();

        $occupiedChairIds = $isToday
            ? \App\Models\Chair::where('status', '!=', 'empty')->pluck('id')->flip()->toArray()
            : [];

        $activeOrdersByChair = $isToday
            ? \App\Models\Order::whereIn('status', ['pending', 'prep', 'ready'])
                ->whereNotNull('chair_id')
                ->orderByDesc('id')
                ->get()
                ->keyBy('chair_id')
            : collect();

        $bookings = \App\Models\EventBooking::where('status', '!=', 'rejected')
            ->where(function ($q) use ($date, $eventId) {
                $q->whereDate('booking_date', $date);
                if ($eventId) {
                    $q->orWhere('event_id', $eventId);
                }
            })
            ->get();

        $bookedByChairId = [];
        $bookedByTableChair = [];
        $bookedWholeTableIds = [];
        $bookingInfoByChairId = [];
        $bookingInfoByTableChair = [];
        $bookingInfoByTableId = [];
        $bookingInfoByTableNumber = [];

        foreach ($bookings as $b) {
            $isMine = $viewerPhone !== '' && $b->customer_phone === $viewerPhone;
            $tag = $isMine ? 'mine' : 'booked';
            $info = [
                'id' => $b->id,
                'customer_name' => $b->customer_name,
                'customer_phone' => $b->customer_phone,
                'chair_label' => ($b->table_number ? $b->table_number . '-' : '') . ($b->chair_number ?? ''),
                'gender' => $b->gender,
                'admin_notes' => $b->admin_notes,
            ];
            if ($b->table_id) {
                $bookingInfoByTableId[(int) $b->table_id][] = $info;
            }
            if ($b->table_number) {
                $bookingInfoByTableNumber[(string) $b->table_number][] = $info;
            }
            if ($b->chair_id) {
                $bookedByChairId[(int) $b->chair_id] = $tag;
                $bookingInfoByChairId[(int) $b->chair_id] = $info;
            } elseif ($b->table_id && !$b->chair_number) {
                $bookedWholeTableIds[(int) $b->table_id] = $tag;
            }
            if ($b->table_number && $b->chair_number) {
                $tcKey = $b->table_number . '-' . $b->chair_number;
                $bookedByTableChair[$tcKey] = $tag;
                $bookingInfoByTableChair[$tcKey] = $info;
            }
        }

        $chairStatuses = [];
        $chairBookings = [];
        $availableChairs = 0;
        $bookedChairs = 0;

        foreach ($layout['chairs'] ?? [] as $c) {
            $cid = isset($c['chair_id']) ? (int) $c['chair_id'] : null;
            $tid = isset($c['table_id']) ? (int) $c['table_id'] : null;
            $lbl = (string) ($c['label'] ?? '');

            if ($cid && isset($bookedByChairId[$cid])) {
                $status = $bookedByChairId[$cid];
                $chairBookings[$c['id']] = $bookingInfoByChairId[$cid] ?? null;
            } elseif ($lbl !== '' && isset($bookedByTableChair[$lbl])) {
                $status = $bookedByTableChair[$lbl];
                $chairBookings[$c['id']] = $bookingInfoByTableChair[$lbl] ?? null;
            } elseif ($tid && isset($bookedWholeTableIds[$tid])) {
                $status = $bookedWholeTableIds[$tid];
                $chairBookings[$c['id']] = $bookingInfoByTableId[$tid][0] ?? null;
            } elseif ($cid && isset($occupiedChairIds[$cid])) {
                $status = 'booked';
                $ord = $activeOrdersByChair->get($cid);
                $chairBookings[$c['id']] = [
                    'id' => null,
                    'chair_id' => $cid,
                    'table_id' => $tid,
                    'customer_name' => $ord?->guest_name ?: 'كرسي مشغول (طلب حالي)',
                    'customer_phone' => '',
                    'chair_label' => $lbl,
                    'gender' => 'male',
                    'admin_notes' => $ord ? ('طلب: ' . $ord->shisha_type) : 'مشغول حالياً في الصالة',
                    'is_live_occupied' => true,
                ];
            } else {
                $status = 'available';
            }

            $chairStatuses[$c['id']] = $status;
            if ($status === 'available') {
                $availableChairs++;
            } else {
                $bookedChairs++;
            }
        }

        $availableTables = 0;
        $bookedTables = 0;
        $tableBookings = [];
        $tableStatuses = [];
        foreach ($layout['tables'] ?? [] as $t) {
            $tId = isset($t['table_id']) ? (int) $t['table_id'] : null;
            $tLabel = (string) ($t['label'] ?? '');

            $hasBookedChair = false;
            $hasAnyChair = false;
            foreach ($layout['chairs'] ?? [] as $c) {
                $belongs = ($tId && isset($c['table_id']) && (int) $c['table_id'] === $tId)
                    || ($tLabel !== '' && !empty($c['label']) && str_starts_with((string) $c['label'], $tLabel . '-'));
                if ($belongs) {
                    $hasAnyChair = true;
                    if (($chairStatuses[$c['id']] ?? 'available') !== 'available') {
                        $hasBookedChair = true;
                    }
                }
            }

            $tBookingsList = [];
            if ($tId && !empty($bookingInfoByTableId[$tId])) {
                $tBookingsList = $bookingInfoByTableId[$tId];
            } elseif ($tLabel !== '' && !empty($bookingInfoByTableNumber[$tLabel])) {
                $tBookingsList = $bookingInfoByTableNumber[$tLabel];
            }

            // Also include any live-occupied chairs on this table so clicking a red table always opens the modal
            $existingBookedChairLabels = array_filter(array_map(fn ($b) => $b['chair_label'] ?? '', $tBookingsList));
            foreach ($layout['chairs'] ?? [] as $c) {
                $belongs = ($tId && isset($c['table_id']) && (int) $c['table_id'] === $tId)
                    || ($tLabel !== '' && !empty($c['label']) && str_starts_with((string) $c['label'], $tLabel . '-'));
                if ($belongs && ($chairStatuses[$c['id']] ?? 'available') !== 'available') {
                    $cb = $chairBookings[$c['id']] ?? null;
                    if ($cb && !empty($cb['is_live_occupied']) && !in_array($cb['chair_label'] ?? '', $existingBookedChairLabels, true)) {
                        $tBookingsList[] = $cb;
                    }
                }
            }

            if (!empty($tBookingsList)) {
                $tableBookings[$t['id']] = $tBookingsList;
            }

            if (($tId && isset($bookedWholeTableIds[$tId])) || ($hasAnyChair && $hasBookedChair)) {
                $bookedTables++;
                $tableStatuses[$t['id']] = 'booked';
            } else {
                $availableTables++;
                $tableStatuses[$t['id']] = 'available';
            }
        }

        return [
            'chairStatuses' => $chairStatuses,
            'chairBookings' => $chairBookings,
            'tableStatuses' => $tableStatuses,
            'tableBookings' => $tableBookings,
            'counts' => [
                'available_tables' => $availableTables,
                'booked_tables' => $bookedTables,
                'available_chairs' => $availableChairs,
                'booked_chairs' => $bookedChairs,
                'total_tables' => count($layout['tables'] ?? []),
                'total_chairs' => count($layout['chairs'] ?? []),
            ],
        ];
    }
}
