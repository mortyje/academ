<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход с нового устройства</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #f5f5f5;
            color: #000000;
            line-height: 1.6;
        }

        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border: 2px solid #000000;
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
            top: -30%;
            right: -15%;
            width: 350px;
            height: 350px;
            background-color: rgba(255, 235, 59, 0.15);
            border-radius: 50%;
        }

        .header-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .icon-shield {
            width: 56px;
            height: 56px;
            background-color: rgba(255, 235, 59, 0.9);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 2px solid #000000;
        }

        .icon-shield svg {
            width: 32px;
            height: 32px;
        }

        .header-text h1 {
            font-size: 22px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }

        .header-text p {
            font-size: 13px;
            color: #ffeb3b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .content {
            padding: 40px 30px;
        }

        .alert-badge {
            display: inline-block;
            background-color: #ffeb3b;
            color: #000000;
            padding: 6px 14px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 2px;
            margin-bottom: 20px;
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
            color: #333333;
            margin-bottom: 16px;
            line-height: 1.7;
        }

        .info-block {
            background-color: #f9f9f9;
            border-left: 4px solid #ffeb3b;
            padding: 20px;
            margin: 24px 0;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-row:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .info-label {
            font-size: 13px;
            color: #666666;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 14px;
            color: #000000;
            font-weight: 600;
            text-align: right;
            max-width: 60%;
            word-break: break-word;
        }

        .warning-block {
            background: linear-gradient(135deg, rgba(211, 47, 47, 0.05) 0%, rgba(211, 47, 47, 0.02) 100%);
            border: 2px solid #d32f2f;
            padding: 24px;
            margin: 32px 0;
            border-radius: 2px;
        }

        .warning-title {
            font-size: 14px;
            font-weight: 700;
            color: #d32f2f;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .warning-text {
            font-size: 14px;
            color: #333333;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .button-container {
            text-align: center;
            margin: 24px 0 16px 0;
        }

        .revoke-button {
            display: inline-block;
            background-color: #d32f2f;
            color: #ffffff;
            padding: 16px 36px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            border: 2px solid #d32f2f;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .revoke-button:hover {
            background-color: #b71c1c;
            border-color: #b71c1c;
        }

        .alternative-text {
            font-size: 11px;
            color: #999999;
            margin-top: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .alternative-link {
            display: block;
            font-size: 11px;
            color: #666666;
            word-break: break-all;
            background-color: #f5f5f5;
            padding: 10px;
            margin-top: 8px;
            border: 1px solid #e0e0e0;
            font-family: monospace;
        }

        .divider {
            height: 1px;
            background-color: #f0f0f0;
            margin: 32px 0;
        }

        .safe-notice {
            background-color: #fff3e0;
            border-left: 4px solid #ffeb3b;
            padding: 16px;
            font-size: 13px;
            color: #666666;
            margin-top: 24px;
            line-height: 1.6;
        }

        .safe-notice strong {
            color: #d32f2f;
            font-weight: 700;
        }

        .footer {
            padding: 24px 30px;
            background-color: #f9f9f9;
            border-top: 1px solid #f0f0f0;
        }

        .footer-text {
            font-size: 12px;
            color: #666666;
            line-height: 1.6;
            margin-bottom: 16px;
        }

        .copyright {
            font-size: 11px;
            color: #999999;
            text-align: center;
            padding-top: 16px;
            border-top: 1px solid #f0f0f0;
        }

        .accent-dot {
            display: inline-block;
            width: 6px;
            height: 6px;
            background-color: #ffeb3b;
            border-radius: 50%;
            margin: 0 6px;
        }

        @media (max-width: 600px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .info-row {
                flex-direction: column;
                gap: 6px;
            }

            .info-value {
                text-align: left;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="email-container">
    <!-- HEADER -->
    <div class="header">
        <div class="header-content">
            <div class="icon-shield">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L4 6V11C4 16.55 7.84 21.74 12 23C16.16 21.74 20 16.55 20 11V6L12 2Z" fill="#000000" opacity="0.9"/>
                    <path d="M10 14L8.5 12.5L7.5 13.5L10 16L16.5 9.5L15.5 8.5L10 14Z" fill="#ffeb3b"/>
                </svg>
            </div>
            <div class="header-text">
                <h1>Обнаружен вход с нового устройства</h1>
                <p>Уведомление безопасности</p>
            </div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">
        <span class="alert-badge">⚠ Требуется внимание</span>

        <p class="message">
            Мы зафиксировали вход в ваш аккаунт с устройства, которое ранее не использовалось для доступа к платформе.
        </p>

        <div class="section-title">Детали входа</div>

        <!-- INFO BLOCK -->
        <div class="info-block">
            <div class="info-row">
                <div class="info-label">Устройство</div>
                <div class="info-value">{{ $userAgent }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Время входа</div>
                <div class="info-value">{{ $loginWasAt }}</div>
            </div>
        </div>

        <!-- WARNING BLOCK -->
        <div class="warning-block">
            <div class="warning-title">⚠ Это были не вы?</div>
            <div class="warning-text">
                Если вы не выполняли вход с данного устройства, немедленно отмените сессию и смените пароль в настройках профиля.
            </div>

            <div class="button-container">
                <a href="{{ url('/api/auth/revoke?token=' . $token) }}" class="revoke-button" target="_blank" rel="noopener noreferrer">Отменить вход</a>
            </div>

            <div class="alternative-text">
                Или скопируйте ссылку:
            </div>
            <div class="alternative-link">
                {{ url('/api/auth/revoke?token=' . $token) }}
            </div>
        </div>

        <div class="divider"></div>

        <div class="safe-notice">
            <strong>✓ Это были вы?</strong> Если вход был выполнен вами, просто проигнорируйте это письмо. Ваш аккаунт в безопасности.
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <div class="footer-text">
            Если у вас возникли вопросы по безопасности аккаунта или вам нужна помощь, обратитесь в службу поддержки.
        </div>

        <div class="copyright">
            © {{ date('Y') }} Академия <span class="accent-dot"></span> Служба безопасности
        </div>
    </div>
</div>
</body>
</html>
