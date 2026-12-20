<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دخول التحكم الأعلى بالنظام</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top, #18181f, #070709);
            color: #fff;
            font-family: 'Tajawal', sans-serif;
            padding: 16px;
        }
        .card {
            width: 100%;
            max-width: 400px;
            background: #141418;
            border: 1.5px solid rgba(212, 175, 55, 0.45);
            border-radius: 22px;
            padding: 28px 22px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.75);
        }
        .icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: rgba(212, 175, 55, 0.14);
            border: 2px solid rgba(212, 175, 55, 0.55);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #d4af37;
            font-size: 1.8rem;
        }
        h1 { margin: 0 0 6px; text-align: center; font-size: 1.25rem; font-weight: 900; color: #d4af37; }
        p { margin: 0 0 18px; text-align: center; color: #999; font-size: 0.85rem; }
        label { display: block; margin-bottom: 6px; font-size: 0.85rem; font-weight: 700; color: #ddd; }
        input {
            width: 100%;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #333;
            background: #0b0b0e;
            color: #fff;
            font-size: 16px;
            font-family: inherit;
            margin-bottom: 14px;
            outline: none;
        }
        input:focus { border-color: #d4af37; }
        .btn {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #d4af37, #b38b1d);
            color: #000;
            font-size: 1rem;
            font-weight: 900;
            font-family: inherit;
            cursor: pointer;
        }
        .err {
            background: rgba(244, 67, 54, 0.15);
            border: 1px solid rgba(244, 67, 54, 0.5);
            color: #ef5350;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 0.84rem;
            font-weight: 700;
            margin-bottom: 14px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon"><i class="fa-solid fa-power-off"></i></div>
        <h1>حساب التحكم الأعلى بالنظام</h1>
        <p>أدخل بيانات التحكم الأعلى لتشغيل أو إيقاف النظام</p>

        @if($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('system.power.login') }}" method="POST">
            @csrf
            <label>البريد الإلكتروني</label>
            <input type="email" name="email" value="{{ old('email') }}" required dir="ltr" placeholder="rami.almajid@hotmail.com">

            <label>كلمة المرور</label>
            <input type="password" name="password" required dir="ltr" placeholder="••••••••">

            <button type="submit" class="btn">
                <i class="fa-solid fa-right-to-bracket"></i> دخول التحكم الأعلى
            </button>
        </form>
    </div>
</body>
</html>
