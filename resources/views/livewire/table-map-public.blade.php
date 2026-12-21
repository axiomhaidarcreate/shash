<div wire:poll.15s style="direction: rtl; min-height: 100vh; min-height: 100dvh; background: #0b0b0b; display: flex; flex-direction: column; padding: clamp(12px, 2.5vw, 24px);">
    <style>
        .public-map-header {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            margin-bottom: 10px;
        }
        .public-map-title {
            color: #ffffff;
            font-size: clamp(1.25rem, 3vw, 2rem);
            font-weight: 800;
            margin: 0;
        }
        .public-map-stage-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
        }
        .public-map-svg {
            width: 100%;
            max-width: 1360px;
            height: auto;
            display: block;
            background: #0b0b0b;
        }
    </style>

    <div class="public-map-header">
        <h1 class="public-map-title">خريطة توزيع الطاولات</h1>
    </div>

    <div class="public-map-stage-wrap">
        @php
            $stage = $layout['stage'] ?? ['label' => 'المسرح', 'x' => 300, 'y' => 155, 'width' => 670, 'height' => 115];
            $tables = $layout['tables'] ?? [];
            $chairs = $layout['chairs'] ?? [];
        @endphp

        <svg class="public-map-svg" viewBox="0 130 1200 580" xmlns="http://www.w3.org/2000/svg">
            {{-- Stage --}}
            <g transform="translate({{ $stage['x'] ?? 300 }}, {{ $stage['y'] ?? 155 }})">
                <rect x="0" y="0"
                      width="{{ $stage['width'] ?? 670 }}"
                      height="{{ $stage['height'] ?? 115 }}"
                      rx="{{ ($stage['height'] ?? 115) / 2 }}"
                      fill="#ff6a00" />
                <text x="{{ ($stage['width'] ?? 670) / 2 }}"
                      y="{{ ($stage['height'] ?? 115) / 2 }}"
                      text-anchor="middle"
                      dominant-baseline="central"
                      fill="#ffffff"
                      font-size="34"
                      font-weight="800"
                      font-family="Tajawal, sans-serif">{{ $stage['label'] ?? 'المسرح' }}</text>
            </g>

            {{-- Tables --}}
            @foreach($tables as $t)
                <g transform="translate({{ $t['x'] ?? 0 }}, {{ $t['y'] ?? 0 }})">
                    <circle cx="0" cy="0" r="36" fill="#cca229" />
                    @if(!empty($t['label']))
                        <text x="0" y="1"
                              text-anchor="middle"
                              dominant-baseline="central"
                              fill="#ffffff"
                              font-size="24"
                              font-weight="800"
                              font-family="Tajawal, sans-serif">{{ $t['label'] }}</text>
                    @endif
                </g>
            @endforeach

            {{-- Chairs --}}
            @foreach($chairs as $c)
                <g transform="translate({{ $c['x'] ?? 0 }}, {{ $c['y'] ?? 0 }}) rotate({{ $c['rotation'] ?? 0 }})">
                    <rect x="-24" y="-22" width="48" height="42" rx="7" fill="#ffffff" stroke="#222222" stroke-width="2" />
                    <rect x="-26" y="-16" width="8" height="34" rx="4" fill="#ffffff" stroke="#222222" stroke-width="1.8" />
                    <rect x="18" y="-16" width="8" height="34" rx="4" fill="#ffffff" stroke="#222222" stroke-width="1.8" />
                    <rect x="-20" y="12" width="40" height="10" rx="4" fill="#f5f5f5" stroke="#222222" stroke-width="1.8" />
                    <ellipse cx="4" cy="7" rx="9" ry="5" fill="#ffffff" stroke="#333333" stroke-width="1.4" />
                    @if(!empty($c['label']))
                        <text x="0" y="-1"
                              text-anchor="middle"
                              dominant-baseline="central"
                              fill="#000000"
                              font-size="15"
                              font-weight="800"
                              font-family="Tajawal, sans-serif">{{ $c['label'] }}</text>
                    @endif
                </g>
            @endforeach
        </svg>
    </div>
</div>
