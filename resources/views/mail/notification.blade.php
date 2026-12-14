<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<body style="margin:0;padding:24px;background:#fbfaf7;font-family:Arial,sans-serif;color:#10212b">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e4e1d8;border-radius:12px;padding:24px">
        <p style="margin:0 0 16px;font-weight:bold">RoomMate Türkiye</p>
        <p style="margin:0 0 24px;line-height:1.6"><bdi>{{ $text }}</bdi></p>
        <p style="margin:0 0 24px">
            <a href="{{ $link }}" style="background:#07616a;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none">{{ $button }}</a>
        </p>
        <p style="margin:0;font-size:12px;color:#5b6b73">{{ $footer }}</p>
    </div>
</body>
</html>
