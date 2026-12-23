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
            <button type="button" onclick="downloadTableMapQr()" class="btn" style="flex: 1; min-width: 110px; background: linear-gradient(135deg, #2e7d32, #1b5e20); color: #fff; font-weight: 800; border: none;">
                <i class="fa-solid fa-download"></i> تحميل الباركود
            </button>
            <button type="button" onclick="printTableMapQr()" class="btn" style="flex: 1; min-width: 110px; background: rgba(76,175,80,0.2); color: #81c784; border: 1px solid rgba(76,175,80,0.5); font-weight: 700;">
                <i class="fa-solid fa-print"></i> طباعة
            </button>
            <button type="button" onclick="copyTableMapQrUrl()" class="btn" style="flex: 1; min-width: 110px; background: rgba(33,150,243,0.2); color: #64b5f6; border: 1px solid rgba(33,150,243,0.5); font-weight: 700;">
                <i class="fa-solid fa-copy"></i> نسخ الرابط
            </button>
            <a href="{{ route('tables.map') }}" target="_blank" class="btn" style="flex: 1; min-width: 110px; background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; text-decoration: none;">
                <i class="fa-solid fa-up-right-from-square"></i> فتح الخريطة
            </a>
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
                width: 240,
                height: 240,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });
        }
    }

    function closeTableMapQrModal() {
        const modal = document.getElementById('table-map-qr-modal');
        if (modal) modal.style.display = 'none';
    }

    function downloadTableMapQr() {
        const box = document.getElementById('table-map-qr-canvas');
        if (!box) return;
        const qrCanvas = box.querySelector('canvas');
        const qrImg = box.querySelector('img');

        const drawAndDownload = (source) => {
            const out = document.createElement('canvas');
            const pad = 28;
            const qrSize = 260;
            out.width = qrSize + pad * 2;
            out.height = qrSize + pad * 2 + 44;
            const ctx = out.getContext('2d');

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, out.width, out.height);
            ctx.strokeStyle = '#d4af37';
            ctx.lineWidth = 6;
            ctx.strokeRect(3, 3, out.width - 6, out.height - 6);

            ctx.drawImage(source, pad, pad, qrSize, qrSize);

            ctx.fillStyle = '#000000';
            ctx.font = 'bold 18px Tajawal, Arial, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('خريطة توزيع الطاولات', out.width / 2, qrSize + pad + 28);

            const link = document.createElement('a');
            link.download = 'tables-map-qr.png';
            link.href = out.toDataURL('image/png');
            link.click();
        };

        if (qrCanvas) {
            drawAndDownload(qrCanvas);
        } else if (qrImg && qrImg.complete) {
            drawAndDownload(qrImg);
        } else if (qrImg) {
            qrImg.onload = () => drawAndDownload(qrImg);
        }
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
