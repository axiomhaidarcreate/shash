<div wire:poll.10s style="direction: rtl;">
    <style>
        .map-stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        .map-stat-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .map-stat-label {
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-weight: 700;
        }
        .map-stat-val {
            font-size: 1.35rem;
            font-weight: 900;
            margin-top: 2px;
        }
        .map-admin-toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 10px 14px;
        }
        .map-canvas-wrapper {
            background: #0b0b0b;
            border-radius: 14px;
            border: 1px solid #222;
            padding: 18px 20px 14px;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.55);
            user-select: none;
            -webkit-user-select: none;
        }
        .map-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 6px;
            flex-wrap: wrap;
        }
        .map-title {
            color: #ffffff;
            font-size: clamp(1.2rem, 2.5vw, 1.85rem);
            font-weight: 800;
            margin: 0;
            line-height: 1.3;
        }
        .map-action-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .map-btn-add {
            background: #00e676;
            color: #050505;
            border: none;
            border-radius: 8px;
            font-family: 'Tajawal', sans-serif;
            font-weight: 800;
            font-size: 0.92rem;
            padding: 7px 14px;
            cursor: pointer;
            transition: transform 0.15s ease, filter 0.15s ease;
            text-align: center;
            white-space: nowrap;
        }
        .map-btn-add:hover {
            filter: brightness(0.92);
            transform: translateY(-1px);
        }
        .map-btn-del {
            background: #d81b60;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-family: 'Tajawal', sans-serif;
            font-weight: 800;
            font-size: 0.92rem;
            padding: 7px 14px;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            text-align: center;
            white-space: nowrap;
        }
        .map-btn-del:hover {
            filter: brightness(1.08);
            transform: translateY(-1px);
        }
        .map-btn-del.active-mode {
            outline: 3px solid #ffeb3b;
            box-shadow: 0 0 18px rgba(255, 235, 59, 0.55);
        }
        .map-svg-container {
            width: 100%;
            position: relative;
        }
        #admin-table-map-svg {
            width: 100%;
            height: auto;
            display: block;
            touch-action: none;
            background: #0b0b0b;
        }
        .map-draggable {
            cursor: grab;
        }
        .map-draggable:active {
            cursor: grabbing;
        }
        .map-selected-ring {
            stroke: #00ff3c;
            stroke-width: 3;
            stroke-dasharray: 5 3;
            fill: none;
            pointer-events: none;
        }
        .inspector-bar {
            margin-top: 12px;
            background: #161616;
            border: 1px solid rgba(212, 175, 55, 0.4);
            border-radius: 10px;
            padding: 10px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }
        .delete-mode-banner {
            margin-top: 8px;
            margin-bottom: 8px;
            background: rgba(194, 24, 91, 0.2);
            border: 1px solid #e91e63;
            color: #ff80ab;
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        @media (max-width: 640px) {
            .map-canvas-wrapper {
                padding: 12px 10px;
            }
            .map-action-grid {
                grid-template-columns: repeat(2, 1fr);
                width: 100%;
            }
        }
    </style>

    @if(session()->has('success'))
        <div style="background: rgba(76,175,80,0.12); border: 1px solid #4CAF50; color: #81c784; padding: 0.75rem 1rem; border-radius: 10px; margin-bottom: 12px; font-weight: 700;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    {{-- Halls / Sections Top Bar --}}
    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 12px; padding: 10px 14px;">
        <span style="font-weight: 800; color: var(--primary-color); font-size: 0.9rem; margin-left: 6px;">
            <i class="fa-solid fa-layer-group"></i> الصالات:
        </span>
        @foreach($sections as $sec)
            <button type="button"
                    wire:click="switchSection('{{ addslashes($sec) }}')"
                    class="btn btn-sm"
                    style="{{ $activeSection === $sec ? 'background: linear-gradient(135deg, #d4af37, #b38b1d); color: #000; font-weight: 800; border: none;' : 'background: rgba(255,255,255,0.05); color: #ddd; border: 1px solid rgba(255,255,255,0.14); font-weight: 700;' }}">
                {{ $sec }}
            </button>
        @endforeach
        @if($isAdmin)
            <button type="button"
                    wire:click="openAddSectionModal"
                    class="btn btn-sm"
                    style="background: rgba(0,200,83,0.18); color: #69f0ae; border: 1px dashed rgba(0,200,83,0.6); font-weight: 800;">
                <i class="fa-solid fa-plus"></i> إضافة صالة
            </button>
        @endif
    </div>

    @if($isReception)
        {{-- Standalone Customer Link Only (No QR Code in Reception Table Map) --}}
        <div style="background: var(--surface-color); border: 1px solid rgba(212,175,55,0.45); border-radius: 12px; padding: 10px 14px; margin-bottom: 12px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span style="font-weight: 800; color: #d4af37; font-size: 0.95rem;">
                    <i class="fa-solid fa-link"></i> رابط حجز الطاولات للعملاء:
                </span>
                <span dir="ltr" style="background: rgba(0,0,0,0.35); border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 5px 10px; font-size: 0.82rem; color: #ddd;">
                    {{ $publicUrl }}
                </span>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" onclick="copyReceptionInlineUrl()" class="btn btn-sm" style="background: rgba(33,150,243,0.2); color: #64b5f6; border: 1px solid rgba(33,150,243,0.5); font-weight: 800;">
                    <i class="fa-solid fa-copy"></i> نسخ الرابط
                </button>
            </div>
        </div>
    @endif

    @if($isAdmin)
        {{-- Admin Design Controls: Alignment, Spacing, Direction & Thin Colored Line Drawing --}}
        <div class="map-admin-toolbar" style="gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <button type="button" id="btn-draw-line-mode" onclick="toggleLineDrawMode()" class="btn btn-sm" style="background: rgba(255,255,255,0.08); color: #fff; border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fa-solid fa-pen-ruler"></i> رسم خط رقيق
                </button>
                <label style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.8rem; color: #ccc;">
                    لون الخط:
                    <input type="color" id="line-color-picker" value="#d4af37" style="width: 30px; height: 26px; border: none; background: transparent; cursor: pointer;">
                </label>
                <label style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.8rem; color: #ccc;">
                    السماكة:
                    <input type="range" id="line-width-picker" min="1" max="8" step="0.5" value="2" style="width: 70px; accent-color: #d4af37;">
                </label>
                <button type="button" id="btn-del-line-mode" onclick="setDeleteMode('line')" class="btn btn-sm" style="background: rgba(244,67,54,0.18); color: #ef5350; border: 1px solid rgba(244,67,54,0.4);">
                    <i class="fa-solid fa-eraser"></i> مسح خط
                </button>
            </div>

            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <button type="button" onclick="confirmResetAllGreen()" class="btn btn-sm" style="background: rgba(0,200,83,0.18); color: #69f0ae; border: 1px solid rgba(0,200,83,0.5); font-weight: 800;">
                    <i class="fa-solid fa-rotate-left"></i> إعادة تعيين
                </button>
                <button type="button" onclick="manualSaveMap()" class="btn btn-sm btn-success">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ
                </button>
            </div>
        </div>
    @endif

    {{-- Main Dark Map Canvas --}}
    <div class="map-canvas-wrapper" wire:ignore>
        <div class="map-header-row">
            <h1 class="map-title">خريطة توزيع الطاولات</h1>

            {{-- Admin Only Control Buttons --}}
            @if($canAddDelete)
            <div class="map-action-grid">
                <button type="button" class="map-btn-add" onclick="mapAddTable()">اضافة طاولة</button>
                <button type="button" class="map-btn-add" onclick="mapAddChair()">اضافة كرسي</button>
                <button type="button" id="btn-del-any" class="map-btn-del" onclick="mapDeleteAnyAction()">حذف</button>
                <button type="button" id="btn-edit-chair-mode" onclick="toggleChairEditMode()" style="background: rgba(33,150,243,0.2); color: #64b5f6; border: 1.5px solid #2196f3; border-radius: 6px; padding: 6px 14px; font-weight: 800; font-size: 0.92rem; cursor: pointer;">
                    <i class="fa-solid fa-pen-to-square"></i> تعديل
                </button>
                <button type="button" onclick="openAddShapeModal()" style="background: rgba(255,255,255,0.16); color: #ffffff; border: 1.5px solid #ffffff; border-radius: 6px; padding: 6px 14px; font-weight: 800; font-size: 0.92rem; cursor: pointer;">
                    <i class="fa-solid fa-shapes"></i> إضافة شكل
                </button>
            </div>
            @endif
        </div>

        <div id="edit-chair-mode-banner" class="delete-mode-banner" style="display: none; background: rgba(33,150,243,0.16); border-color: rgba(33,150,243,0.55); color: #90caf9;">
            <span><i class="fa-solid fa-pen-to-square"></i> وضع التعديل مفعل — اضغط على أي طاولة أو كرسي لتعديل رقمه</span>
            <button type="button" onclick="toggleChairEditMode(false)" style="background: rgba(255,255,255,0.15); color: #fff; border: none; border-radius: 6px; padding: 3px 10px; cursor: pointer; font-weight: 700;">إغلاق التعديل</button>
        </div>

        {{-- Table Edit Modal (Admin Edit Mode) --}}
        <div id="table-edit-modal" style="display: none; position: fixed; inset: 0; z-index: 10051; background: rgba(0,0,0,0.72); align-items: center; justify-content: center; padding: 16px;">
            <div style="background: #1a1a1a; border: 1px solid #d4af37; border-radius: 14px; padding: 20px; width: 100%; max-width: 380px; box-shadow: 0 12px 40px rgba(0,0,0,0.65);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h3 style="margin: 0; color: #d4af37; font-size: 1.1rem; font-weight: 800;">
                        <i class="fa-solid fa-circle-dot"></i> تعديل رقم الطاولة
                    </h3>
                    <button type="button" onclick="closeTableEditModal()" style="background: none; border: none; color: #aaa; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                <div style="margin-bottom: 16px;">
                    <label style="display: block; color: #ddd; font-size: 0.88rem; font-weight: 700; margin-bottom: 5px;">رقم / اسم الطاولة:</label>
                    <input type="text" id="edit-table-number-input" class="form-control" placeholder="مثال: 1 أو 50" style="background: #111; color: #fff; border: 1px solid #444; border-radius: 8px; padding: 8px 12px; width: 100%;">
                </div>

                <div style="display: flex; gap: 8px;">
                    <button type="button" onclick="saveTableEditModal()" class="btn btn-success" style="flex: 1; font-weight: 800;">
                        <i class="fa-solid fa-check"></i> حفظ التعديل
                    </button>
                    <button type="button" onclick="closeTableEditModal()" class="btn btn-outline" style="flex: 1;">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>

        {{-- Chair Edit Modal (Admin Edit Mode) --}}
        <div id="chair-edit-modal" style="display: none; position: fixed; inset: 0; z-index: 10050; background: rgba(0,0,0,0.72); align-items: center; justify-content: center; padding: 16px;">
            <div style="background: #1a1a1a; border: 1px solid #d4af37; border-radius: 14px; padding: 20px; width: 100%; max-width: 400px; box-shadow: 0 12px 40px rgba(0,0,0,0.65);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h3 style="margin: 0; color: #d4af37; font-size: 1.1rem; font-weight: 800;">
                        <i class="fa-solid fa-chair"></i> تعديل بيانات الكرسي
                    </h3>
                    <button type="button" onclick="closeChairEditModal()" style="background: none; border: none; color: #aaa; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                <div style="margin-bottom: 12px;">
                    <label style="display: block; color: #ddd; font-size: 0.88rem; font-weight: 700; margin-bottom: 5px;">رقم / اسم الكرسي:</label>
                    <input type="text" id="edit-chair-number-input" class="form-control" placeholder="مثال: 1 أو 2" style="background: #111; color: #fff; border: 1px solid #444; border-radius: 8px; padding: 8px 12px; width: 100%;">
                </div>

                <div style="margin-bottom: 16px;">
                    <label style="display: block; color: #ddd; font-size: 0.88rem; font-weight: 700; margin-bottom: 5px;">رقم الطاولة:</label>
                    <select id="edit-chair-table-select" class="form-control" style="background: #111; color: #fff; border: 1px solid #444; border-radius: 8px; padding: 8px 12px; width: 100%;"></select>
                </div>

                <div style="display: flex; gap: 8px;">
                    <button type="button" onclick="saveChairEditModal()" class="btn btn-success" style="flex: 1; font-weight: 800;">
                        <i class="fa-solid fa-check"></i> حفظ التعديل
                    </button>
                    <button type="button" onclick="closeChairEditModal()" class="btn btn-outline" style="flex: 1;">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>

        {{-- Add Shape Modal (Square / Rectangle / Circle) --}}
        <div id="add-shape-modal" style="display: none; position: fixed; inset: 0; z-index: 10055; background: rgba(0,0,0,0.72); align-items: center; justify-content: center; padding: 16px;">
            <div style="background: #1a1a1a; border: 1px solid #ffffff; border-radius: 14px; padding: 20px; width: 100%; max-width: 400px; box-shadow: 0 12px 40px rgba(0,0,0,0.65);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h3 style="margin: 0; color: #ffffff; font-size: 1.1rem; font-weight: 800;">
                        <i class="fa-solid fa-shapes" style="color: #d4af37;"></i> إضافة شكل للخريطة
                    </h3>
                    <button type="button" onclick="closeAddShapeModal()" style="background: none; border: none; color: #aaa; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                <div style="margin-bottom: 12px;">
                    <label style="display: block; color: #ddd; font-size: 0.88rem; font-weight: 700; margin-bottom: 6px;">اختر نوع الشكل:</label>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px;">
                        <button type="button" class="shape-type-btn" data-shape="circle" onclick="selectShapeType('circle')" style="background: #2b2b2b; color: #fff; border: 2px solid #d4af37; border-radius: 8px; padding: 10px 6px; font-weight: 800; cursor: pointer;">
                            <i class="fa-regular fa-circle" style="display: block; font-size: 1.3rem; margin-bottom: 4px;"></i>
                            دائرة
                        </button>
                        <button type="button" class="shape-type-btn" data-shape="square" onclick="selectShapeType('square')" style="background: #222; color: #ccc; border: 1px solid #444; border-radius: 8px; padding: 10px 6px; font-weight: 800; cursor: pointer;">
                            <i class="fa-regular fa-square" style="display: block; font-size: 1.3rem; margin-bottom: 4px;"></i>
                            مربع
                        </button>
                        <button type="button" class="shape-type-btn" data-shape="rectangle" onclick="selectShapeType('rectangle')" style="background: #222; color: #ccc; border: 1px solid #444; border-radius: 8px; padding: 10px 6px; font-weight: 800; cursor: pointer;">
                            <i class="fa-solid fa-rectangle-list" style="display: block; font-size: 1.3rem; margin-bottom: 4px;"></i>
                            مستطيل
                        </button>
                    </div>
                </div>

                <div style="margin-bottom: 16px;">
                    <label style="display: block; color: #ddd; font-size: 0.88rem; font-weight: 700; margin-bottom: 5px;">الاسم داخل الشكل (مثال: عمود):</label>
                    <input type="text" id="add-shape-label-input" class="form-control" placeholder="اكتب الاسم هنا..." style="background: #111; color: #fff; border: 1px solid #444; border-radius: 8px; padding: 8px 12px; width: 100%;">
                </div>

                <div style="display: flex; gap: 8px;">
                    <button type="button" onclick="confirmAddShape()" class="btn btn-success" style="flex: 1; font-weight: 800;">
                        <i class="fa-solid fa-plus"></i> إضافة
                    </button>
                    <button type="button" onclick="closeAddShapeModal()" class="btn btn-outline" style="flex: 1;">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>

        <div id="delete-mode-banner" class="delete-mode-banner" style="display: none;">
            <span id="delete-mode-text"></span>
            <button type="button" onclick="setDeleteMode(null)" style="background: rgba(255,255,255,0.15); color: #fff; border: none; border-radius: 6px; padding: 3px 10px; cursor: pointer; font-weight: 700;">إلغاء</button>
        </div>

        <div class="map-svg-container" style="overflow-x: auto;">
            @php
                $cw = $layout['canvas']['width'] ?? 1800;
                $ch = $layout['canvas']['height'] ?? 1650;
            @endphp
            <svg id="admin-table-map-svg" viewBox="0 80 {{ $cw }} {{ $ch }}" style="min-width: 900px;" xmlns="http://www.w3.org/2000/svg"></svg>
        </div>

        {{-- Selected Item Editor Bar (Label / Rotation / Delete) --}}
        <div id="map-inspector" class="inspector-bar" style="display: none;">
            <span style="color: #d4af37; font-weight: 800; font-size: 0.9rem;">
                <i class="fa-solid fa-sliders"></i> <span id="inspector-type-label">تعديل العنصر</span>:
            </span>
            <div style="display: flex; align-items: center; gap: 6px;">
                <label style="font-size: 0.82rem; color: #ccc;">الرقم / النص:</label>
                <input type="text" id="inspector-label-input" class="form-control" style="width: 110px; min-height: 34px; padding: 4px 8px; font-size: 0.9rem;" oninput="updateSelectedLabel(this.value)">
            </div>

            <div id="inspector-size-controls" style="display: none; align-items: center; gap: 8px; flex-wrap: wrap;">
                <label style="font-size: 0.82rem; color: #ccc;">العرض:</label>
                <input type="range" id="inspector-width-range" min="140" max="1650" step="5" value="900" oninput="setStageSize('width', this.value)" style="width: 100px; accent-color: #ff6a00;">
                <span id="inspector-width-val" style="font-size: 0.8rem; color: #ff9800; min-width: 36px;">900</span>
                <label style="font-size: 0.82rem; color: #ccc;">الارتفاع:</label>
                <input type="range" id="inspector-height-range" min="50" max="500" step="5" value="110" oninput="setStageSize('height', this.value)" style="width: 90px; accent-color: #ff6a00;">
                <span id="inspector-height-val" style="font-size: 0.8rem; color: #ff9800; min-width: 32px;">110</span>
            </div>

            <div id="inspector-rotation-controls" style="display: none; align-items: center; gap: 6px; flex-wrap: wrap;">
                <label style="font-size: 0.82rem; color: #ccc;">التدوير:</label>
                <button type="button" onclick="rotateSelected(-15)" class="btn btn-sm" style="background: #2a2a2a; color: #fff; min-height: 32px; padding: 2px 10px;">-15°</button>
                <input type="range" id="inspector-rotation-range" min="-180" max="180" step="1" value="0" oninput="setSelectedRotation(this.value)" style="width: 110px; accent-color: #d4af37;">
                <button type="button" onclick="rotateSelected(15)" class="btn btn-sm" style="background: #2a2a2a; color: #fff; min-height: 32px; padding: 2px 10px;">+15°</button>
                <span id="inspector-rotation-val" style="font-size: 0.82rem; color: #d4af37; min-width: 38px;">0°</span>
                <button type="button" onclick="setSelectedRotation(0)" class="btn btn-sm" style="background: #2a2a2a; color: #aaa; min-height: 32px; padding: 2px 8px;">0°</button>
                <button type="button" onclick="setSelectedRotation(90)" class="btn btn-sm" style="background: #2a2a2a; color: #aaa; min-height: 32px; padding: 2px 8px;">90°</button>
                <button type="button" onclick="setSelectedRotation(-90)" class="btn btn-sm" style="background: #2a2a2a; color: #aaa; min-height: 32px; padding: 2px 8px;">-90°</button>
            </div>

            <div id="inspector-chair-spacing-controls" style="display: none; align-items: center; gap: 8px; flex-wrap: wrap;">
                <label style="font-size: 0.82rem; color: #ccc;">المسافة بين الكراسي:</label>
                <input type="range" id="inspector-chair-spacing-range" min="48" max="150" step="2" value="72" oninput="setSelectedTableChairsSpacing(this.value)" style="width: 100px; accent-color: #00e676;">
                <span id="inspector-chair-spacing-val" style="font-size: 0.8rem; color: #69f0ae; min-width: 34px;">72</span>
            </div>

            <div id="inspector-nudge-controls" style="display: flex; align-items: center; gap: 4px;">
                <label style="font-size: 0.82rem; color: #ccc; margin-left: 4px;">الاتجاه:</label>
                <button type="button" onclick="nudgeSelected(5, 0)" class="btn btn-sm" style="background:#2a2a2a;color:#fff;min-height:30px;padding:2px 8px;" title="يمين"><i class="fa-solid fa-arrow-right"></i></button>
                <button type="button" onclick="nudgeSelected(-5, 0)" class="btn btn-sm" style="background:#2a2a2a;color:#fff;min-height:30px;padding:2px 8px;" title="يسار"><i class="fa-solid fa-arrow-left"></i></button>
                <button type="button" onclick="nudgeSelected(0, -5)" class="btn btn-sm" style="background:#2a2a2a;color:#fff;min-height:30px;padding:2px 8px;" title="أعلى"><i class="fa-solid fa-arrow-up"></i></button>
                <button type="button" onclick="nudgeSelected(0, 5)" class="btn btn-sm" style="background:#2a2a2a;color:#fff;min-height:30px;padding:2px 8px;" title="أسفل"><i class="fa-solid fa-arrow-down"></i></button>
            </div>

            <button type="button" id="inspector-delete-btn" onclick="deleteCurrentlySelected()" class="btn btn-sm btn-danger" style="margin-right: auto; min-height: 34px; padding: 4px 12px;">
                <i class="fa-solid fa-trash"></i> حذف المحدد
            </button>
        </div>
    </div>

    {{-- Livewire-synced statuses & layout bridge --}}
    <div id="map-statuses-sync" data-section="{{ $activeSection }}" data-statuses='@json($chairStatuses)' data-bookings='@json($chairBookings)' data-table-statuses='@json($tableStatuses)' data-table-bookings='@json($tableBookings)' data-layout='@json($layout)' style="display: none;"></div>

    {{-- Table Bookings List Modal (when clicking a booked table with multiple chair bookings) --}}
    @if($showTableBookingsModal)
        <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 16px;">
            <div class="card" style="width: 100%; max-width: 480px; border: 2px solid #d4af37; border-radius: 16px; padding: 1.4rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <h3 style="margin: 0; color: #d4af37; font-size: 1.15rem; font-weight: 800;">
                        <i class="fa-solid fa-list-check"></i> حجوزات طاولة ({{ $selectedTableModalLabel }})
                    </h3>
                    <button type="button" wire:click="closeTableBookingsModal" style="background: none; border: none; color: #aaa; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px; max-height: 55vh; overflow-y: auto; margin-bottom: 12px;">
                    @foreach($selectedTableBookingsList as $tb)
                        <div style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; padding: 10px 12px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                            <div>
                                <div style="font-weight: 800; color: #fff; font-size: 0.95rem;">
                                    {{ $tb['customer_name'] }}
                                    @if(!empty($tb['chair_label']))
                                        <span style="color: #d4af37; font-size: 0.82rem;">({{ $tb['chair_label'] }})</span>
                                    @endif
                                </div>
                                <div style="font-size: 0.8rem; color: #aaa;" dir="ltr">{{ $tb['customer_phone'] }}</div>
                                @if(!empty($tb['admin_notes']))
                                    <div style="font-size: 0.78rem; color: #81c784; margin-top: 2px;">{{ $tb['admin_notes'] }}</div>
                                @endif
                            </div>
                            <div style="display: flex; gap: 6px; flex-shrink: 0;">
                                @php
                                    $tbId = $tb['id'] ?? 'null';
                                    $tbChairId = $tb['chair_id'] ?? 'null';
                                    $tbTableId = $tb['table_id'] ?? 'null';
                                    $tbChairLabel = addslashes($tb['chair_label'] ?? $selectedTableModalLabel);
                                    $tbCustName = addslashes($tb['customer_name'] ?? '');
                                    $tbNotes = addslashes($tb['admin_notes'] ?? '');
                                @endphp
                                <button type="button" wire:click="editBookingFromTableModal({{ $tbId }}, '{{ $tbChairLabel }}', {{ $tbChairId }}, {{ $tbTableId }}, '{{ $tbCustName }}', '{{ $tbNotes }}')" class="btn btn-sm btn-warning" title="تعديل">
                                    <i class="fa-solid fa-pen"></i> تعديل
                                </button>
                                <button type="button" wire:click="deleteBookingFromTableModal({{ $tbId }}, {{ $tbChairId }})" wire:confirm="هل أنت متأكد من حذف هذا الحجز وتحرير الكرسي؟" class="btn btn-sm btn-danger" title="حذف">
                                    <i class="fa-solid fa-trash"></i> حذف
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" wire:click="closeTableBookingsModal" class="btn btn-outline" style="width: 100%;">إغلاق</button>
            </div>
        </div>
    @endif

    {{-- Customer Booking Modal (Add / Edit / Delete) --}}
    @if($showBookingModal)
        <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 16px;">
            <div class="card" style="width: 100%; max-width: 430px; border: 2px solid #d4af37; border-radius: 16px; padding: 1.4rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <h3 style="margin: 0; color: #d4af37; font-size: 1.15rem; font-weight: 800;">
                        <i class="fa-solid fa-chair"></i>
                        {{ ($editingBookingId || $isLiveOccupiedMode) ? "تعديل / حذف حجز" : "حجز للعميل" }}
                    </h3>
                    <button type="button" wire:click="closeBookingModal" style="background: none; border: none; color: #aaa; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>

                <div style="background: rgba(212,175,55,0.08); border: 1px solid rgba(212,175,55,0.35); border-radius: 10px; padding: 8px 12px; margin-bottom: 12px; display: flex; flex-wrap: wrap; gap: 10px; font-size: 0.86rem; font-weight: 800;">
                    <span><i class="fa-solid fa-layer-group" style="color: #d4af37;"></i> الصالة: <span style="color: #fff;">{{ $activeSection }}</span></span>
                    <span><i class="fa-solid fa-circle" style="color: #cca229;"></i> الطاولة: <span style="color: #fff;">{{ $bookingTableNumber ?: '-' }}</span></span>
                    <span><i class="fa-solid fa-chair" style="color: #69f0ae;"></i> الكرسي: <span style="color: #fff;">{{ $bookingChairNumber !== '' ? ($bookingTableNumber . '-' . $bookingChairNumber) : 'الطاولة كاملة' }}</span></span>
                </div>

                <div style="margin-bottom: 10px; position: relative;">
                    <label class="form-label">رقم الجوال *</label>
                    <input type="tel" wire:model.live.debounce.300ms="bookingCustomerPhone" dir="ltr" class="form-control" placeholder="05xxxxxxxx" autofocus>
                    @error('bookingCustomerPhone') <span style="color: #ef5350; font-size: 0.78rem;">{{ $message }}</span> @enderror

                    @if(!empty($foundCustomers))
                        <div style="position: absolute; left: 0; right: 0; top: 100%; z-index: 20; background: #1e1e1e; border: 1px solid #d4af37; border-radius: 8px; margin-top: 2px; max-height: 150px; overflow-y: auto;">
                            @foreach($foundCustomers as $fc)
                                <button type="button" wire:click="selectBookingCustomer({{ $fc['id'] }})" style="width: 100%; text-align: right; padding: 7px 10px; background: none; border: none; border-bottom: 1px solid #2a2a2a; color: #fff; cursor: pointer; display: flex; justify-content: space-between; font-size: 0.85rem;">
                                    <span>{{ $fc['name'] }}</span>
                                    <span dir="ltr" style="color: #d4af37;">{{ $fc['phone'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div style="margin-bottom: 10px;">
                    <label class="form-label">اسم العميل *</label>
                    <input type="text" wire:model="bookingCustomerName" class="form-control" placeholder="اكتب اسم العميل...">
                    @error('bookingCustomerName') <span style="color: #ef5350; font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div style="margin-bottom: 10px;">
                    <label class="form-label">الجنس</label>
                    <div style="display: flex; gap: 10px;">
                        <label style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; background: rgba(255,255,255,0.04); border: 1px solid var(--border-color); padding: 8px; border-radius: 8px; cursor: pointer;">
                            <input type="radio" wire:model="bookingCustomerGender" value="ذكر"> ذكر
                        </label>
                        <label style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; background: rgba(255,255,255,0.04); border: 1px solid var(--border-color); padding: 8px; border-radius: 8px; cursor: pointer;">
                            <input type="radio" wire:model="bookingCustomerGender" value="أنثى"> أنثى
                        </label>
                    </div>
                </div>

                <div style="margin-bottom: 14px;">
                    <label class="form-label">ملاحظات (اختياري)</label>
                    <input type="text" wire:model="bookingNotes" class="form-control" placeholder="ملاحظة للحجز...">
                </div>

                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" wire:click="confirmChairBooking" class="btn btn-success" style="flex: 2;">
                        <i class="fa-solid fa-check"></i> {{ ($editingBookingId || $isLiveOccupiedMode) ? 'حفظ التعديل' : 'تأكيد الحجز' }}
                    </button>
                    @if(($editingBookingId || $isLiveOccupiedMode) && $canManageBookings)
                        <button type="button" wire:click="deleteChairBooking" wire:confirm="هل أنت متأكد من حذف هذا الحجز وتحرير الكرسي؟" class="btn btn-danger" style="flex: 1;">
                            <i class="fa-solid fa-trash"></i> حذف
                        </button>
                    @endif
                    <button type="button" wire:click="closeBookingModal" class="btn btn-outline" style="flex: 1;">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($showAddSectionModal)
        <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 16px;">
            <div class="card" style="width: 100%; max-width: 390px; border: 2px solid #00c853; border-radius: 16px; padding: 1.4rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <h3 style="margin: 0; color: #69f0ae; font-size: 1.15rem; font-weight: 800;">
                        <i class="fa-solid fa-plus-circle"></i> إضافة صالة جديدة
                    </h3>
                    <button type="button" wire:click="$set('showAddSectionModal', false)" style="background: none; border: none; color: #aaa; font-size: 1.4rem; cursor: pointer;">&times;</button>
                </div>
                <div style="margin-bottom: 12px;">
                    <label class="form-label">اسم الصالة / القسم *</label>
                    <input type="text" wire:model="newSectionName" class="form-control" placeholder="مثال: صالة VIP أو التيراس..." autofocus>
                    @error('newSectionName') <span style="color: #ef5350; font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" wire:click="addNewSection" class="btn btn-success" style="flex: 2;">
                        <i class="fa-solid fa-check"></i> إضافة الصالة
                    </button>
                    <button type="button" wire:click="$set('showAddSectionModal', false)" class="btn btn-outline" style="flex: 1;">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>
    @endif

    <script>
        (function () {
            const SVG_NS = 'http://www.w3.org/2000/svg';
            const CAN_MOVE_EDIT = @json($canMoveEdit);
            const CAN_ADD_DELETE = @json($canAddDelete);
            const CAN_MANAGE_BOOKINGS = @json($canManageBookings);
            const CAN_BOOK = @json($canBook);
            let mapData = @json($layout);
            let currentSection = @json($activeSection);
            let chairStatuses = @json($chairStatuses);
            let chairBookings = @json($chairBookings);
            let tableStatuses = @json($tableStatuses);
            let tableBookings = @json($tableBookings);
            let selected = null; // { type: 'table'|'chair'|'stage', id: string }
            let deleteMode = null; // null | 'table' | 'chair'
            let chairEditMode = false;
            let editingChairMapId = null;
            let editingTableMapId = null;
            let dragging = null; // { type, id, offsetX, offsetY }
            let saveTimeout = null;

            const svg = document.getElementById('admin-table-map-svg');
            const statusEl = document.getElementById('map-save-status');

            function setStatus(text, color) {
                if (!statusEl) return;
                statusEl.style.color = color;
                statusEl.innerHTML = text;
            }

            function scheduleSave() {
                setStatus('<i class="fa-solid fa-spinner fa-spin"></i> جاري الحفظ...', '#ffb74d');
                clearTimeout(saveTimeout);
                saveTimeout = setTimeout(() => {
                    @this.call('saveLayout', mapData).then(() => {
                        setStatus('<i class="fa-solid fa-circle-check"></i> تم الحفظ تلقائياً', '#81c784');
                    });
                }, 350);
            }

            window.manualSaveMap = function () {
                clearTimeout(saveTimeout);
                setStatus('<i class="fa-solid fa-spinner fa-spin"></i> جاري الحفظ...', '#ffb74d');
                @this.call('saveLayout', mapData).then(() => {
                    setStatus('<i class="fa-solid fa-circle-check"></i> تم الحفظ بنجاح', '#81c784');
                });
            };

            window.confirmResetAllGreen = function () {
                if (!confirm('هل تريد إعادة تعيين جميع الطاولات والكراسي في هذه الصالة لتصبح متاحة (خضراء)؟')) {
                    return;
                }
                setStatus('<i class="fa-solid fa-spinner fa-spin"></i> جاري إعادة التعيين...', '#ffb74d');
                @this.call('resetSectionStatuses');
            };

            window.toggleChairEditMode = function (forceVal) {
                if (typeof forceVal === 'boolean') {
                    chairEditMode = forceVal;
                } else {
                    chairEditMode = !chairEditMode;
                }
                if (chairEditMode) {
                    setDeleteMode(null);
                }
                const btn = document.getElementById('btn-edit-chair-mode');
                const banner = document.getElementById('edit-chair-mode-banner');
                if (btn) {
                    btn.style.background = chairEditMode ? '#2196f3' : 'rgba(33,150,243,0.2)';
                    btn.style.color = chairEditMode ? '#ffffff' : '#64b5f6';
                }
                if (banner) {
                    banner.style.display = chairEditMode ? 'flex' : 'none';
                }
            };

            window.openTableEditModal = function (tableMapId) {
                const t = findItem('table', tableMapId);
                if (!t) return;
                editingTableMapId = tableMapId;
                const numInput = document.getElementById('edit-table-number-input');
                const modal = document.getElementById('table-edit-modal');
                if (!numInput || !modal) return;
                numInput.value = t.label || '';
                modal.style.display = 'flex';
            };

            window.closeTableEditModal = function () {
                const modal = document.getElementById('table-edit-modal');
                if (modal) modal.style.display = 'none';
                editingTableMapId = null;
            };

            window.saveTableEditModal = function () {
                if (!editingTableMapId) return;
                const t = findItem('table', editingTableMapId);
                if (!t) return;
                const newLabel = (document.getElementById('edit-table-number-input')?.value || '').trim();
                if (!newLabel) {
                    alert('يرجى إدخال رقم أو اسم الطاولة');
                    return;
                }
                const oldLabel = String(t.label || '');
                setStatus('<i class="fa-solid fa-spinner fa-spin"></i> جاري تعديل الطاولة...', '#ffb74d');
                @this.call('updateMapTableDetails', t.table_id ?? null, oldLabel, newLabel).then((res) => {
                    if (res) {
                        if (res.table_id) t.table_id = res.table_id;
                        if (res.label) t.label = res.label;
                    } else {
                        t.label = newLabel;
                    }
                    // Update linked chairs' label prefix (e.g. oldLabel-1 -> newLabel-1)
                    mapData.chairs.forEach(c => {
                        const belongsById = t.table_id && c.table_id && Number(c.table_id) === Number(t.table_id);
                        const belongsByPrefix = oldLabel !== '' && String(c.label || '').startsWith(oldLabel + '-');
                        if (belongsById || belongsByPrefix) {
                            const cPart = String(c.label || '').includes('-')
                                ? String(c.label).split('-').slice(1).join('-')
                                : String(c.label || '');
                            if (cPart !== '') {
                                c.label = t.label + '-' + cPart;
                            }
                            if (t.table_id) c.table_id = t.table_id;
                        }
                    });
                    closeTableEditModal();
                    renderMap();
                    scheduleSave();
                });
            };

            window.openChairEditModal = function (chairId) {
                const c = findItem('chair', chairId);
                if (!c) return;
                editingChairMapId = chairId;

                const numInput = document.getElementById('edit-chair-number-input');
                const tblSelect = document.getElementById('edit-chair-table-select');
                const modal = document.getElementById('chair-edit-modal');
                if (!numInput || !tblSelect || !modal) return;

                let lbl = String(c.label || '');
                let currentTablePrefix = '';
                let chairNum = lbl;
                if (lbl.includes('-')) {
                    const parts = lbl.split('-');
                    currentTablePrefix = parts[0];
                    chairNum = parts.slice(1).join('-');
                }
                numInput.value = chairNum;

                tblSelect.innerHTML = '';
                const sortedTables = [...(mapData.tables || [])].sort((a, b) => {
                    const na = parseInt(a.label, 10);
                    const nb = parseInt(b.label, 10);
                    if (!isNaN(na) && !isNaN(nb)) return na - nb;
                    return String(a.label || '').localeCompare(String(b.label || ''));
                });

                sortedTables.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = t.id;
                    opt.textContent = 'طاولة ' + (t.label || '');
                    const matchById = c.table_id && t.table_id && Number(c.table_id) === Number(t.table_id);
                    const matchByLbl = !matchById && currentTablePrefix && String(t.label) === String(currentTablePrefix);
                    if (matchById || matchByLbl) {
                        opt.selected = true;
                    }
                    tblSelect.appendChild(opt);
                });

                modal.style.display = 'flex';
            };

            window.closeChairEditModal = function () {
                const modal = document.getElementById('chair-edit-modal');
                if (modal) modal.style.display = 'none';
                editingChairMapId = null;
            };

            window.saveChairEditModal = function () {
                if (!editingChairMapId) return;
                const c = findItem('chair', editingChairMapId);
                if (!c) return;

                const numInput = document.getElementById('edit-chair-number-input');
                const tblSelect = document.getElementById('edit-chair-table-select');
                const newChairNum = (numInput?.value || '').trim();
                const targetTableMapId = tblSelect?.value || '';
                const targetTable = findItem('table', targetTableMapId);

                if (!newChairNum) {
                    alert('يرجى إدخال رقم أو اسم الكرسي');
                    return;
                }

                const newTableId = targetTable ? (targetTable.table_id ?? null) : (c.table_id ?? null);
                const newTableLabel = targetTable ? String(targetTable.label || '') : '';

                setStatus('<i class="fa-solid fa-spinner fa-spin"></i> جاري تعديل الكرسي...', '#ffb74d');
                @this.call('updateMapChairDetails', c.chair_id ?? null, c.table_id ?? null, newTableId, newTableLabel, newChairNum).then((res) => {
                    if (res) {
                        if (res.chair_id) c.chair_id = res.chair_id;
                        if (res.table_id) {
                            c.table_id = res.table_id;
                            if (targetTable && !targetTable.table_id) {
                                targetTable.table_id = res.table_id;
                            }
                        }
                        if (res.label) c.label = res.label;
                    } else if (newTableLabel) {
                        c.label = newTableLabel + '-' + newChairNum;
                        c.table_id = newTableId;
                    } else {
                        c.label = newChairNum;
                    }
                    closeChairEditModal();
                    renderMap();
                    scheduleSave();
                });
            };

            window.copyPublicMapUrl = function () {
                const url = @json($publicUrl);
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(() => {
                        alert('تم نسخ الرابط المستقل:\n' + url);
                    });
                } else {
                    prompt('انسخ الرابط المستقل:', url);
                }
            };

            function getSvgPoint(evt) {
                const clientX = evt.touches ? evt.touches[0].clientX : evt.clientX;
                const clientY = evt.touches ? evt.touches[0].clientY : evt.clientY;
                const pt = svg.createSVGPoint();
                pt.x = clientX;
                pt.y = clientY;
                return pt.matrixTransform(svg.getScreenCTM().inverse());
            }

            function createEl(tag, attrs = {}) {
                const el = document.createElementNS(SVG_NS, tag);
                for (const [k, v] of Object.entries(attrs)) {
                    el.setAttribute(k, v);
                }
                return el;
            }

            function buildChairIcon(label, isSelected, status) {
                const g = createEl('g');
                const isOrdered = status === 'ordered';
                const isBooked = status && status !== 'available' && !isOrdered;
                const fill = isOrdered ? '#e53935' : (isBooked ? '#ff9800' : '#00c853');
                const backFill = isOrdered ? '#c62828' : (isBooked ? '#e65100' : '#00a844');
                const textColor = '#ffffff';

                g.appendChild(createEl('rect', {
                    x: -24, y: -22, width: 48, height: 42, rx: 7,
                    fill: fill, stroke: isSelected ? '#00ff3c' : '#222222', 'stroke-width': isSelected ? 3 : 2
                }));
                // Left armrest
                g.appendChild(createEl('rect', {
                    x: -26, y: -16, width: 8, height: 34, rx: 4,
                    fill: fill, stroke: '#222222', 'stroke-width': 1.8
                }));
                // Right armrest
                g.appendChild(createEl('rect', {
                    x: 18, y: -16, width: 8, height: 34, rx: 4,
                    fill: fill, stroke: '#222222', 'stroke-width': 1.8
                }));
                // Bottom backrest cushion
                g.appendChild(createEl('rect', {
                    x: -20, y: 12, width: 40, height: 10, rx: 4,
                    fill: backFill, stroke: '#222222', 'stroke-width': 1.8
                }));
                // Small cushion accent
                g.appendChild(createEl('ellipse', {
                    cx: 4, cy: 7, rx: 9, ry: 5,
                    fill: fill, stroke: '#333333', 'stroke-width': 1.4
                }));

                if (label) {
                    const txt = createEl('text', {
                        x: 0, y: -1,
                        'text-anchor': 'middle',
                        'dominant-baseline': 'central',
                        fill: textColor,
                        'font-size': '15',
                        'font-weight': '800',
                        'font-family': 'Tajawal, sans-serif',
                        'pointer-events': 'none'
                    });
                    txt.textContent = label;
                    g.appendChild(txt);
                }
                return g;
            }

            function renderMap() {
                const cw = (mapData.canvas && mapData.canvas.width) ? mapData.canvas.width : 1800;
                const ch = (mapData.canvas && mapData.canvas.height) ? mapData.canvas.height : 1650;
                let vbMinX = 0, vbMaxX = cw, vbMinY = 80, vbMaxY = 80 + ch;
                (mapData.tables || []).forEach(t => {
                    const tx = parseFloat(t.x) || 0, ty = parseFloat(t.y) || 0;
                    vbMinX = Math.min(vbMinX, tx - 60);
                    vbMaxX = Math.max(vbMaxX, tx + 60);
                    vbMinY = Math.min(vbMinY, ty - 60);
                    vbMaxY = Math.max(vbMaxY, ty + 60);
                });
                (mapData.chairs || []).forEach(c => {
                    const cx = parseFloat(c.x) || 0, cy = parseFloat(c.y) || 0;
                    vbMinX = Math.min(vbMinX, cx - 50);
                    vbMaxX = Math.max(vbMaxX, cx + 50);
                    vbMinY = Math.min(vbMinY, cy - 50);
                    vbMaxY = Math.max(vbMaxY, cy + 50);
                });
                (mapData.shapes || []).forEach(s => {
                    const sx = parseFloat(s.x) || 0, sy = parseFloat(s.y) || 0;
                    const sw = (parseFloat(s.width) || 90) / 2 + 20, sh = (parseFloat(s.height) || 90) / 2 + 20;
                    vbMinX = Math.min(vbMinX, sx - sw);
                    vbMaxX = Math.max(vbMaxX, sx + sw);
                    vbMinY = Math.min(vbMinY, sy - sh);
                    vbMaxY = Math.max(vbMaxY, sy + sh);
                });
                svg.setAttribute('viewBox', `${Math.round(vbMinX)} ${Math.round(vbMinY)} ${Math.round(vbMaxX - vbMinX)} ${Math.round(vbMaxY - vbMinY)}`);
                svg.innerHTML = '';

                // 0. Custom Thin Colored Lines
                if (!Array.isArray(mapData.lines)) mapData.lines = [];
                mapData.lines.forEach((ln) => {
                    const lineEl = createEl('line', {
                        x1: ln.x1, y1: ln.y1, x2: ln.x2, y2: ln.y2,
                        stroke: ln.color || '#d4af37',
                        'stroke-width': ln.width || 2,
                        'stroke-linecap': 'round',
                        style: (CAN_MOVE_EDIT && deleteMode === 'line') ? 'cursor: pointer;' : ''
                    });
                    if (CAN_MOVE_EDIT && deleteMode === 'line') {
                        lineEl.addEventListener('mousedown', (e) => {
                            e.stopPropagation();
                            mapData.lines = mapData.lines.filter(item => item.id !== ln.id);
                            renderMap();
                            scheduleSave();
                        });
                    }
                    svg.appendChild(lineEl);
                });

                // 0b. Custom White Shapes (Square / Rectangle / Circle)
                if (!Array.isArray(mapData.shapes)) mapData.shapes = [];
                mapData.shapes.forEach((sh) => {
                    const shW = parseFloat(sh.width) || 90;
                    const shH = parseFloat(sh.height) || 90;
                    const shRot = parseFloat(sh.rotation) || 0;
                    const isShSel = selected && selected.type === 'shape' && selected.id === sh.id;
                    const shG = createEl('g', {
                        class: CAN_MOVE_EDIT ? 'map-draggable' : '',
                        transform: `translate(${sh.x ?? 900}, ${sh.y ?? 450}) rotate(${shRot})`,
                        style: CAN_MOVE_EDIT ? 'cursor: grab;' : ''
                    });

                    if (sh.type === 'circle') {
                        const r = Math.max(20, Math.min(shW, shH) / 2);
                        shG.appendChild(createEl('circle', {
                            cx: 0, cy: 0, r: r,
                            fill: '#ffffff',
                            stroke: isShSel ? '#00ff3c' : '#222222',
                            'stroke-width': isShSel ? 4 : 2
                        }));
                    } else {
                        shG.appendChild(createEl('rect', {
                            x: -shW / 2, y: -shH / 2,
                            width: shW, height: shH,
                            rx: 8,
                            fill: '#ffffff',
                            stroke: isShSel ? '#00ff3c' : '#222222',
                            'stroke-width': isShSel ? 4 : 2
                        }));
                    }

                    if (sh.label) {
                        const lblLen = Math.max(1, String(sh.label).length);
                        const maxByH = shH * 0.42;
                        const maxByW = (shW * 0.85) / (lblLen * 0.62);
                        const dynSize = Math.max(8, Math.min(96, Math.round(Math.min(maxByH, maxByW))));
                        const shTxt = createEl('text', {
                            x: 0, y: 0,
                            'text-anchor': 'middle',
                            'dominant-baseline': 'central',
                            fill: '#111111',
                            'font-size': dynSize,
                            'font-weight': '800',
                            'font-family': 'Tajawal, sans-serif',
                            'pointer-events': 'none'
                        });
                        shTxt.textContent = sh.label;
                        shG.appendChild(shTxt);
                    }

                    if (CAN_MOVE_EDIT) {
                        shG.addEventListener('mousedown', (e) => onItemDown(e, 'shape', sh.id));
                        shG.addEventListener('touchstart', (e) => onItemDown(e, 'shape', sh.id), { passive: false });
                    }
                    if (isShSel && CAN_MOVE_EDIT) {
                        shG.appendChild(createEl('rect', {
                            x: -shW / 2, y: -shH / 2, width: shW, height: shH,
                            fill: 'none', stroke: '#00ff3c', 'stroke-width': 2, 'stroke-dasharray': '5 3',
                            'pointer-events': 'none'
                        }));
                        const shCorners = [
                            { hx: -shW / 2, hy: -shH / 2, cursor: 'nwse-resize' },
                            { hx: shW / 2, hy: -shH / 2, cursor: 'nesw-resize' },
                            { hx: -shW / 2, hy: shH / 2, cursor: 'nesw-resize' },
                            { hx: shW / 2, hy: shH / 2, cursor: 'nwse-resize' }
                        ];
                        shCorners.forEach((c) => {
                            const h = createEl('rect', {
                                x: c.hx - 8, y: c.hy - 8, width: 16, height: 16, rx: 4,
                                fill: '#00ff3c', stroke: '#000', 'stroke-width': 2,
                                style: `cursor: ${c.cursor};`
                            });
                            h.addEventListener('mousedown', (e) => onShapeHandleDown(e, sh.id, 'resize'));
                            h.addEventListener('touchstart', (e) => onShapeHandleDown(e, sh.id, 'resize'), { passive: false });
                            shG.appendChild(h);
                        });
                        shG.appendChild(createEl('line', {
                            x1: 0, y1: -shH / 2, x2: 0, y2: -shH / 2 - 26,
                            stroke: '#00ff3c', 'stroke-width': 2, 'pointer-events': 'none'
                        }));
                        const shRotHandle = createEl('circle', {
                            cx: 0, cy: -shH / 2 - 30, r: 9,
                            fill: '#00ff3c', stroke: '#000', 'stroke-width': 2,
                            style: 'cursor: grab;'
                        });
                        shRotHandle.addEventListener('mousedown', (e) => onShapeHandleDown(e, sh.id, 'rotate'));
                        shRotHandle.addEventListener('touchstart', (e) => onShapeHandleDown(e, sh.id, 'rotate'), { passive: false });
                        shG.appendChild(shRotHandle);
                    }
                    svg.appendChild(shG);
                });

                if (drawingLine) {
                    svg.appendChild(createEl('line', {
                        x1: drawingLine.x1, y1: drawingLine.y1, x2: drawingLine.x2, y2: drawingLine.y2,
                        stroke: drawingLine.color, 'stroke-width': drawingLine.width,
                        'stroke-dasharray': '5 4', 'stroke-linecap': 'round', 'pointer-events': 'none'
                    }));
                }

                // 1. Stage (centered transform for smooth rotation & corner resizing)
                const st = mapData.stage;
                if (st && !st.hidden) {
                const sw = parseFloat(st.width) || 900;
                const sh = parseFloat(st.height) || 110;
                const srot = parseFloat(st.rotation) || 0;
                const scx = (parseFloat(st.x) || 450) + sw / 2;
                const scy = (parseFloat(st.y) || 110) + sh / 2;
                const isStageSel = selected && selected.type === 'stage';

                const stageG = createEl('g', {
                    class: 'map-draggable',
                    transform: `translate(${scx}, ${scy}) rotate(${srot})`
                });
                const stageRect = createEl('rect', {
                    x: -sw / 2, y: -sh / 2, width: sw, height: sh, rx: Math.min(sw, sh) / 2,
                    fill: '#ff6a00',
                    stroke: isStageSel ? '#00ff3c' : 'none',
                    'stroke-width': 3
                });
                const stageText = createEl('text', {
                    x: 0, y: 0,
                    'text-anchor': 'middle',
                    'dominant-baseline': 'central',
                    fill: '#ffffff',
                    'font-size': Math.max(18, Math.min(46, Math.round(sh * 0.34))),
                    'font-weight': '800',
                    'font-family': 'Tajawal, sans-serif',
                    'pointer-events': 'none'
                });
                stageText.textContent = st.label || 'المسرح';
                stageG.appendChild(stageRect);
                stageG.appendChild(stageText);
                stageG.addEventListener('mousedown', (e) => onItemDown(e, 'stage', 'stage'));
                stageG.addEventListener('touchstart', (e) => onItemDown(e, 'stage', 'stage'), { passive: false });

                if (isStageSel) {
                    // Selection bounding box
                    stageG.appendChild(createEl('rect', {
                        x: -sw / 2, y: -sh / 2, width: sw, height: sh,
                        fill: 'none', stroke: '#00ff3c', 'stroke-width': 2, 'stroke-dasharray': '6 4',
                        'pointer-events': 'none'
                    }));

                    // 4 Corner Resize Handles
                    const corners = [
                        { hx: -sw / 2, hy: -sh / 2, cursor: 'nwse-resize' },
                        { hx: sw / 2, hy: -sh / 2, cursor: 'nesw-resize' },
                        { hx: -sw / 2, hy: sh / 2, cursor: 'nesw-resize' },
                        { hx: sw / 2, hy: sh / 2, cursor: 'nwse-resize' }
                    ];
                    corners.forEach((c) => {
                        const h = createEl('rect', {
                            x: c.hx - 8, y: c.hy - 8, width: 16, height: 16, rx: 3,
                            fill: '#00ff3c', stroke: '#000', 'stroke-width': 2,
                            style: `cursor: ${c.cursor}`
                        });
                        h.addEventListener('mousedown', (e) => onStageHandleDown(e, 'resize'));
                        h.addEventListener('touchstart', (e) => onStageHandleDown(e, 'resize'), { passive: false });
                        stageG.appendChild(h);
                    });

                    // Top Rotation Handle
                    stageG.appendChild(createEl('line', {
                        x1: 0, y1: -sh / 2, x2: 0, y2: -sh / 2 - 36,
                        stroke: '#00ff3c', 'stroke-width': 2.5, 'pointer-events': 'none'
                    }));
                    const rotKnob = createEl('circle', {
                        cx: 0, cy: -sh / 2 - 38, r: 10,
                        fill: '#ffeb3b', stroke: '#000', 'stroke-width': 2,
                        style: 'cursor: grab'
                    });
                    rotKnob.addEventListener('mousedown', (e) => onStageHandleDown(e, 'rotate'));
                    rotKnob.addEventListener('touchstart', (e) => onStageHandleDown(e, 'rotate'), { passive: false });
                    stageG.appendChild(rotKnob);
                }

                svg.appendChild(stageG);
                }

                // 2. Tables
                mapData.tables.forEach((t) => {
                    const isSel = selected && selected.type === 'table' && selected.id === t.id;
                    const tSt = tableStatuses[t.id] || 'available';
                    const isTableOrdered = tSt === 'ordered';
                    const isTableBooked = (tSt === 'booked') || !!(tableBookings[t.id] && tableBookings[t.id].length > 0 && !isTableOrdered);
                    const tblFill = isTableOrdered ? '#b71c1c' : (isTableBooked ? '#ff9800' : '#cca229');
                    const tblStroke = isSel ? '#00ff3c' : (deleteMode ? '#ff4081' : (isTableOrdered ? '#ff5252' : (isTableBooked ? '#ffb74d' : 'none')));
                    const g = createEl('g', {
                        class: CAN_MOVE_EDIT ? 'map-draggable' : '',
                        style: (!CAN_MOVE_EDIT && CAN_BOOK) ? 'cursor: pointer;' : '',
                        transform: `translate(${t.x}, ${t.y})`
                    });
                    g.appendChild(createEl('circle', {
                        cx: 0, cy: 0, r: 36,
                        fill: tblFill,
                        stroke: tblStroke,
                        'stroke-width': (isSel || deleteMode || isTableOrdered || isTableBooked) ? 3.5 : 0
                    }));
                    if (t.label) {
                        const txt = createEl('text', {
                            x: 0, y: 1,
                            'text-anchor': 'middle',
                            'dominant-baseline': 'central',
                            fill: '#ffffff',
                            'font-size': '24',
                            'font-weight': '800',
                            'font-family': 'Tajawal, sans-serif',
                            'pointer-events': 'none'
                        });
                        txt.textContent = t.label;
                        g.appendChild(txt);
                    }
                    g.addEventListener('mousedown', (e) => onItemDown(e, 'table', t.id));
                    g.addEventListener('touchstart', (e) => onItemDown(e, 'table', t.id), { passive: false });
                    svg.appendChild(g);
                });

                // 3. Chairs
                mapData.chairs.forEach((c) => {
                    const isSel = selected && selected.type === 'chair' && selected.id === c.id;
                    const st = chairStatuses[c.id] || 'available';
                    const g = createEl('g', {
                        class: CAN_MOVE_EDIT ? 'map-draggable' : '',
                        style: CAN_BOOK && !CAN_MOVE_EDIT ? 'cursor: pointer;' : '',
                        transform: `translate(${c.x}, ${c.y}) rotate(${c.rotation || 0})`
                    });
                    g.appendChild(buildChairIcon(c.label, isSel, st));
                    if (deleteMode === 'chair') {
                        g.appendChild(createEl('rect', {
                            x: -28, y: -25, width: 56, height: 50, rx: 8,
                            fill: 'rgba(233, 30, 99, 0.22)', stroke: '#ff4081', 'stroke-width': 2
                        }));
                    }
                    g.addEventListener('mousedown', (e) => onItemDown(e, 'chair', c.id));
                    g.addEventListener('touchstart', (e) => onItemDown(e, 'chair', c.id), { passive: false });
                    svg.appendChild(g);
                });

                updateInspector();
            }

            function handleBookingClick(type, id) {
                if (type === 'table') {
                    const t = findItem('table', id);
                    if (!t) return;
                    const list = tableBookings[id] || [];
                    const isTableBooked = (tableStatuses[id] === 'booked') || list.length > 0;
                    if (isTableBooked) {
                        if (CAN_MANAGE_BOOKINGS && list.length > 0) {
                            @this.call('openBookedTableModal', t.label || '', list);
                        } else {
                            alert('هذه الطاولة (' + (t.label || '') + ') محجوزة حالياً.');
                        }
                        return;
                    }
                    if (CAN_BOOK) {
                        @this.call('openBookingModalForTable', t.table_id ?? null, t.label || '');
                    }
                    return;
                }
                if (CAN_BOOK && type === 'chair') {
                    const c = findItem('chair', id);
                    if (!c) return;
                    const st = chairStatuses[c.id] || 'available';
                    if (st !== 'available') {
                        const bInfo = chairBookings[c.id];
                        if (CAN_MANAGE_BOOKINGS && bInfo && bInfo.id) {
                            @this.call('openBookedChairModal', bInfo.id, c.label || '');
                        } else if (CAN_MANAGE_BOOKINGS) {
                            @this.call(
                                'openOccupiedChairModal',
                                (bInfo && bInfo.chair_id) ? bInfo.chair_id : (c.chair_id ?? null),
                                (bInfo && bInfo.table_id) ? bInfo.table_id : (c.table_id ?? null),
                                c.label || '',
                                (bInfo && bInfo.customer_name) ? bInfo.customer_name : '',
                                (bInfo && bInfo.admin_notes) ? bInfo.admin_notes : ''
                            );
                        } else {
                            alert('هذا الكرسي (' + (c.label || '') + ') محجوز حالياً.');
                        }
                        return;
                    }
                    @this.call('openBookingModalForChair', c.chair_id ?? null, c.table_id ?? null, c.label || '');
                }
            }

            function onItemDown(evt, type, id) {
                evt.stopPropagation();
                if (evt.cancelable) evt.preventDefault();

                if (CAN_ADD_DELETE && deleteMode) {
                    if (type === 'table') {
                        const delT = findItem('table', id);
                        if (delT) {
                            @this.call('deleteDbTableForMap', delT.table_id ?? null, delT.label || '');
                            mapData.chairs = mapData.chairs.filter(c =>
                                !((delT.table_id && c.table_id === delT.table_id) ||
                                  (delT.label && String(c.label || '').startsWith(String(delT.label) + '-')))
                            );
                        }
                        mapData.tables = mapData.tables.filter(t => t.id !== id);
                    } else if (type === 'chair') {
                        const delC = findItem('chair', id);
                        if (delC && delC.chair_id) {
                            @this.call('deleteDbChairForMap', delC.chair_id);
                        }
                        mapData.chairs = mapData.chairs.filter(c => c.id !== id);
                    } else if (type === 'shape') {
                        mapData.shapes = (mapData.shapes || []).filter(s => s.id !== id);
                    } else if (type === 'stage' && mapData.stage) {
                        mapData.stage.hidden = true;
                    }
                    if (selected && selected.id === id) selected = null;
                    renderMap();
                    scheduleSave();
                    return;
                }

                // Admin Edit Mode (Chair or Table)
                if (CAN_MOVE_EDIT && chairEditMode) {
                    if (type === 'chair') {
                        openChairEditModal(id);
                        return;
                    }
                    if (type === 'table') {
                        openTableEditModal(id);
                        return;
                    }
                }

                // Non-admin (Reception / Order staff):
                if (!CAN_MOVE_EDIT) {
                    handleBookingClick(type, id);
                    return;
                }

                selected = { type, id };
                const pt = getSvgPoint(evt);
                let item = findItem(type, id);
                if (!item) return;

                dragging = {
                    type,
                    id,
                    offsetX: pt.x - item.x,
                    offsetY: pt.y - item.y,
                    startX: pt.x,
                    startY: pt.y,
                    moved: false
                };
                renderMap();
            }

            let stageAction = null; // null | { mode: 'resize'|'rotate', cx, cy }
            let shapeAction = null; // null | { id, mode: 'resize'|'rotate', cx, cy }
            let drawLineMode = false;
            let drawingLine = null; // { x1, y1, x2, y2, color, width }

            window.toggleLineDrawMode = function () {
                drawLineMode = !drawLineMode;
                if (drawLineMode) setDeleteMode(null);
                const btn = document.getElementById('btn-draw-line-mode');
                if (btn) {
                    btn.style.background = drawLineMode ? '#d4af37' : 'rgba(255,255,255,0.08)';
                    btn.style.color = drawLineMode ? '#000' : '#fff';
                }
                svg.style.cursor = drawLineMode ? 'crosshair' : 'default';
            };

            function onStageHandleDown(evt, mode) {
                evt.stopPropagation();
                if (evt.cancelable) evt.preventDefault();
                const st = mapData.stage;
                const sw = parseFloat(st.width) || 900;
                const sh = parseFloat(st.height) || 110;
                stageAction = {
                    mode,
                    cx: (parseFloat(st.x) || 450) + sw / 2,
                    cy: (parseFloat(st.y) || 110) + sh / 2
                };
            }

            function onShapeHandleDown(evt, id, mode) {
                evt.stopPropagation();
                if (evt.cancelable) evt.preventDefault();
                const sh = findItem('shape', id);
                if (!sh) return;
                shapeAction = {
                    id,
                    mode,
                    cx: parseFloat(sh.x) || 900,
                    cy: parseFloat(sh.y) || 450
                };
            }

            function onPointerMove(evt) {
                if (shapeAction) {
                    if (evt.cancelable) evt.preventDefault();
                    const pt = getSvgPoint(evt);
                    const sh = findItem('shape', shapeAction.id);
                    if (!sh) return;
                    if (shapeAction.mode === 'rotate') {
                        const rad = Math.atan2(pt.y - shapeAction.cy, pt.x - shapeAction.cx);
                        let deg = Math.round((rad * 180 / Math.PI) + 90);
                        if (deg > 180) deg -= 360;
                        if (deg < -180) deg += 360;
                        sh.rotation = deg;
                    } else if (shapeAction.mode === 'resize') {
                        const rotRad = -((parseFloat(sh.rotation) || 0) * Math.PI / 180);
                        const dx = pt.x - shapeAction.cx;
                        const dy = pt.y - shapeAction.cy;
                        const localX = dx * Math.cos(rotRad) - dy * Math.sin(rotRad);
                        const localY = dx * Math.sin(rotRad) + dy * Math.cos(rotRad);
                        if (sh.type === 'circle') {
                            const size = Math.round(Math.max(40, Math.min(800, Math.max(Math.abs(localX), Math.abs(localY)) * 2)));
                            sh.width = size;
                            sh.height = size;
                        } else {
                            sh.width = Math.round(Math.max(40, Math.min(1200, Math.abs(localX) * 2)));
                            sh.height = Math.round(Math.max(40, Math.min(800, Math.abs(localY) * 2)));
                        }
                    }
                    renderMap();
                    return;
                }
                if (shapeAction) {
                    shapeAction = null;
                    scheduleSave();
                }
                if (stageAction) {
                    if (evt.cancelable) evt.preventDefault();
                    const pt = getSvgPoint(evt);
                    const st = mapData.stage;
                    if (stageAction.mode === 'rotate') {
                        const rad = Math.atan2(pt.y - stageAction.cy, pt.x - stageAction.cx);
                        let deg = Math.round((rad * 180 / Math.PI) + 90);
                        if (deg > 180) deg -= 360;
                        if (deg < -180) deg += 360;
                        st.rotation = deg;
                    } else if (stageAction.mode === 'resize') {
                        const rotRad = -((parseFloat(st.rotation) || 0) * Math.PI / 180);
                        const dx = pt.x - stageAction.cx;
                        const dy = pt.y - stageAction.cy;
                        const localX = dx * Math.cos(rotRad) - dy * Math.sin(rotRad);
                        const localY = dx * Math.sin(rotRad) + dy * Math.cos(rotRad);
                        const newW = Math.round(Math.max(140, Math.min(1650, Math.abs(localX) * 2)));
                        const newH = Math.round(Math.max(50, Math.min(500, Math.abs(localY) * 2)));
                        st.width = newW;
                        st.height = newH;
                        st.x = Math.round(stageAction.cx - newW / 2);
                        st.y = Math.round(stageAction.cy - newH / 2);
                    }
                    renderMap();
                    return;
                }
                if (!dragging) return;
                if (evt.cancelable) evt.preventDefault();
                const pt = getSvgPoint(evt);
                if (!dragging.moved && Math.hypot(pt.x - dragging.startX, pt.y - dragging.startY) <= 5) {
                    return;
                }
                dragging.moved = true;
                const item = findItem(dragging.type, dragging.id);
                if (!item) return;

                const cw = (mapData.canvas && mapData.canvas.width) ? mapData.canvas.width : 1800;
                const ch = (mapData.canvas && mapData.canvas.height) ? mapData.canvas.height : 1650;
                let nx = pt.x - dragging.offsetX;
                let ny = pt.y - dragging.offsetY;
                item.x = Math.round(Math.max(30, Math.min(cw - 30, nx)));
                item.y = Math.round(Math.max(100, Math.min(ch + 40, ny)));
                renderMap();
            }

            function onPointerUp() {
                if (drawingLine) {
                    const dist = Math.hypot(drawingLine.x2 - drawingLine.x1, drawingLine.y2 - drawingLine.y1);
                    if (dist >= 10) {
                        if (!Array.isArray(mapData.lines)) mapData.lines = [];
                        mapData.lines.push({
                            id: 'l_' + Date.now(),
                            x1: Math.round(drawingLine.x1),
                            y1: Math.round(drawingLine.y1),
                            x2: Math.round(drawingLine.x2),
                            y2: Math.round(drawingLine.y2),
                            color: drawingLine.color,
                            width: drawingLine.width
                        });
                        scheduleSave();
                    }
                    drawingLine = null;
                    renderMap();
                }
                if (shapeAction) {
                    shapeAction = null;
                    scheduleSave();
                }
                if (stageAction) {
                    stageAction = null;
                    scheduleSave();
                }
                if (dragging) {
                    const finished = dragging;
                    dragging = null;
                    if (finished.moved) {
                        scheduleSave();
                    }
                }
            }

            svg.addEventListener('mousedown', (e) => {
                if (CAN_MOVE_EDIT && drawLineMode) {
                    const pt = getSvgPoint(e);
                    drawingLine = {
                        x1: pt.x, y1: pt.y, x2: pt.x, y2: pt.y,
                        color: document.getElementById('line-color-picker')?.value || '#d4af37',
                        width: parseFloat(document.getElementById('line-width-picker')?.value || '2')
                    };
                    renderMap();
                    return;
                }
                if (!dragging) {
                    selected = null;
                    renderMap();
                }
            });
            svg.addEventListener('mousemove', (e) => {
                if (drawingLine) {
                    const pt = getSvgPoint(e);
                    drawingLine.x2 = pt.x;
                    drawingLine.y2 = pt.y;
                    renderMap();
                }
            });
            window.addEventListener('mousemove', onPointerMove);
            window.addEventListener('touchmove', onPointerMove, { passive: false });
            window.addEventListener('mouseup', onPointerUp);
            window.addEventListener('touchend', onPointerUp);

            function findItem(type, id) {
                if (type === 'stage') return mapData.stage;
                if (type === 'table') return mapData.tables.find(t => t.id === id);
                if (type === 'chair') return mapData.chairs.find(c => c.id === id);
                if (type === 'shape') return (mapData.shapes || []).find(s => s.id === id);
                return null;
            }

            function updateInspector() {
                const bar = document.getElementById('map-inspector');
                if (!CAN_MOVE_EDIT) {
                    if (bar) bar.style.display = 'none';
                    return;
                }
                const typeLabel = document.getElementById('inspector-type-label');
                const labelInput = document.getElementById('inspector-label-input');
                const sizeControls = document.getElementById('inspector-size-controls');
                const widthRange = document.getElementById('inspector-width-range');
                const widthVal = document.getElementById('inspector-width-val');
                const heightRange = document.getElementById('inspector-height-range');
                const heightVal = document.getElementById('inspector-height-val');
                const rotControls = document.getElementById('inspector-rotation-controls');
                const rotRange = document.getElementById('inspector-rotation-range');
                const rotVal = document.getElementById('inspector-rotation-val');
                const delBtn = document.getElementById('inspector-delete-btn');

                if (!selected) {
                    bar.style.display = 'none';
                    return;
                }
                const item = findItem(selected.type, selected.id);
                if (!item) {
                    bar.style.display = 'none';
                    return;
                }

                bar.style.display = 'flex';
                labelInput.value = item.label || '';

                const chairSpacingCtrl = document.getElementById('inspector-chair-spacing-controls');
                if (selected.type === 'stage') {
                    typeLabel.textContent = 'تعديل المسرح';
                    sizeControls.style.display = 'flex';
                    rotControls.style.display = 'flex';
                    if (chairSpacingCtrl) chairSpacingCtrl.style.display = 'none';
                    const sw = Math.round(item.width || 900);
                    const sh = Math.round(item.height || 110);
                    const srot = Math.round(item.rotation || 0);
                    widthRange.value = sw;
                    widthVal.textContent = sw;
                    heightRange.value = sh;
                    heightVal.textContent = sh;
                    rotRange.value = srot;
                    rotVal.textContent = srot + '°';
                    delBtn.style.display = 'inline-flex';
                } else if (selected.type === 'table') {
                    typeLabel.textContent = 'تعديل الطاولة';
                    sizeControls.style.display = 'none';
                    rotControls.style.display = 'none';
                    if (chairSpacingCtrl) chairSpacingCtrl.style.display = 'flex';
                    delBtn.style.display = 'inline-flex';
                } else if (selected.type === 'chair') {
                    typeLabel.textContent = 'تعديل الكرسي';
                    sizeControls.style.display = 'none';
                    rotControls.style.display = 'flex';
                    if (chairSpacingCtrl) chairSpacingCtrl.style.display = 'none';
                    const rot = item.rotation || 0;
                    rotRange.value = rot;
                    rotVal.textContent = rot + '°';
                    delBtn.style.display = 'inline-flex';
                } else if (selected.type === 'shape') {
                    typeLabel.textContent = 'تعديل الشكل';
                    sizeControls.style.display = 'flex';
                    rotControls.style.display = 'flex';
                    if (chairSpacingCtrl) chairSpacingCtrl.style.display = 'none';
                    const sw = Math.round(item.width || 90);
                    const sh = Math.round(item.height || 90);
                    const srot = Math.round(item.rotation || 0);
                    widthRange.value = sw;
                    widthVal.textContent = sw;
                    heightRange.value = sh;
                    heightVal.textContent = sh;
                    rotRange.value = srot;
                    rotVal.textContent = srot + '°';
                    delBtn.style.display = 'inline-flex';
                }
            }

            window.nudgeSelected = function (dx, dy) {
                if (!selected) return;
                const item = findItem(selected.type, selected.id);
                if (!item) return;
                item.x = Math.round((parseFloat(item.x) || 0) + dx);
                item.y = Math.round((parseFloat(item.y) || 0) + dy);
                renderMap();
                scheduleSave();
            };

            window.setSelectedTableChairsSpacing = function (radiusVal) {
                if (!selected || selected.type !== 'table') return;
                const t = findItem('table', selected.id);
                if (!t) return;
                const r = parseFloat(radiusVal) || 72;
                const valEl = document.getElementById('inspector-chair-spacing-val');
                if (valEl) valEl.textContent = r;

                const tChairs = mapData.chairs.filter(c =>
                    (t.table_id && c.table_id === t.table_id) ||
                    (t.label && (c.label || '').startsWith(t.label + '-'))
                );
                const count = tChairs.length;
                if (count === 0) return;

                tChairs.forEach((c, idx) => {
                    const angle = (idx / count) * Math.PI; // semi-circle around table front/sides
                    c.x = Math.round(t.x + Math.cos(angle) * r);
                    c.y = Math.round(t.y + Math.sin(angle) * r);
                });
                renderMap();
                scheduleSave();
            };

            window.setStageSize = function (prop, val) {
                if (!selected) return;
                if (selected.type === 'shape') {
                    const sh = findItem('shape', selected.id);
                    if (!sh) return;
                    const num = parseInt(val, 10) || 90;
                    sh[prop] = num;
                    if (sh.type === 'circle') {
                        sh.width = num;
                        sh.height = num;
                    }
                    renderMap();
                    scheduleSave();
                    return;
                }
                if (selected.type !== 'stage') return;
                const st = mapData.stage;
                const num = parseInt(val, 10) || (prop === 'width' ? 900 : 110);
                const oldW = parseFloat(st.width) || 900;
                const oldH = parseFloat(st.height) || 110;
                const cx = (parseFloat(st.x) || 450) + oldW / 2;
                const cy = (parseFloat(st.y) || 110) + oldH / 2;
                st[prop] = num;
                st.x = Math.round(cx - (parseFloat(st.width) || 900) / 2);
                st.y = Math.round(cy - (parseFloat(st.height) || 110) / 2);
                renderMap();
                scheduleSave();
            };

            window.updateSelectedLabel = function (val) {
                if (!selected) return;
                const item = findItem(selected.type, selected.id);
                if (!item) return;
                item.label = val;
                renderMap();
                scheduleSave();
            };

            window.setSelectedRotation = function (deg) {
                if (!selected || (selected.type !== 'chair' && selected.type !== 'stage' && selected.type !== 'shape')) return;
                const item = findItem(selected.type, selected.id);
                if (!item) return;
                item.rotation = parseInt(deg, 10) || 0;
                renderMap();
                scheduleSave();
            };

            window.rotateSelected = function (delta) {
                if (!selected || (selected.type !== 'chair' && selected.type !== 'stage' && selected.type !== 'shape')) return;
                const item = findItem(selected.type, selected.id);
                if (!item) return;
                let next = ((item.rotation || 0) + delta);
                if (next > 180) next -= 360;
                if (next < -180) next += 360;
                item.rotation = next;
                renderMap();
                scheduleSave();
            };

            window.deleteCurrentlySelected = function () {
                if (!selected) return;
                if (selected.type === 'stage') {
                    if (mapData.stage) mapData.stage.hidden = true;
                } else if (selected.type === 'table') {
                    const delT = findItem('table', selected.id);
                    if (delT) {
                        @this.call('deleteDbTableForMap', delT.table_id ?? null, delT.label || '');
                        mapData.chairs = mapData.chairs.filter(c =>
                            !((delT.table_id && c.table_id === delT.table_id) ||
                              (delT.label && String(c.label || '').startsWith(String(delT.label) + '-')))
                        );
                    }
                    mapData.tables = mapData.tables.filter(t => t.id !== selected.id);
                } else if (selected.type === 'chair') {
                    const delC = findItem('chair', selected.id);
                    if (delC && delC.chair_id) {
                        @this.call('deleteDbChairForMap', delC.chair_id);
                    }
                    mapData.chairs = mapData.chairs.filter(c => c.id !== selected.id);
                } else if (selected.type === 'shape') {
                    mapData.shapes = (mapData.shapes || []).filter(s => s.id !== selected.id);
                }
                selected = null;
                renderMap();
                scheduleSave();
            };

            let pendingShapeType = 'circle';
            window.openAddShapeModal = function () {
                setDeleteMode(null);
                if (typeof toggleChairEditMode === 'function') toggleChairEditMode(false);
                pendingShapeType = 'circle';
                selectShapeType('circle');
                const input = document.getElementById('add-shape-label-input');
                if (input) input.value = '';
                const modal = document.getElementById('add-shape-modal');
                if (modal) modal.style.display = 'flex';
            };
            window.closeAddShapeModal = function () {
                const modal = document.getElementById('add-shape-modal');
                if (modal) modal.style.display = 'none';
            };
            window.selectShapeType = function (type) {
                pendingShapeType = type;
                document.querySelectorAll('.shape-type-btn').forEach(btn => {
                    const active = btn.getAttribute('data-shape') === type;
                    btn.style.border = active ? '2px solid #d4af37' : '1px solid #444';
                    btn.style.background = active ? '#2b2b2b' : '#222';
                    btn.style.color = active ? '#ffffff' : '#cccccc';
                });
            };
            window.confirmAddShape = function () {
                const label = (document.getElementById('add-shape-label-input')?.value || '').trim();
                const w = pendingShapeType === 'rectangle' ? 160 : 90;
                const h = pendingShapeType === 'rectangle' ? 80 : 90;
                if (!Array.isArray(mapData.shapes)) mapData.shapes = [];
                const newId = 'sh_' + Date.now();
                mapData.shapes.push({
                    id: newId,
                    type: pendingShapeType,
                    label: label,
                    x: 900,
                    y: 420,
                    width: w,
                    height: h,
                    rotation: 0
                });
                selected = { type: 'shape', id: newId };
                closeAddShapeModal();
                renderMap();
                scheduleSave();
            };

            window.setDeleteMode = function (mode) {
                deleteMode = deleteMode === mode ? null : mode;
                const btnAny = document.getElementById('btn-del-any');
                const banner = document.getElementById('delete-mode-banner');
                const bannerText = document.getElementById('delete-mode-text');

                if (btnAny) btnAny.classList.toggle('active-mode', deleteMode === 'any');

                if (deleteMode === 'any') {
                    banner.style.display = 'flex';
                    bannerText.textContent = 'وضع الحذف مفعل — اضغط على أي طاولة أو كرسي أو شكل أو المسرح لحذفه';
                } else if (deleteMode === 'line') {
                    banner.style.display = 'flex';
                    bannerText.textContent = 'وضع مسح الخطوط مفعل — اضغط على أي خط لمسحه';
                } else {
                    banner.style.display = 'none';
                }
                renderMap();
            };

            window.mapAddTable = function () {
                setDeleteMode(null);
                let maxNum = 0;
                mapData.tables.forEach(t => {
                    const n = parseInt(t.label, 10);
                    if (!isNaN(n) && n > maxNum) maxNum = n;
                });
                const label = String(maxNum + 1);
                const newId = 't_' + Date.now();
                const offset = (mapData.tables.length % 5) * 45;
                const tx = 450 + offset;
                const ty = 340 + (offset % 90);
                const tableObj = {
                    id: newId,
                    table_id: null,
                    label: label,
                    x: tx,
                    y: ty
                };
                mapData.tables.push(tableObj);
                selected = { type: 'table', id: newId };
                renderMap();
                @this.call('createDbTableForMap', label).then((dbId) => {
                    if (dbId) {
                        tableObj.table_id = dbId;
                    }
                    scheduleSave();
                });
            };

            window.mapAddChair = function () {
                setDeleteMode(null);
                let targetTable = null;
                if (selected && selected.type === 'table') {
                    targetTable = findItem('table', selected.id);
                } else if (mapData.tables.length > 0) {
                    const tNum = prompt('أدخل رقم الطاولة لربط الكرسي بها (مثال: 1):', mapData.tables[mapData.tables.length - 1].label || '1');
                    if (tNum !== null && tNum.trim() !== '') {
                        targetTable = mapData.tables.find(t => String(t.label) === tNum.trim()) || null;
                    }
                }

                let baseLabel = '';
                let chairNum = '1';
                let cx = 600, cy = 440;
                let tableId = null;
                let tableLabel = '';

                if (targetTable) {
                    tableId = targetTable.table_id ?? null;
                    tableLabel = String(targetTable.label || '');
                    const existingCount = mapData.chairs.filter(c =>
                        (tableId && c.table_id === tableId) ||
                        (tableLabel !== '' && (c.label || '').startsWith(tableLabel + '-'))
                    ).length;
                    chairNum = String(existingCount + 1);
                    baseLabel = tableLabel !== '' ? (tableLabel + '-' + chairNum) : chairNum;
                    const angleOffsets = [
                        [68, 28, 45],
                        [0, 70, 0],
                        [-68, 28, -45],
                        [68, -28, 120],
                        [-68, -28, -120]
                    ];
                    const off = angleOffsets[existingCount % angleOffsets.length];
                    cx = Math.round(targetTable.x + off[0]);
                    cy = Math.round(targetTable.y + off[1]);
                } else {
                    const offset = (mapData.chairs.length % 6) * 28;
                    cx = 520 + offset;
                    cy = 440;
                    chairNum = String(mapData.chairs.length + 1);
                    baseLabel = chairNum;
                }

                const newId = 'c_' + Date.now();
                const chairObj = {
                    id: newId,
                    chair_id: null,
                    table_id: tableId,
                    label: baseLabel,
                    x: cx,
                    y: cy,
                    rotation: 0
                };
                mapData.chairs.push(chairObj);
                selected = { type: 'chair', id: newId };
                renderMap();

                if (tableLabel !== '') {
                    @this.call('createDbChairForMap', tableId, tableLabel, chairNum).then((res) => {
                        if (res) {
                            if (res.table_id) {
                                chairObj.table_id = res.table_id;
                                if (targetTable && !targetTable.table_id) {
                                    targetTable.table_id = res.table_id;
                                }
                            }
                            if (res.chair_id) {
                                chairObj.chair_id = res.chair_id;
                            }
                        }
                        scheduleSave();
                    });
                } else {
                    scheduleSave();
                }
            };

            window.mapDeleteAnyAction = function () {
                if (selected) {
                    deleteCurrentlySelected();
                } else {
                    setDeleteMode('any');
                }
            };

            function registerLivewireMapHooks() {
                if (!svg || svg.__mapHooksRegistered || typeof Livewire === 'undefined') return;
                svg.__mapHooksRegistered = true;

                const applyResetPayload = (event) => {
                    if (event && event.layout) {
                        mapData = event.layout;
                        if (event.chairStatuses) chairStatuses = event.chairStatuses;
                        if (event.chairBookings) chairBookings = event.chairBookings;
                        if (event.tableStatuses) tableStatuses = event.tableStatuses;
                        if (event.tableBookings) tableBookings = event.tableBookings;
                        selected = null;
                        setDeleteMode(null);
                        renderMap();
                        setStatus('<i class="fa-solid fa-circle-check"></i> تم تحديث الخريطة', '#81c784');
                    }
                };

                Livewire.on('map-reset', applyResetPayload);

                Livewire.hook('morph.updated', () => {
                    const syncEl = document.getElementById('map-statuses-sync');
                    if (syncEl) {
                        try {
                            chairStatuses = JSON.parse(syncEl.getAttribute('data-statuses') || '{}');
                            chairBookings = JSON.parse(syncEl.getAttribute('data-bookings') || '{}');
                            tableStatuses = JSON.parse(syncEl.getAttribute('data-table-statuses') || '{}');
                            tableBookings = JSON.parse(syncEl.getAttribute('data-table-bookings') || '{}');
                            const newSection = syncEl.getAttribute('data-section') || '';
                            const sectionChanged = newSection !== '' && newSection !== currentSection;
                            if (sectionChanged || (!dragging && !stageAction && !CAN_MOVE_EDIT)) {
                                const freshLayout = JSON.parse(syncEl.getAttribute('data-layout') || 'null');
                                if (freshLayout && freshLayout.tables && freshLayout.chairs) {
                                    mapData = freshLayout;
                                    currentSection = newSection;
                                    selected = null;
                                }
                            }
                            renderMap();
                        } catch (e) {}
                    }
                });
            }

            if (typeof Livewire !== 'undefined') {
                registerLivewireMapHooks();
            } else {
                document.addEventListener('livewire:init', registerLivewireMapHooks);
            }

            // Render inline QR for Reception if present
            function renderReceptionInlineQr() {
                const box = document.getElementById('reception-inline-qr-canvas');
                if (!box || typeof QRCode === 'undefined') return;
                box.innerHTML = '';
                new QRCode(box, {
                    text: @json($publicUrl),
                    width: 165,
                    height: 165,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.H
                });
            }
            window.copyReceptionInlineUrl = function () {
                const url = @json($publicUrl);
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(() => alert('تم نسخ الرابط:\n' + url));
                } else {
                    prompt('انسخ الرابط:', url);
                }
            };
            window.printReceptionInlineQr = function () {
                const area = document.getElementById('reception-inline-qr-print');
                if (!area) return;
                const w = window.open('', '_blank', 'width=420,height=520');
                w.document.write('<html dir="rtl"><head><title>باركود خريطة الطاولات</title></head><body style="display:flex;justify-content:center;align-items:center;min-height:100vh;font-family:Tajawal,sans-serif;margin:0;">' + area.outerHTML + '</body></html>');
                w.document.close();
                w.focus();
                setTimeout(() => { w.print(); w.close(); }, 250);
            };
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', renderReceptionInlineQr);
            } else {
                setTimeout(renderReceptionInlineQr, 150);
            }

            renderMap();
        })();
    </script>
    @include('partials.table-map-qr-modal')
</div>
