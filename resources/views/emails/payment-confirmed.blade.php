<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>
body{font-family:Arial,sans-serif;background:#f3f4f6;margin:0;padding:20px;}
.container{max-width:600px;margin:0 auto;background:white;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header{background:#059669;padding:32px;text-align:center;}
.header h1{color:white;margin:0;font-size:24px;}
.body{padding:32px;}
.success-box{background:#f0fdf4;border:2px solid #059669;border-radius:8px;padding:20px;margin:20px 0;text-align:center;}
.footer{background:#f9fafb;padding:24px;text-align:center;color:#9ca3af;font-size:12px;}
</style></head>
<body>
<div class="container">
  <div class="header"><h1>✅ KosKita</h1></div>
  <div class="body">
    <h2 style="color:#065f46;">Pembayaran Anda Dikonfirmasi!</h2>
    <p>Halo <strong>{{ $booking->user->name }}</strong>,</p>
    <p>Selamat! Pembayaran sewa kos Anda telah dikonfirmasi oleh admin.</p>
    <div class="success-box">
      <p style="font-size:18px;font-weight:bold;color:#065f46;margin:0;">{{ $booking->kos->name }}</p>
      <p style="color:#059669;margin:8px 0 0;">{{ $booking->room->name }} — {{ $booking->start_date->format('d M Y') }} s/d {{ $booking->end_date->format('d M Y') }}</p>
    </div>
    <p>Silakan hubungi pemilik kos untuk informasi lebih lanjut tentang jadwal masuk. Selamat menikmati kos baru Anda! 🏠</p>
  </div>
  <div class="footer"><p>© {{ date('Y') }} KosKita</p></div>
</div>
</body>
</html>
