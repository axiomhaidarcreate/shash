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
                $layout = [
                    'canvas' => $decoded['canvas'] ?? self::defaultCanvas(count($decoded['tables'])),
                    'stage' => $decoded['stage'] ?? self::defaultStage(),
                    'tables' => array_values($decoded['tables']),
                    'chairs' => array_values($decoded['chairs']),
                    'lines' => array_values($decoded['lines'] ?? []),
                    'shapes' => array_values($decoded['shapes'] ?? []),
                ];

                return self::deduplicateAndSyncLayout($layout, $section);
            }
        }

        return self::buildLayoutFromDatabase($section);
    }

    /**
     * Deduplicate chairs and ensure all DB tables/chairs in this section appear on the map.
     */
    public static function deduplicateAndSyncLayout(array $layout, string $section = 'صالة الحفلات'): array
    {
        $tables = array_values($layout['tables'] ?? []);
        $rawChairs = array_values($layout['chairs'] ?? []);

        // 1. Deduplicate chairs by chair_id or (table_id/label)
        $chairs = [];
        $seenChairIds = [];
        $seenChairKeys = [];
        foreach ($rawChairs as $c) {
            $cid = isset($c['chair_id']) && $c['chair_id'] !== '' ? (int) $c['chair_id'] : null;
            $tid = isset($c['table_id']) && $c['table_id'] !== '' ? (int) $c['table_id'] : null;
            $lbl = trim((string) ($c['label'] ?? ''));

            if ($cid !== null) {
                if (isset($seenChairIds[$cid])) {
                    continue;
                }
                $seenChairIds[$cid] = true;
            }
            $key = ($tid ?? '0') . '|' . $lbl;
            if ($lbl !== '' && isset($seenChairKeys[$key])) {
                continue;
            }
            if ($lbl !== '') {
                $seenChairKeys[$key] = true;
            }
            $chairs[] = $c;
        }

        // 2. Sync any DB tables/chairs in this section that are not yet on the map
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
            $layout['tables'] = $tables;
            $layout['chairs'] = $chairs;
            return $layout;
        }

        $tableIdxById = [];
        $tableIdxByLabel = [];
        $maxTableY = 330;
        foreach ($tables as $idx => $t) {
            if (!empty($t['table_id'])) {
                $tableIdxById[(int) $t['table_id']] = $idx;
            }
            $tLbl = trim((string) ($t['label'] ?? ''));
            if ($tLbl !== '') {
                $tableIdxByLabel[$tLbl] = $idx;
            }
            if (($t['y'] ?? 0) > $maxTableY) {
                $maxTableY = (float) $t['y'];
            }
        }

        $chairIdxById = [];
        $chairIdxByKey = [];
        foreach ($chairs as $idx => $c) {
            if (!empty($c['chair_id'])) {
                $chairIdxById[(int) $c['chair_id']] = $idx;
            }
            $cTid = !empty($c['table_id']) ? (int) $c['table_id'] : 0;
            $cLbl = trim((string) ($c['label'] ?? ''));
            if ($cLbl !== '') {
                $chairIdxByKey[$cTid . '|' . $cLbl] = $idx;
            }
        }

        $addedNewTableCount = 0;
        foreach ($dbTables as $dbTable) {
            $tIdx = $tableIdxById[$dbTable->id] ?? ($tableIdxByLabel[(string) $dbTable->number] ?? null);
            if ($tIdx === null) {
                $tx = 320 + (($addedNewTableCount % 5) * 270);
                $ty = $maxTableY + 210 + (intdiv($addedNewTableCount, 5) * 210);
                $addedNewTableCount++;
                $tables[] = [
                    'id' => 'db_t_' . $dbTable->id,
                    'table_id' => $dbTable->id,
                    'label' => (string) $dbTable->number,
                    'x' => $tx,
                    'y' => $ty,
                ];
                $tIdx = count($tables) - 1;
                $tableIdxById[$dbTable->id] = $tIdx;
                $tableIdxByLabel[(string) $dbTable->number] = $tIdx;
            } elseif (empty($tables[$tIdx]['table_id'])) {
                $tables[$tIdx]['table_id'] = $dbTable->id;
            }

            $tx = (float) ($tables[$tIdx]['x'] ?? 900);
            $ty = (float) ($tables[$tIdx]['y'] ?? 400);

            $existingForTable = 0;
            foreach ($chairs as $c) {
                if ((!empty($c['table_id']) && (int) $c['table_id'] === $dbTable->id) ||
                    str_starts_with((string) ($c['label'] ?? ''), $dbTable->number . '-')) {
                    $existingForTable++;
                }
            }

            $offsets = [
                [68, 28, 45],
                [0, 70, 0],
                [-68, 28, -45],
                [68, -28, 120],
                [-68, -28, -120],
                [0, -70, 180],
            ];

            foreach ($dbTable->chairs as $dbChair) {
                $fullLabel = $dbTable->number . '-' . $dbChair->number;
                if (isset($chairIdxById[$dbChair->id])) {
                    continue;
                }
                $keyWithTid = $dbTable->id . '|' . $fullLabel;
                $keyNoTid = '0|' . $fullLabel;
                if (isset($chairIdxByKey[$keyWithTid])) {
                    if (empty($chairs[$chairIdxByKey[$keyWithTid]]['chair_id'])) {
                        $chairs[$chairIdxByKey[$keyWithTid]]['chair_id'] = $dbChair->id;
                    }
                    continue;
                }
                if (isset($chairIdxByKey[$keyNoTid])) {
                    $chairs[$chairIdxByKey[$keyNoTid]]['chair_id'] = $dbChair->id;
                    $chairs[$chairIdxByKey[$keyNoTid]]['table_id'] = $dbTable->id;
                    continue;
                }

                $off = $offsets[$existingForTable % count($offsets)];
                $existingForTable++;
                $chairs[] = [
                    'id' => 'db_c_' . $dbChair->id,
                    'chair_id' => $dbChair->id,
                    'table_id' => $dbTable->id,
                    'label' => $fullLabel,
                    'x' => round($tx + $off[0]),
                    'y' => round($ty + $off[1]),
                    'rotation' => $off[2],
                ];
                $chairIdxById[$dbChair->id] = count($chairs) - 1;
            }
        }

        $layout['tables'] = $tables;
        $layout['chairs'] = $chairs;
        return $layout;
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

        $rawChairs = array_values(array_map(function ($c) {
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

        // Deduplicate chairs before saving
        $chairs = [];
        $seenChairIds = [];
        $seenChairKeys = [];
        foreach ($rawChairs as $c) {
            $cid = $c['chair_id'];
            $tid = $c['table_id'] ?? 0;
            $lbl = trim($c['label']);
            if ($cid !== null) {
                if (isset($seenChairIds[$cid])) continue;
                $seenChairIds[$cid] = true;
            }
            $k = $tid . '|' . $lbl;
            if ($lbl !== '' && isset($seenChairKeys[$k])) continue;
            if ($lbl !== '') $seenChairKeys[$k] = true;
            $chairs[] = $c;
        }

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

        $shapes = array_values(array_map(function ($s) {
            return [
                'id' => (string) ($s['id'] ?? uniqid('sh_')),
                'type' => (string) ($s['type'] ?? 'circle'),
                'label' => (string) ($s['label'] ?? ''),
                'x' => (float) ($s['x'] ?? 900),
                'y' => (float) ($s['y'] ?? 450),
                'width' => (float) ($s['width'] ?? 90),
                'height' => (float) ($s['height'] ?? 90),
                'rotation' => (float) ($s['rotation'] ?? 0),
            ];
        }, $layout['shapes'] ?? []));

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
                'hidden' => !empty($layout['stage']['hidden']),
            ],
            'tables' => $tables,
            'chairs' => $chairs,
            'lines' => $lines,
            'shapes' => $shapes,
        ];

        Setting::updateOrCreate(
            ['key' => self::settingKeyForSection($section)],
            ['value' => json_encode($clean, JSON_UNESCAPED_UNICODE)]
        );

        // Sync any renamed table/chair labels back to DB so booking & order screens always reflect the updated numbers
        foreach ($clean['tables'] as $t) {
            if (!empty($t['table_id']) && trim($t['label']) !== '') {
                $newNum = trim($t['label']);
                $dbTbl = Table::find((int) $t['table_id']);
                if ($dbTbl && (string) $dbTbl->number !== $newNum) {
                    $exists = Table::where('section', $dbTbl->section)
                        ->where('number', $newNum)
                        ->where('id', '!=', $dbTbl->id)
                        ->exists();
                    if (!$exists) {
                        $dbTbl->update(['number' => $newNum]);
                    }
                }
            }
        }
        foreach ($clean['chairs'] as $c) {
            if (!empty($c['chair_id']) && trim($c['label']) !== '') {
                $lbl = trim($c['label']);
                $cNum = str_contains($lbl, '-') ? trim(explode('-', $lbl, 2)[1]) : $lbl;
                if ($cNum !== '') {
                    $dbCh = \App\Models\Chair::find((int) $c['chair_id']);
                    if ($dbCh && (string) $dbCh->number !== $cNum) {
                        $dbCh->update(['number' => $cNum]);
                    }
                }
            }
        }
    }

    public static function defaultCanvas(int $tableCount = 50): array
    {
        $cols = 5;
        $rows = max(4, (int) ceil($tableCount / $cols));
        $height = max(1450, 330 + ($rows * 220) + 120);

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
                'lines' => [],
                'shapes' => [],
            ];
        }

        $cols = 5;
        $colXs = [320, 590, 850, 1110, 1460];
        $startY = 330;
        $rowSpacing = 220;

        $tables = [];
        $chairs = [];

        foreach ($dbTables as $index => $table) {
            $row = intdiv($index, $cols);
            $rawCol = $index % $cols;
            // Serpentine (snake) ordering: even rows left-to-right (1..5), odd rows right-to-left (6..10)
            $col = ($row % 2 === 0) ? $rawCol : ($cols - 1 - $rawCol);
            $tx = $colXs[$col];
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

                if ($col === 0) {
                    // Leftmost column: chairs arranged vertically on the left side
                    $cx = $tx - 118;
                    $cy = round($ty + (($cIdx - (($chairCount - 1) / 2)) * 58));
                    $rot = 90;
                } elseif ($col === $cols - 1) {
                    // Rightmost column: chairs arranged vertically on the right side
                    $cx = $tx + 118;
                    $cy = round($ty + (($cIdx - (($chairCount - 1) / 2)) * 58));
                    $rot = -90;
                } else {
                    // Inner columns: chairs arranged horizontally below the table
                    $cx = round($tx + (($cIdx - (($chairCount - 1) / 2)) * 62));
                    $cy = $ty + 85;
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
            'lines' => [],
            'shapes' => [],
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
                $q->whereDate('booking_date', $date)
                  ->orWhereHas('event', fn ($qe) => $qe->whereDate('event_date', $date));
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

            // Priority 1: Active order on chair -> 'ordered' (Red), even if the chair was booked
            if ($cid && isset($occupiedChairIds[$cid])) {
                $status = 'ordered';
                $ord = $activeOrdersByChair->get($cid);
                $chairBookings[$c['id']] = $bookingInfoByChairId[$cid]
                    ?? ($lbl !== '' ? ($bookingInfoByTableChair[$lbl] ?? null) : null)
                    ?? [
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
            // Priority 2: Booked without active order -> 'booked' (Orange)
            } elseif ($cid && isset($bookedByChairId[$cid])) {
                $status = $bookedByChairId[$cid];
                $chairBookings[$c['id']] = $bookingInfoByChairId[$cid] ?? null;
            } elseif ($lbl !== '' && isset($bookedByTableChair[$lbl])) {
                $status = $bookedByTableChair[$lbl];
                $chairBookings[$c['id']] = $bookingInfoByTableChair[$lbl] ?? null;
            } elseif ($tid && isset($bookedWholeTableIds[$tid])) {
                $status = $bookedWholeTableIds[$tid];
                $chairBookings[$c['id']] = $bookingInfoByTableId[$tid][0] ?? null;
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
            $hasOrderedChair = false;
            $hasAnyChair = false;
            foreach ($layout['chairs'] ?? [] as $c) {
                $belongs = ($tId && isset($c['table_id']) && (int) $c['table_id'] === $tId)
                    || ($tLabel !== '' && !empty($c['label']) && str_starts_with((string) $c['label'], $tLabel . '-'));
                if ($belongs) {
                    $hasAnyChair = true;
                    $cSt = $chairStatuses[$c['id']] ?? 'available';
                    if ($cSt === 'ordered') {
                        $hasOrderedChair = true;
                    } elseif ($cSt !== 'available') {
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

            if ($hasAnyChair && $hasOrderedChair) {
                $bookedTables++;
                $tableStatuses[$t['id']] = 'ordered';
            } elseif (($tId && isset($bookedWholeTableIds[$tId])) || ($hasAnyChair && $hasBookedChair)) {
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
