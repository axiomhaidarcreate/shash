{{-- Table Map QR Modal (Reception) --}}
<div id="table-map-qr-modal" wire:ignore style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.82); backdrop-filter: blur(6px); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #141414; border: 2px solid #d4af37; border-radius: 18px; max-width: 420px; width: 100%; padding: 1.5rem; text-align: center; position: relative; box-shadow: 0 20px 50px rgba(0,0,0,0.75);">
        <button type="button" onclick="closeTableMapQrModal()" style="position: absolute; top: 12px; left: 12px; background: rgba(255,255,255,0.08); color: #fff; border: none; border-radius: 50%; width: 32px; height: 32px; font-size: 1.1rem; cursor: pointer;">&times;</button>

        <h3 style="color: #d4af37; font-weight: 800; margin: 0 0 6px 0; font-size: 1.25rem;">
            <i class="fa-solid fa-qrcode"></i> باركود خريطة توزيع الطاولات
        </h3>
        <p style="color: #aaa; font-size: 0.85rem; margin: 0 0 14px 0;">
            امسح الباركود أو افتح الرابط لعرض خريطة الطاولات
        </p>

        <div id="table-map-qr-print-area" style="background: #fff; padding: 16px; border-radius: 14px; display: inline-flex; flex-direction: column; align-items: center; border: 3px solid #d4af37; margin-bottom: 14px;">
            <div id="table-map-qr-canvas"></div>
            <div style="color: #000; font-weight: 800; font-size: 0.9rem; margin-top: 8px;">خريطة توزيع الطاولات</div>
        </div>

        <div style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 8px 10px; font-size: 0.8rem; color: #ddd; direction: ltr; word-break: break-all; margin-bottom: 14px;">
            {{ route('tables.map') }}
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" onclick="copyTableMapQrUrl()" class="btn" style="flex: 1; background: rgba(33,150,243,0.2); color: #64b5f6; border: 1px solid rgba(33,150,243,0.5); font-weight: 700;">
                <i class="fa-solid fa-copy"></i> نسخ الرابط
            </button>
            <a href="{{ route('tables.map') }}" target="_blank" class="btn" style="flex: 1; background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; text-decoration: none;">
                <i class="fa-solid fa-up-right-from-square"></i> فتح الخريطة
            </a>
            <button type="button" onclick="printTableMapQr()" class="btn" style="flex: 1; background: rgba(76,175,80,0.2); color: #81c784; border: 1px solid rgba(76,175,80,0.5); font-weight: 700;">
                <i class="fa-solid fa-print"></i> طباعة
            </button>
        </div>
    </div>
</div>

@once
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    function openTableMapQrModal() {
        const modal = document.getElementById('table-map-qr-modal');
        const box = document.getElementById('table-map-qr-canvas');
        if (!modal || !box) return;
        modal.style.display = 'flex';
        box.innerHTML = '';
        if (typeof QRCode !== 'undefined') {
            new QRCode(box, {
                text: @json(route('tables.map')),
                width: 210,
                height: 210,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    }

    function closeTableMapQrModal() {
        const modal = document.getElementById('table-map-qr-modal');
        if (modal) modal.style.display = 'none';
    }

    function copyTableMapQrUrl() {
        const url = @json(route('tables.map'));
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(() => alert('تم نسخ الرابط:\n' + url));
        } else {
            prompt('انسخ الرابط:', url);
        }
    }

    function printTableMapQr() {
        const area = document.getElementById('table-map-qr-print-area');
        if (!area) return;
        const w = window.open('', '_blank', 'width=420,height=520');
        w.document.write('<html dir="rtl"><head><title>باركود خريطة الطاولات</title></head><body style="display:flex;justify-content:center;align-items:center;min-height:100vh;font-family:Tajawal,sans-serif;margin:0;">' + area.outerHTML + '</body></html>');
        w.document.close();
        w.focus();
        setTimeout(() => { w.print(); w.close(); }, 250);
    }
</script>
@endonce
