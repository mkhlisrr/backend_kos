<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:Arial,sans-serif;background:#f3f4f6;padding:20px;}
.container{max-width:600px;margin:0 auto;background:white;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);}
.header{background:linear-gradient(135deg,#059669,#047857);padding:40px 32px;text-align:center;}
.header h1{color:white;font-size:26px;margin-bottom:4px;}
.header p{color:#a7f3d0;font-size:14px;}
.body{padding:40px 32px;}
.otp-box{background:#f0fdf4;border:2px dashed #059669;border-radius:12px;padding:24px;text-align:center;margin:24px 0;}
.otp-label{color:#6b7280;font-size:13px;margin-bottom:8px;}
.otp-code{font-size:48px;font-weight:900;letter-spacing:12px;color:#065f46;font-family:monospace;}
.warning{background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;padding:12px 16px;display:flex;align-items:center;gap:10px;margin:20px 0;}
.warning span{font-size:13px;color:#92400e;}
.footer{background:#f9fafb;padding:24px;text-align:center;color:#9ca3af;font-size:12px;border-top:1px solid #e5e7eb;}
</style></head>
<body>
<div class="container">
  <div class="header">
    <h1>🏠 KosKita</h1>
    <p>Verifikasi Akun Anda</p>
  </div>
  <div class="body">
    <h2 style="color:#111827;font-size:20px;margin-bottom:8px;">Halo, {{ $name }}!</h2>
    <p style="color:#6b7280;font-size:14px;line-height:1.6;">
      Terima kasih telah mendaftar di KosKita. Gunakan kode OTP berikut untuk memverifikasi alamat email Anda:
    </p>

    <div class="otp-box">
      <div class="otp-label">Kode Verifikasi OTP</div>
      <div class="otp-code">{{ $otp }}</div>
    </div>

    <div class="warning">
      <span>⏰</span>
      <span>Kode ini akan <strong>kadaluarsa dalam 10 menit</strong>. Jangan bagikan kode ini kepada siapapun.</span>
    </div>

    <p style="color:#6b7280;font-size:13px;">
      Jika Anda tidak merasa mendaftar di KosKita, abaikan email ini.
    </p>
  </div>
  <div class="footer">
    <p>© {{ date('Y') }} KosKita. Semua hak dilindungi.</p>
  </div>
</div>
</body>
</html>
