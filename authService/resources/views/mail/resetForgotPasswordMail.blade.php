<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Сброс пароля — Академия</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #f5f5f5;
            color: #000;
            line-height: 1.6;
        }

        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #fff;
            border: 2px solid #000;
        }

        .header {
            background: linear-gradient(135deg, #d32f2f 0%, #b71c1c 100%);
            padding: 40px 30px;
            position: relative;
            overflow: hidden;
        }
        .header::after {
            content: '';
            position: absolute;
            top: -40%;
            right: -15%;
            width: 350px;
            height: 350px;
            background-color: rgba(255, 235, 59, 0.15);
            border-radius: 50%;
        }
        .header-content {
            position: relative;
            z-index: 1;
            text-align: center;
        }
        .logo-text {
            font-size: 28px;
            font-weight: 700;
            color: #fff;
            font-family: 'Soyuz Grotesk', sans-serif;
            letter-spacing: 1px;
        }
        .header-subtitle {
            font-size: 12px;
            color: #ffeb3b;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 600;
            margin-top: 5px;
        }

        .content {
            padding: 40px 30px;
        }
        .section-title {
            font-size: 12px;
            color: #d32f2f;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
        }
        .section-title::before {
            content: '';
            width: 4px;
            height: 4px;
            background-color: #ffeb3b;
            border-radius: 50%;
            margin-right: 10px;
        }

        .message {
            font-size: 16px;
            color: #333;
            margin-bottom: 20px;
            line-height: 1.7;
        }

        .reset-block {
            background-color: #f9f9f9;
            border-left: 4px solid #ffeb3b;
            padding: 24px;
            margin: 32px 0;
        }

        .reset-text {
            font-size: 14px;
            color: #666;
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .button-container {
            text-align: center;
        }
        .reset-button {
            display: inline-block;
            background-color: #d32f2f;
            color: #fff;
            padding: 16px 40px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            border: 2px solid #d32f2f;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 2px;
            transition: all 0.3s ease;
        }
        .reset-button:hover {
            background-color: #b71c1c;
            border-color: #b71c1c;
        }

        .alternative-text {
            font-size: 11px;
            color: #999;
            margin-top: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .alternative-link {
            display: block;
            font-size: 11px;
            color: #666;
            word-break: break-all;
            background-color: #f5f5f5;
            padding: 10px;
            margin-top: 8px;
            border: 1px solid #e0e0e0;
            font-family: monospace;
        }

        .safe-notice {
            background-color: #fff3e0;
            border-left: 4px solid #ffeb3b;
            padding: 14px;
            font-size: 13px;
            color: #666;
            margin-top: 24px;
            line-height: 1.6;
        }
        .safe-notice strong {
            color: #d32f2f;
        }

        .footer {
            background-color: #f9f9f9;
            border-top: 1px solid #f0f0f0;
            padding: 24px 30px;
            text-align: center;
            font-size: 11px;
            color: #999;
        }

        .accent-dot {
            display: inline-block;
            width: 6px;
            height: 6px;
            background-color: #ffeb3b;
            border-radius: 50%;
            margin: 0 6px;
        }
    </style>
</head>
<body>
<div class="email-container">
    <!-- HEADER -->
    <div class="header">
        <div class="header-content">
            <div class="logo-text">Академия</div>
            <div class="header-subtitle">Сервис восстановления доступа</div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">
        <div class="section-title">Сброс пароля</div>
        <p class="message">
            Поступил запрос на сброс пароля для вашей учетной записи.
            Если именно вы инициировали процесс, используйте ссылку ниже, чтобы установить новый пароль.
        </p>

        <div class="reset-block">
            <div class="reset-text">Ссылка действительна 1 час</div>
            <div class="button-container">
                <a href="{{ $url }}" class="reset-button">Сбросить пароль</a>
            </div>
            <div class="alternative-text">или скопируйте ссылку</div>
            <div class="alternative-link">{{ $url }}</div>
        </div>

        <p class="message" style="font-size: 14px; color: #777;">
            Если вы не запрашивали сброс пароля, проигнорируйте это письмо.
        </p>
        <div class="safe-notice">
            <strong>Напоминание по безопасности:</strong> не пересылайте это письмо и не передавайте ссылку третьим лицам.
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        © 2025 Академия <span class="accent-dot"></span> Служба поддержки
    </div>
</div>
</body>
</html>
