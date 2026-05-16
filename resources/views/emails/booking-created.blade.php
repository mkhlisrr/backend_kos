<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 20px; }
  .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,.1); }
  .header { background: #059669; padding: 32px; text-align: center; }
  .header h1 { color: white; margin: 0; font-size: 24px; }
  .header p { color: #a7f3d0; margin: 8px 0 0; }
  .body { padding: 32px; }
  .code-box { background: #f0fdf4; border: 2px dashed #059669; border-radius: 8px; padding: 16px; text-align: center; margin: 24px 0; }
  .code-box .code { font-size: 28px; font-weight: bold; color: #065f46; letter-spacing: 2px; }
  .info-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6; }
  .info-label { color: #6b7280; font-size: 14px; }
  .info-value { color: #111827; font-weight: 600; font-size: 14px; }
  .bank-box { background: #fffbeb; border: 1px solid #fcd34d; border-radius: 8px; padding: 16px; margin: 20px 0; }
  .bank-box h3 { color: #92400e; margin: 0 0 12px; font-size: 16px; }
  .total-box { background: #059669; border-radius: 8px; padding: 16px; text-align: center; margin: 20px 0; }
  .total-box .amount { font-size: 28px; font-weight: bold; color: white; }
  .total-box p { color: #a7f3d0; margin: 4px 0 0; font-size: 14px; }
  .footer { background: #f9fafb; padding: 24px; text-align: center; color: #9ca3af; font-size: 12px; }
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>🏠 KosKita</h1>
    <p>Konfirmasi Pemesanan Kamar Kos</p>
  </div>
  <div class="body">
    <p>Halo <strong>{{ $booking->user->name }}</strong>,</p>
    <p>Pemesanan kos Anda telah berhasil dibuat. Berikut detail sewaan Anda:</p>

    <div class="code-box">
      <p style="color:#6b7280;margin:0 0 4px;font-size:13px;">Kode Pemesanan</p>
      <div class="code">{{ $booking->booking_code }}</div>
    </div>

    <div class="info-row"><span class="info-label">Nama Kos</span><span class="info-value">{{ $booking->kos->name }}</span></div>
    <div class="info-row"><span class="info-label">Nama Kamar</span><span class="info-value">{{ $booking->room->name }} ({{ ucfirst($booking->room->type) }})</span></div>
    <div class="info-row"><span class="info-label">Mulai Sewa</span><span class="info-value">{{ $booking->start_date->format('d M Y') }}</span></div>
    <div class="info-row"><span class="info-label">Selesai Sewa</span><span class="info-value">{{ $booking->end_date->format('d M Y') }}</span></div>
    <div class="info-row"><span class="info-label">Durasi</span><span class="info-value">{{ $booking->duration_months }} Bulan</span></div>
    <div class="info-row"><span class="info-label">Harga/Bulan</span><span class="info-value">Rp {{ number_format($booking->price_per_month, 0, ',', '.') }}</span></div>

    <div class="total-box">
      <p style="color:#a7f3d0;margin:0 0 4px;font-size:13px;">Total yang Harus Ditransfer</p>
      <div class="amount">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</div>
    </div>

    @if($booking->kos->bankAccounts->count() > 0)
    <div class="bank-box">
      <h3>⚠️ Rekening Transfer</h3>
      @foreach($booking->kos->bankAccounts->where('is_active', true) as $bank)
      <div style="margin-bottom:12px;">
        <strong>{{ $bank->bank_name }}</strong><br>
        No. Rekening: <strong>{{ $bank->account_number }}</strong><br>
        A/N: {{ $bank->account_holder }}
      </div>
      @endforeach
      <p style="color:#92400e;font-size:13px;margin:8px 0 0;">⚠️ Transfer TEPAT sesuai jumlah. Biaya transfer ditanggung penyewa.</p>
    </div>
    @endif

    <p style="color:#6b7280;font-size:14px;">Setelah transfer, segera upload bukti pembayaran melalui aplikasi KosKita. Anda memiliki waktu <strong>1 jam</strong> untuk membatalkan pesanan.</p>
  </div>
  <div class="footer">
    <p>© {{ date('Y') }} KosKita. Semua hak dilindungi.</p>
    <p>Jangan balas email ini. Untuk bantuan hubungi kami melalui aplikasi.</p>
  </div>
</div>
</body>
</html>
