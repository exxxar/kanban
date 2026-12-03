<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Доступ к доске</title>
</head>
<body style="margin:0;padding:32px 12px;background:#f3f6fb;font-family:Arial,sans-serif;color:#243247">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden">
    <tr><td style="padding:28px 32px;background:#172b4d;color:#fff">
        <div style="font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:#a9c5f5">Доступ предоставлен</div>
        <h1 style="font-size:24px;line-height:1.3;margin:10px 0 0">Вас пригласили на Kanban-доску</h1>
    </td></tr>
    <tr><td style="padding:30px 32px">
        <p style="font-size:15px;line-height:1.65;margin:0 0 16px">Здравствуйте, {{ $recipientName }}!</p>
        <p style="font-size:15px;line-height:1.65;margin:0 0 18px">Вам открыт доступ к доске <strong>«{{ $board->title }}»</strong>.</p>
        <table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;background:#f6f8fc;border:1px solid #e5eaf2;border-radius:10px;margin:0 0 24px">
            <tr><td style="padding:14px 16px;font-size:13px;color:#718096">Ваша роль</td><td style="padding:14px 16px;text-align:right;font-size:14px;font-weight:bold;color:#243247">{{ $roleLabel }}</td></tr>
        </table>
        <p style="font-size:14px;line-height:1.6;color:#526176;margin:0 0 12px">Чтобы начать работу, сначала установите пароль для своего аккаунта. Ссылка одноразовая и ограничена по времени.</p>
        <p style="margin:0 0 24px"><a href="{{ $passwordSetupUrl }}" style="display:inline-block;padding:13px 20px;background:#2563eb;color:#fff;text-decoration:none;border-radius:9px;font-size:14px;font-weight:bold">Установить пароль</a></p>
        <p style="font-size:14px;line-height:1.6;color:#526176;margin:0 0 12px">После установки пароля откройте доску:</p>
        <p style="margin:0 0 24px"><a href="{{ $loginUrl }}" style="display:inline-block;padding:12px 20px;background:#eaf1ff;color:#2459b5;text-decoration:none;border-radius:9px;font-size:14px;font-weight:bold">Перейти к доске</a></p>
        <p style="font-size:12px;line-height:1.6;color:#8793a4;margin:0">Если вы не ожидали это приглашение, просто проигнорируйте письмо. Доступ предоставлен на адрес {{ $recipientEmail }}.</p>
    </td></tr>
    <tr><td style="padding:18px 32px;background:#f8fafc;border-top:1px solid #edf1f6;font-size:11px;color:#9aa5b5">Это автоматическое сообщение. Пожалуйста, не отвечайте на него.</td></tr>
</table>
</body>
</html>
