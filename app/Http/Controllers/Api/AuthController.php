<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\OtpVerificationMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    // ────────────────────────────────────────────────
    //  REGISTER — buat user + kirim OTP, belum login
    // ────────────────────────────────────────────────
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|min:3|max:255',
            'email'      => 'required|email|unique:users,email',
            'password'   => ['required', 'confirmed', PasswordRule::min(8)],
            'phone'      => 'required|string|min:10|max:20',
            'occupation' => 'required|in:mahasiswa,karyawan,wiraswasta,lainnya',
            'gender'     => 'required|in:laki-laki,perempuan',
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau langsung login.'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name'       => $request->name,
            'email'      => $request->email,
            'password'   => Hash::make($request->password),
            'phone'      => $request->phone,
            'occupation' => $request->occupation,
            'gender'     => $request->gender,
            'role'       => 'user',
            // email_verified_at = null → belum terverifikasi
        ]);

        $this->sendOtp($user->email, $user->name);

        return response()->json([
            'message' => 'Registrasi berhasil! Kode OTP telah dikirim ke email Anda.',
            'email'   => $user->email,
        ], 201);
    }

    // ────────────────────────────────────────────────
    //  VERIFY OTP — validasi OTP, aktifkan akun, login
    // ────────────────────────────────────────────────
    public function verifyOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'otp'   => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $otpRecord = EmailOtp::where('email', $request->email)
            ->whereNull('used_at')
            ->latest()
            ->first();

        if (!$otpRecord) {
            return response()->json(['message' => 'OTP tidak ditemukan. Kirim ulang OTP.'], 422);
        }

        if ($otpRecord->isExpired()) {
            return response()->json(['message' => 'OTP sudah kadaluarsa. Kirim ulang OTP.', 'expired' => true], 422);
        }

        if ($otpRecord->otp !== $request->otp) {
            return response()->json(['message' => 'Kode OTP tidak valid. Periksa kembali.'], 422);
        }

        // Tandai OTP sebagai sudah dipakai
        $otpRecord->update(['used_at' => now()]);

        // Aktifkan akun user
        $user = User::where('email', $request->email)->first();
        $user->update(['email_verified_at' => now()]);

        // Langsung buat token → user auto-login
        $expiration = (int) config('sanctum.expiration', 120);
        $token = $user->createToken('koskita-token', ['*'], now()->addMinutes($expiration))->plainTextToken;

        return response()->json([
            'message' => 'Email berhasil diverifikasi! Selamat datang di KosKita.',
            'user'    => $user,
            'token'   => $token,
        ]);
    }

    // ────────────────────────────────────────────────
    //  RESEND OTP — invalidate lama, kirim OTP baru
    // ────────────────────────────────────────────────
    public function resendOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        if ($user->email_verified_at) {
            return response()->json(['message' => 'Email sudah terverifikasi.'], 422);
        }

        // Throttle: cek apakah OTP terakhir dikirim kurang dari 60 detik lalu
        $lastOtp = EmailOtp::where('email', $request->email)->latest()->first();
        if ($lastOtp && $lastOtp->created_at->diffInSeconds(now()) < 60) {
            $wait = 60 - $lastOtp->created_at->diffInSeconds(now());
            return response()->json([
                'message' => "Tunggu {$wait} detik sebelum mengirim ulang OTP.",
                'wait_seconds' => $wait,
            ], 429);
        }

        $this->sendOtp($user->email, $user->name);

        return response()->json(['message' => 'OTP baru telah dikirim ke email Anda.']);
    }

    // ────────────────────────────────────────────────
    //  LOGIN — cek verifikasi email
    // ────────────────────────────────────────────────
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (!Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }

        $user = Auth::user();

        // Cek verifikasi email
        if (!$user->email_verified_at) {
            Auth::logout();
            // Kirim ulang OTP otomatis
            $this->sendOtp($user->email, $user->name);
            return response()->json([
                'message'          => 'Email belum diverifikasi. Kode OTP baru telah dikirim ke email Anda.',
                'needs_otp'        => true,
                'email'            => $user->email,
            ], 403);
        }

        $user->tokens()->delete();
        $expiration = (int) config('sanctum.expiration', 120);
        $token = $user->createToken('koskita-token', ['*'], now()->addMinutes($expiration))->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'user'    => $user,
            'token'   => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()]);
    }

    // ────────────────────────────────────────────────
    //  FORGOT PASSWORD — kirim link reset 10 menit
    // ────────────────────────────────────────────────
    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json(['message' => 'Link reset password telah dikirim ke email Anda.']);
        }

        return response()->json(['message' => 'Gagal mengirim link reset. Coba lagi.'], 500);
    }

    // ────────────────────────────────────────────────
    //  CHECK RESET TOKEN — cek validitas sebelum tampil form
    // ────────────────────────────────────────────────
    public function checkResetToken(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json(['valid' => false, 'message' => 'Parameter tidak lengkap.'], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['valid' => false, 'message' => 'Email tidak ditemukan.'], 422);
        }

        // Gunakan Password broker untuk cek token
        $broker = Password::broker();
        $valid  = $broker->tokenExists($user, $request->token);

        if (!$valid) {
            return response()->json(['valid' => false, 'message' => 'Link sudah kadaluarsa atau tidak valid.']);
        }

        return response()->json(['valid' => true]);
    }

    // ────────────────────────────────────────────────
    //  RESET PASSWORD
    // ────────────────────────────────────────────────
    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                $user->tokens()->delete();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Password berhasil direset. Silakan login.']);
        }

        return response()->json(['message' => 'Link sudah kadaluarsa atau tidak valid.', 'expired' => true], 422);
    }

    // ────────────────────────────────────────────────
    //  HELPER — generate & kirim OTP
    // ────────────────────────────────────────────────
    private function sendOtp(string $email, string $name): void
    {
        // Hapus OTP lama yang belum dipakai
        EmailOtp::where('email', $email)->whereNull('used_at')->delete();

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailOtp::create([
            'email'      => $email,
            'otp'        => $otp,
            'expires_at' => now()->addMinutes(10),
        ]);

        Mail::to($email)->send(new OtpVerificationMail($otp, $name));
    }
}
