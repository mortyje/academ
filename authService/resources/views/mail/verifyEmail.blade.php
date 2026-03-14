<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Подтвердите вашу почту</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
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
            background: linear-gradient(135deg, #d32f2f 0%, #d32f2f 100%);
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background-color: rgba(255, 235, 59, 0.1);
            border-radius: 50%;
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .logo-text {
            font-size: 28px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 8px;
            letter-spacing: 1px;
            font-family: 'Soyuz Grotesk', sans-serif; /* Можно подключить отдельно, если есть */
        }

        .header-subtitle {
            font-size: 12px;
            color: #ffeb3b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .content {
            padding: 40px 30px;
        }

        .greeting {
            font-size: 24px;
            font-weight: 700;
            color: #000000;
            margin-bottom: 20px;
            line-height: 1.3;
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
            margin-bottom: 12px;
            line-height: 1.7;
        }

        .verification-block {
            background-color: #f9f9f9;
            border-left: 4px solid #ffeb3b;
            padding: 24px;
            margin: 32px 0;
        }

        .verification-text {
            font-size: 14px;
            color: #666666;
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 500;
        }

        .button-container {
            text-align: center;
            margin: 24px 0;
        }

        .verify-button {
            display: inline-block;
            background-color: #d32f2f;
            color: #ffffff;
            padding: 16px 40px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            border: 2px solid #d32f2f;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .verify-button:hover {
            background-color: #b71c1c;
            border-color: #b71c1c;
        }

        .alternative-link {
            font-size: 12px;
            color: #999999;
            word-break: break-all;
            margin-top: 16px;
            font-style: italic;
        }

        .alternative-text {
            font-size: 12px;
            color: #999999;
            margin-top: 8px;
        }

        .divider {
            height: 1px;
            background-color: #f0f0f0;
            margin: 32px 0;
        }

        .footer {
            padding: 24px 30px;
            background-color: #f9f9f9;
            border-top: 1px solid #f0f0f0;
        }

        .footer-section {
            margin-bottom: 16px;
        }

        .footer-section:last-child {
            margin-bottom: 0;
        }

        .footer-title {
            font-size: 11px;
            color: #d32f2f;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .footer-text {
            font-size: 12px;
            color: #666666;
            line-height: 1.6;
        }

        .security-note {
            background-color: #fff3e0;
            border-left: 4px solid #ffeb3b;
            padding: 12px 16px;
            font-size: 11px;
            color: #666666;
            margin-top: 16px;
        }

        .security-note strong {
            color: #d32f2f;
        }

        .copyright {
            font-size: 11px;
            color: #999999;
            text-align: center;
            margin-top: 20px;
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
    </style>
</head>
<body>
<div class="email-container">
    <!-- HEADER -->
    <div class="header">
        <div class="header-content">
            <div class="logo-text">Академия</div>
            <div class="header-subtitle">Платформа подготовки к ЕГЭ и ОГЭ</div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">
        <div class="greeting">
            Добро пожаловать!
        </div>

        <div class="section-title">Подтверждение адреса электронной почты</div>

        <p class="message">
            Спасибо за регистрацию на платформе подготовки к ЕГЭ и ОГЭ. Мы рады видеть вас в нашем сообществе студентов, стремящихся к академическому совершенству.
        </p>

        <p class="message">
            Для активации вашего аккаунта и получения доступа ко всем материалам, пожалуйста, подтвердите ваш адрес электронной почты:
        </p>

        <!-- VERIFICATION BLOCK -->
        <div class="verification-block">
            <div class="verification-text">Подтвердите вашу почту</div>
            <div class="button-container">
                <a href="{{ $url }}" class="verify-button">Подтвердить адрес</a>
            </div>
            <div class="alternative-text">
                Или скопируйте и вставьте эту ссылку в браузер:
            </div>
            <div class="alternative-link">
                {{ $url }}
            </div>
        </div>

        <div class="divider"></div>

        <p class="message" style="color: #999999; font-size: 14px; font-style: italic;">
            Если вы не регистрировались на нашей платформе, просто проигнорируйте это письмо. Ваш аккаунт не будет активирован без вашего подтверждения.
        </p>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <div class="footer-section">
            <div class="footer-title">Вопросы или проблемы?</div>
            <div class="footer-text">
                Если у вас возникли сложности с подтверждением, свяжитесь с нашей командой поддержки.
            </div>
        </div>

        <div class="footer-section">
            <div class="security-note">
                <strong>Безопасность:</strong> Это письмо отправлено на защищённый сервер. Никогда не делитесь ссылкой подтверждения с другими людьми.
            </div>
        </div>

        <div class="copyright">
            © {{ date('Y') }} Академия <span class="accent-dot"></span> Все права защищены
        </div>
    </div>
</div>
</body>
</html>
