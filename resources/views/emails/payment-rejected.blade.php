<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>
body{font-family:Arial,sans-serif;background:#f3f4f6;margin:0;padding:20px;}
.container{max-width:600px;margin:0 auto;background:white;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header{background:#dc2626;padding:32px;text-align:center;}
.header h1{color:white;margin:0;font-size:24px;}
.body{padding:32px;}
.reason-box{background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:16px;margin:16px 0;}
.btn{display:inline-block;background:#059669;color:white;text-decoration:none;padding:14px 32px;border-radius:8px;font-weight:bold;margin-top:16px;}
.footer{background:#f9fafb;padding:24px;text-align:center;color:#9ca3af;font-size:12px;}
</style></head>
<body>
<div class="container">
  <div class="header"><h1>❌ KosKita</h1></div>
  <div class="body">
    <h2 style="color:#991b1b;">Pembayaran Ditolak</h2>
    <p>Halo <strong>{{ $booking->user->name }}</strong>,</p>
    <p>Maaf, bukti pembayaran Anda untuk <strong>{{ $booking->booking_code }}</strong> telah ditolak oleh admin.</p>
    <div class="reason-box">
      <strong style="color:#991b1b;">Alasan Penolakan:</strong>
      <p style="color:#7f1d1d;margin:8px 0 0;">{{ $reason }}</p>
    </div>
    <p>Silakan upload ulang bukti transfer yang benar melalui aplikasi KosKita.</p>
    <a href="{{ config('app.frontend_url') }}/dashboard/orders" class="btn">Upload Ulang Bukti</a>
  </div>
  <div class="footer"><p>© {{ date('Y') }} KosKita</p></div>
</div>
</body>
</html>
