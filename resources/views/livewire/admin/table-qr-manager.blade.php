<div style="direction: rtl;">
    <style>
        .qr-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1.25rem;
        }
        .qr-card {
            background: linear-gradient(180deg, rgba(26,26,30,0.98) 0%, rgba(14,14,17,0.98) 100%);
            border: 1px solid rgba(212,175,55,0.4);
            border-radius: 18px;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            box-shadow: 0 10px 28px rgba(0,0,0,0.45);
        }
        .qr-box {
            background: #fff;
            padding: 12px;
            border-radius: 14px;
            margin: 12px 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #d4af37;
        }
        @media print {
            .no-print, .sidebar, .mobile-header {
                display: none !important;
            }
            .main-content {
                margin: 0 !important;
                padding: 0 !important;
            }
            body {
                background: #fff !important;
                color: #000 !important;
            }
            .qr-grid {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 16px !important;
            }
            .qr-card {
                background: #fff !important;
                color: #000 !important;
                border: 2px solid #000 !important;
                box-shadow: none !important;
                break-inside: avoid;
            }
            .qr-card h3, .qr-card p {
                color: #000 !important;
            }
            body.printing-single-qr .qr-card {
                display: none !important;
            }
            body.printing-single-qr .qr-card.print-target {
                display: flex !important;
                margin: 0 auto !important;
                width: 320px !important;
            }
        }
    </style>

    {{-- Header --}}
    <div class="card no-print" style="margin-bottom: 1.25rem; border-top: 3px solid var(--primary-color); padding: 1.25rem;">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
            <div>
                <h1 style="margin: 0 0 4px 0; font-size: 1.5rem; font-weight: 900; color: #fff;">
                    <i class="fa-solid fa-qrcode" style="color: var(--primary-color);"></i> باركود الطاولات (الطلب الذاتي للعملاء)
                </h1>
                <p style="margin: 0; color: var(--text-secondary); font-size: 0.9rem;">
                    توليد وطباعة ملصقات QR Code لكل طاولة — يمسحها العميل بكاميرا الجوال للطلب مباشرة إلى المطبخ.
                </p>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <button type="button" wire:click="generateAllMissing" class="btn" style="background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; border: none;">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> توليد باركود لجميع الطاولات
                </button>
                <button type="button" onclick="printAllQr()" class="btn" style="background: rgba(76,175,80,0.2); color: #81c784; border: 1px solid rgba(76,175,80,0.5); font-weight: 700;">
                    <i class="fa-solid fa-print"></i> طباعة جميع الملصقات
                </button>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; margin-top: 1rem;">
            <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="ابحث برقم الطاولة أو القسم...">
            <select wire:model.live="filterSection" class="form-control">
                <option value="">جميع الأقسام</option>
                @foreach($sections as $sec)
                    <option value="{{ $sec }}">{{ $sec }}</option>
                @endforeach
            </select>
        </div>

        <div style="margin-top: 1rem; padding: 10px 14px; border-radius: 12px; background: rgba(33,150,243,0.08); border: 1px dashed rgba(33,150,243,0.45); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <i class="fa-solid fa-link" style="color: #64b5f6; font-size: 1.1rem;"></i>
                <div>
                    <div style="font-weight: 800; color: #64b5f6; font-size: 0.9rem;">الرابط المستقل للعملاء (بدون اختيار طاولة)</div>
                    <div dir="ltr" style="font-size: 0.82rem; color: #ddd;">{{ route('guest.self-order') }}</div>
                </div>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" onclick="navigator.clipboard?.writeText('{{ route('guest.self-order') }}'); alert('تم نسخ الرابط المستقل');" class="btn btn-sm" style="background: rgba(33,150,243,0.2); color: #64b5f6; border: 1px solid rgba(33,150,243,0.5); font-weight: 700;">
                    <i class="fa-solid fa-copy"></i> نسخ الرابط
                </button>
                <a href="{{ route('guest.self-order') }}" target="_blank" class="btn btn-sm" style="background: rgba(76,175,80,0.2); color: #81c784; border: 1px solid rgba(76,175,80,0.5); font-weight: 700; text-decoration: none;">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> فتح الصفحة
                </a>
            </div>
        </div>

        {{-- Global Ad Upload for All Tables --}}
        <div style="margin-top: 1rem; padding: 10px 14px; border-radius: 12px; background: rgba(212,175,55,0.08); border: 1px dashed rgba(212,175,55,0.45); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-image" style="color: #d4af37; font-size: 1.2rem;"></i>
                <div>
                    <div style="font-weight: 800; color: #d4af37; font-size: 0.9rem;">صورة إعلان عامة (تظهر لكل طاولة بدون إعلان خاص)</div>
                    <div wire:loading wire:target="globalAdUpload" style="font-size: 0.78rem; color: #ffa726;">جاري رفع الصورة...</div>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                @if($globalAdImage)
                    <img src="{{ route('file.serve', ['path' => $globalAdImage]) }}" style="height: 40px; width: 70px; object-fit: cover; border-radius: 6px; border: 1px solid #d4af37;">
                    <button type="button" wire:click="removeGlobalAd" class="btn btn-sm" style="background: rgba(244,67,54,0.2); color: #ef5350; border: 1px solid rgba(244,67,54,0.4);">حذف الإعلان العام</button>
                @endif
                <label class="btn btn-sm" style="background: rgba(212,175,55,0.2); color: #d4af37; border: 1px solid rgba(212,175,55,0.5); cursor: pointer; margin: 0;">
                    <i class="fa-solid fa-upload"></i> {{ $globalAdImage ? 'تغيير الصورة' : 'رفع إعلان عام' }}
                    <input type="file" wire:model="globalAdUpload" accept="image/*" style="display: none;">
                </label>
            </div>
        </div>

        {{-- Upcoming Monthly Events for QR Self-Order --}}
        <div style="margin-top: 1rem; padding: 12px 14px; border-radius: 12px; background: rgba(156,39,176,0.08); border: 1px dashed rgba(186,104,200,0.45);">
            <div style="font-weight: 800; color: #ce93d8; font-size: 0.95rem; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-calendar-star"></i> الحفلات القادمة (حفلات الشهر) — تظهر للعملاء في صفحة الباركود
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px; align-items: center;">
                <input type="text" wire:model="upcomingEventTitle" class="form-control" placeholder="عنوان الحفلة (مثال: ليلة الخميس - الفنان ...)">
                <input type="date" wire:model="upcomingEventDate" class="form-control">
                <label class="btn btn-sm" style="background: rgba(255,255,255,0.08); color: #fff; border: 1px solid rgba(255,255,255,0.2); cursor: pointer; margin: 0; justify-content: center;">
                    <i class="fa-solid fa-image"></i> {{ $upcomingEventImage ? 'تم اختيار الصورة' : 'رفع بوستر الحفلة' }}
                    <input type="file" wire:model="upcomingEventImage" accept="image/*" style="display: none;">
                </label>
                <button type="button" wire:click="addUpcomingEvent" class="btn btn-sm" style="background: linear-gradient(135deg, #ab47bc, #7b1fa2); color: #fff; font-weight: 800;">
                    <i class="fa-solid fa-plus"></i> إضافة حفلة قادمة
                </button>
            </div>
            @error('upcomingEventTitle') <div style="color: #ef5350; font-size: 0.78rem; margin-top: 4px;">{{ $message }}</div> @enderror
            @error('upcomingEventImage') <div style="color: #ef5350; font-size: 0.78rem; margin-top: 4px;">{{ $message }}</div> @enderror

            @if(!empty($upcomingEvents))
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; margin-top: 12px;">
                    @foreach($upcomingEvents as $ev)
                        <div style="background: rgba(0,0,0,0.4); border: 1px solid rgba(186,104,200,0.35); border-radius: 10px; overflow: hidden; position: relative;">
                            <img src="{{ route('file.serve', ['path' => $ev['image']]) }}" style="width: 100%; height: 95px; object-fit: cover; display: block;">
                            <div style="padding: 6px 8px;">
                                <div style="font-size: 0.8rem; font-weight: 800; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $ev['title'] }}</div>
                                @if(!empty($ev['date']))
                                    <div style="font-size: 0.72rem; color: #ce93d8;">{{ $ev['date'] }}</div>
                                @endif
                            </div>
                            <button type="button" wire:click="removeUpcomingEvent('{{ $ev['id'] }}')" style="position: absolute; top: 5px; left: 5px; background: rgba(244,67,54,0.9); color: #fff; border: none; border-radius: 50%; width: 22px; height: 22px; cursor: pointer; font-weight: 900; line-height: 1;" title="حذف">&times;</button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Animated Ads (Images & Videos Slider) below "Write Your Name" --}}
        <div style="margin-top: 1rem; padding: 12px 14px; border-radius: 12px; background: rgba(33,150,243,0.08); border: 1px dashed rgba(33,150,243,0.45);">
            @if(session('success'))
                <div style="background: rgba(76,175,80,0.18); border: 1px solid rgba(76,175,80,0.5); color: #81c784; padding: 8px 12px; border-radius: 8px; margin-bottom: 10px; font-size: 0.85rem; font-weight: 700;">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div style="background: rgba(244,67,54,0.18); border: 1px solid rgba(244,67,54,0.5); color: #ef5350; padding: 8px 12px; border-radius: 8px; margin-bottom: 10px; font-size: 0.85rem; font-weight: 700;">
                    {{ $errors->first() }}
                </div>
            @endif
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;">
                <div>
                    <div style="font-weight: 800; color: #64b5f6; font-size: 0.95rem;">
                        <i class="fa-solid fa-film"></i> الإعلانات المتحركة (صور وفيديو) — تظهر للعميل أسفل «اكتب اسمك»
                    </div>
                    <div id="chunkUploadStatus" style="font-size: 0.75rem; color: #90caf9;">يدعم الصور والفيديو (MP4 / WebM / MOV) بأي حجم عبر الرفع المجزأ</div>
                </div>
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; flex: 1; justify-content: flex-end;">
                    <input type="url" id="animatedAdLinkInput" dir="ltr" class="form-control" placeholder="https://instagram.com/... (رابط عند الضغط - اختياري)" style="max-width: 280px; font-size: 0.82rem;">
                    <input type="file" id="animatedAdFilesInput" multiple accept="image/*,video/mp4,video/webm,video/quicktime" class="form-control" style="max-width: 240px; font-size: 0.8rem; padding: 6px;">
                    <button type="button" onclick="uploadAnimatedAdsChunked()" id="animatedAdUploadBtn" class="btn btn-sm" style="background: linear-gradient(135deg, #2196F3, #1565C0); color: #fff; font-weight: 800; white-space: nowrap;">
                        <i class="fa-solid fa-cloud-arrow-up"></i> رفع الإعلان
                    </button>
                </div>
            </div>
            <script>
                async function uploadAnimatedAdsChunked() {
                    const input = document.getElementById('animatedAdFilesInput');
                    const linkInput = document.getElementById('animatedAdLinkInput');
                    const statusEl = document.getElementById('chunkUploadStatus');
                    const btn = document.getElementById('animatedAdUploadBtn');
                    if (!input || !input.files || input.files.length === 0) {
                        alert('يرجى اختيار صورة أو فيديو أولاً.');
                        return;
                    }

                    btn.disabled = true;
                    const chunkSize = 1024 * 1024; // 1MB per chunk (bypasses 2MB PHP limits)
                    const csrf = '{{ csrf_token() }}';
                    const url = '{{ route('admin.table_qr.upload_animated_ads_chunk') }}';
                    const linkVal = linkInput ? linkInput.value.trim() : '';

                    try {
                        for (let f = 0; f < input.files.length; f++) {
                            const file = input.files[f];
                            const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
                            const uploadId = Date.now() + '_' + f + '_' + Math.random().toString(36).slice(2, 8);

                            for (let c = 0; c < totalChunks; c++) {
                                const start = c * chunkSize;
                                const end = Math.min(file.size, start + chunkSize);
                                const blob = file.slice(start, end);

                                const fd = new FormData();
                                fd.append('_token', csrf);
                                fd.append('upload_id', uploadId);
                                fd.append('chunk_index', c);
                                fd.append('total_chunks', totalChunks);
                                fd.append('file_name', file.name);
                                fd.append('link', linkVal);
                                fd.append('chunk', blob, file.name);

                                const pct = Math.round(((c + 1) / totalChunks) * 100);
                                statusEl.style.color = '#ffa726';
                                statusEl.textContent = `جاري رفع (${file.name}): ${pct}%`;

                                const resp = await fetch(url, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
                                const data = await resp.json();
                                if (!resp.ok || !data.ok) {
                                    throw new Error(data.message || 'فشل رفع الملف');
                                }
                            }
                        }

                        statusEl.style.color = '#81c784';
                        statusEl.textContent = 'تم رفع جميع الملفات بنجاح! جاري التحديث...';
                        window.location.reload();
                    } catch (err) {
                        statusEl.style.color = '#ef5350';
                        statusEl.textContent = 'خطأ: ' + (err.message || 'فشل الرفع');
                        btn.disabled = false;
                    }
                }
            </script>

            @if(!empty($animatedAds))
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 10px; margin-top: 12px;">
                    @foreach($animatedAds as $ad)
                        <div style="background: rgba(0,0,0,0.45); border: 1px solid rgba(33,150,243,0.35); border-radius: 10px; overflow: hidden; position: relative;">
                            @if(($ad['type'] ?? 'image') === 'video')
                                <video src="{{ route('file.serve', ['path' => $ad['path']]) }}" muted loop playsinline controls style="width: 100%; height: 105px; object-fit: cover; display: block;"></video>
                            @else
                                <img src="{{ route('file.serve', ['path' => $ad['path']]) }}" style="width: 100%; height: 105px; object-fit: cover; display: block;">
                            @endif
                            <div style="padding: 6px; display: flex; gap: 4px; align-items: center;">
                                <input type="url" wire:model="animatedAdLinks.{{ $ad['id'] }}" dir="ltr" class="form-control" placeholder="https://..." style="font-size: 0.72rem; padding: 4px 6px; min-height: 30px;">
                                <button type="button" wire:click="updateAnimatedAdLink('{{ $ad['id'] }}')" class="btn btn-sm" style="background: rgba(76,175,80,0.25); color: #81c784; border: 1px solid rgba(76,175,80,0.5); padding: 4px 8px; min-height: 30px; font-size: 0.72rem;" title="حفظ الرابط">حفظ</button>
                            </div>
                            <button type="button" wire:click="removeAnimatedAd('{{ $ad['id'] }}')" style="position: absolute; top: 5px; left: 5px; background: rgba(244,67,54,0.9); color: #fff; border: none; border-radius: 50%; width: 22px; height: 22px; cursor: pointer; font-weight: 900; line-height: 1;" title="حذف">&times;</button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- QR Cards Grid --}}
    <div class="qr-grid">
        @foreach($tables as $table)
            @php
                $orderUrl = $table->qr_token ? route('table.self-order', ['token' => $table->qr_token]) : '';
            @endphp
            <div id="qr-card-{{ $table->id }}" class="qr-card" wire:key="qr-card-{{ $table->id }}">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                    <img src="/images/mars-logo.png" alt="مارس لاونج" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 1.5px solid #d4af37;">
                    <span style="font-weight: 900; color: #d4af37; font-size: 1rem;">مارس لاونج</span>
                </div>

                <h3 style="margin: 4px 0 0 0; font-size: 1.35rem; font-weight: 900; color: #fff;">
                    طاولة رقم {{ $table->number }}
                </h3>
                @if($table->section)
                    <p style="margin: 2px 0 0 0; font-size: 0.8rem; color: #aaa;">{{ $table->section }} ({{ $table->chairs_count }} كراسي)</p>
                @endif

                @if($orderUrl)
                    <div class="qr-box">
                        <div class="qr-canvas" data-url="{{ $orderUrl }}" id="qrcode-{{ $table->id }}"></div>
                    </div>
                    <p style="margin: 0 0 8px 0; font-size: 0.78rem; color: #d4af37; font-weight: 700;">
                        امسح الباركود للطلب من طاولتك مباشرة
                    </p>
                @else
                    <div style="padding: 2rem 0; color: #888; font-size: 0.85rem;">لم يتم توليد باركود بعد</div>
                @endif

                <div class="no-print" style="width: 100%; display: flex; flex-direction: column; gap: 6px; margin-top: 8px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.08);">
                    <div style="display: flex; gap: 6px;">
                        @if($orderUrl)
                            <button type="button" onclick="printSingleQr('qr-card-{{ $table->id }}')" class="btn btn-sm" style="flex: 1; background: rgba(76,175,80,0.18); color: #81c784; border: 1px solid rgba(76,175,80,0.4);">
                                <i class="fa-solid fa-print"></i> طباعة
                            </button>
                            <a href="{{ $orderUrl }}" target="_blank" class="btn btn-sm" style="flex: 1; background: rgba(33,150,243,0.18); color: #64b5f6; border: 1px solid rgba(33,150,243,0.4); text-decoration: none;">
                                <i class="fa-solid fa-external-link-alt"></i> فتح
                            </a>
                        @endif
                    </div>
                    <div style="display: flex; gap: 6px;">
                        <button type="button" wire:click="toggleQr({{ $table->id }})" class="btn btn-sm" style="flex: 1; background: {{ $table->qr_enabled ? 'rgba(255,152,0,0.16)' : 'rgba(76,175,80,0.16)' }}; color: {{ $table->qr_enabled ? '#ffa726' : '#81c784' }}; border: 1px solid currentColor;">
                            {{ $table->qr_enabled ? 'تعطيل' : 'تفعيل' }}
                        </button>
                        <button type="button" wire:click="regenerateToken({{ $table->id }})" wire:confirm="تحديث الباركود سيلغي الباركود القديم لهذه الطاولة. متابعة؟" class="btn btn-sm btn-outline" style="flex: 1;">
                            <i class="fa-solid fa-rotate"></i> تجديد
                        </button>
                    </div>
                    {{-- Per-Table Ad Image Upload --}}
                    <div style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed rgba(255,255,255,0.1); display: flex; flex-direction: column; gap: 5px;">
                        @if($table->ad_image)
                            <div style="position: relative;">
                                <img src="{{ route('file.serve', ['path' => $table->ad_image]) }}" style="width: 100%; height: 65px; object-fit: cover; border-radius: 8px; border: 1px solid #d4af37;">
                                <button type="button" wire:click="removeTableAd({{ $table->id }})" style="position: absolute; top: 3px; left: 3px; background: rgba(244,67,54,0.9); color: #fff; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 0.7rem; cursor: pointer;" title="حذف الإعلان">&times;</button>
                            </div>
                        @endif
                        <label class="btn btn-sm" style="background: rgba(212,175,55,0.14); color: #d4af37; border: 1px dashed rgba(212,175,55,0.45); cursor: pointer; margin: 0; font-size: 0.75rem;">
                            <i class="fa-solid fa-image"></i> {{ $table->ad_image ? 'تغيير إعلان الطاولة' : 'رفع إعلان للطاولة' }}
                            <input type="file" wire:model="tableAdUploads.{{ $table->id }}" accept="image/*" style="display: none;">
                        </label>
                        <div wire:loading wire:target="tableAdUploads.{{ $table->id }}" style="font-size: 0.72rem; color: #ffa726;">جاري الرفع...</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        function renderAllQrCodes() {
            if (typeof QRCode === 'undefined') return;
            document.querySelectorAll('.qr-canvas').forEach(function(el) {
                const url = el.getAttribute('data-url');
                if (!url) return;
                el.innerHTML = '';
                new QRCode(el, {
                    text: url,
                    width: 150,
                    height: 150,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            });
        }

        document.addEventListener('DOMContentLoaded', renderAllQrCodes);
        document.addEventListener('livewire:navigated', renderAllQrCodes);
        if (window.Livewire) {
            Livewire.hook('morph.updated', () => setTimeout(renderAllQrCodes, 80));
        }

        function printSingleQr(cardId) {
            document.querySelectorAll('.qr-card').forEach(c => c.classList.remove('print-target'));
            const el = document.getElementById(cardId);
            if (el) {
                el.classList.add('print-target');
                document.body.classList.add('printing-single-qr');
                window.print();
                setTimeout(() => {
                    document.body.classList.remove('printing-single-qr');
                    el.classList.remove('print-target');
                }, 300);
            }
        }

        function printAllQr() {
            document.body.classList.remove('printing-single-qr');
            window.print();
        }
    </script>
</div>
