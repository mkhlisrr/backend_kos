<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>
body{font-family:Arial,sans-serif;background:#f3f4f6;margin:0;padding:20px;}
.container{max-width:600px;margin:0 auto;background:white;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header{background:#2563eb;padding:32px;text-align:center;}
.header h1{color:white;margin:0;font-size:24px;}
.body{padding:32px;}
.btn{display:inline-block;background:#059669;color:white;text-decoration:none;padding:14px 32px;border-radius:8px;font-weight:bold;font-size:16px;margin:20px 0;}
.footer{background:#f9fafb;padding:24px;text-align:center;color:#9ca3af;font-size:12px;}
</style></head>
<body>
<div class="container">
  <div class="header"><h1>🔔 KosKita Admin</h1></div>
  <div class="body">
    <h2 style="color:#111827;">Bukti Transfer Baru Menunggu Verifikasi</h2>
    <p>Penyewa <strong>{{ $booking->user->name }}</strong> telah mengupload bukti transfer untuk:</p>
    <p><strong>Kode:</strong> {{ $booking->booking_code }}<br>
    <strong>Total:</strong> Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
    <p>Silakan login ke panel admin untuk memverifikasi pembayaran.</p>
    <a href="{{ config('app.frontend_url') }}/admin/orders/{{ $booking->booking_code }}" class="btn">Verifikasi Sekarang</a>
  </div>
  <div class="footer"><p>© {{ date('Y') }} KosKita</p></div>
</div>
</body>
</html>
