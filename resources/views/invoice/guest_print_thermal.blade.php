<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>فاتورة الضيف (حراري) - {{ $guestName }}</title>
    <style>
        @page { margin: 0; padding: 0; }
        body {
            font-family: 'Tahoma', 'Arial', sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #000;
            width: 72mm;
            margin: 0 auto;
            padding: 5px;
            background: #fff;
        }
        .header { text-align: center; margin-bottom: 8px; border-bottom: 1px dashed #000; padding-bottom: 6px; }
        .header h1 { font-size: 16px; margin: 0 0 4px 0; }
        .header h2 { font-size: 13px; margin: 0 0 4px 0; }
        .header p { font-size: 11px; margin: 2px 0; }

        .meta-box {
            border-bottom: 1px dashed #000;
            padding-bottom: 6px;
            margin-bottom: 8px;
            font-size: 11px;
        }
        .meta-row { display: flex; justify-content: space-between; margin-bottom: 2px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; table-layout: fixed; }
        th, td { border-bottom: 1px dashed #999; padding: 4px 2px; text-align: center; font-size: 10px; word-wrap: break-word; }
        th { font-weight: bold; border-bottom: 1px solid #000; }
        td.item-name { text-align: right; font-weight: bold; width: 42%; }

        .note-line { font-size: 9px; color: #222; text-align: right; margin-top: 2px; }

        .total-section { border-top: 1px solid #000; margin-top: 6px; padding-top: 6px; }
        .total-row { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 12px; font-weight: bold; }
        .grand-total { font-size: 14px; border-top: 1px dashed #000; padding-top: 5px; margin-top: 4px; }

        .footer { text-align: center; font-size: 10px; margin-top: 12px; border-top: 1px dashed #000; padding-top: 6px; }

        @media print {
            body { width: 100%; padding: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <h1>{{ $loungeName }}</h1>
        <h2>كشف حساب ضيف (بدون تذكرة)</h2>
        <p>تاريخ الطباعة: {{ now()->format('Y-m-d h:i A') }}</p>
    </div>

    <div class="meta-box">
        <div class="meta-row">
            <span><strong>اسم الضيف:</strong></span>
            <span><strong>{{ $guestName }}</strong></span>
        </div>
        <div class="meta-row">
            <span><strong>الطاولة:</strong></span>
            <span>{{ !empty($tables) ? implode('، ', $tables) : 'غير محدد' }}</span>
        </div>
        <div class="meta-row">
            <span><strong>الكرسي:</strong></span>
            <span>{{ !empty($chairs) ? implode('، ', $chairs) : 'غير محدد' }}</span>
        </div>
        @if($periodLabel)
        <div class="meta-row">
            <span><strong>الفترة:</strong></span>
            <span>{{ $periodLabel }}</span>
        </div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="text-align: right; width: 42%;">الصنف</th>
                <th style="width: 14%;">الكمية</th>
                <th style="width: 20%;">السعر</th>
                <th style="width: 24%;">الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orderRows as $row)
                <tr>
                    <td class="item-name">
                        {{ $row['name'] }}
                        <div class="note-line">{{ $row['time'] }}</div>
                        @if(!empty($row['reminder_note']))
                            <div class="note-line">* {{ $row['reminder_note'] }}</div>
                        @endif
                    </td>
                    <td>{{ $row['quantity'] }}</td>
                    <td>{{ number_format($row['unit_price'], 2) }}</td>
                    <td><strong>{{ number_format($row['line_total'], 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($greetings->isNotEmpty())
        <div style="border-top: 1px dashed #000; padding-top: 5px; margin-bottom: 6px;">
            <div style="font-weight: bold; font-size: 11px; margin-bottom: 3px;">التحايا المسجلة ({{ $totalGreetingsCount }} تحية):</div>
            @foreach($greetings as $gr)
                <div class="meta-row" style="font-size: 10px;">
                    <span>{{ $gr->product?->name ?? 'تحية' }} × {{ $gr->total_greetings }}</span>
                    <span>{{ number_format($gr->total_amount, 2) }} ر.س</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="total-section">
        <div class="total-row">
            <span>إجمالي الطلبات ({{ $totalItemsQty }}):</span>
            <span>{{ number_format($ordersTotal, 2) }} ر.س</span>
        </div>
        @if($greetingsTotal > 0)
        <div class="total-row">
            <span>إجمالي التحايا ({{ $totalGreetingsCount }}):</span>
            <span>{{ number_format($greetingsTotal, 2) }} ر.س</span>
        </div>
        @endif
        <div class="total-row grand-total">
            <span>الإجمالي الكلي:</span>
            <span>{{ number_format($ordersTotal + $greetingsTotal, 2) }} ر.س</span>
        </div>
    </div>

    <div class="footer">
        <p>شكراً لزيارتكم - {{ $loungeName }}</p>
    </div>
</body>
</html>
