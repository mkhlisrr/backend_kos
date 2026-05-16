<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>
body{font-family:Arial,sans-serif;background:#f3f4f6;margin:0;padding:20px;}
.container{max-width:600px;margin:0 auto;background:white;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header{background:#059669;padding:32px;text-align:center;}
.header h1{color:white;margin:0;font-size:24px;}
.body{padding:32px;}
.btn{display:block;background:#059669;color:white;text-decoration:none;padding:16px 32px;border-radius:8px;font-weight:bold;font-size:16px;text-align:center;margin:24px 0;}
.warning{color:#6b7280;font-size:13px;text-align:center;margin-top:8px;}
.footer{background:#f9fafb;padding:24px;text-align:center;color:#9ca3af;font-size:12px;}
</style></head>
<body>
<div class="container">
  <div class="header"><h1>🏠 KosKita</h1></div>
  <div class="body">
    <h2 style="color:#111827;">Reset Password</h2>
    <p>Halo,</p>
    <p>Kami menerima permintaan reset password untuk akun KosKita Anda. Klik tombol di bawah untuk membuat password baru.</p>
    <a href="{{ $url }}" class="btn">Reset Password Sekarang</a>
    <p class="warning">⚠️ Link ini akan kadaluarsa dalam <strong>10 menit</strong>.</p>
    <p>Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah.</p>
  </div>
  <div class="footer"><p>© {{ date('Y') }} KosKita. Semua hak dilindungi.</p></div>
</div>
</body>
</html>
