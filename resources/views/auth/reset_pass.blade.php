<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Kanisius - Buat Password Baru</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --navy: #1a2a6c;
            --navy-dark: #111c4e;
            --navy-mid: #243b8a;
            --gold: #c8b400;
            --gold-bright: #e0cc00;
            --text: #1a1f36;
            --muted: #7a8499;
            --border: #d8dce8;
            --error: #dc2626;
            --success: #16a34a;
        }

        html, body {
            height: 100%;
            font-family: 'Poppins', sans-serif;
            background: #fff;
            overflow-x: hidden;
        }

        body {
            display: flex;
            min-height: 100vh;
        }

        .left-section {
            position: relative;
            width: 44%;
            min-height: 100vh;
            background: linear-gradient(155deg, #1b2d72 0%, #0f1b4c 55%, #16255e 100%);
            overflow: hidden;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 48px;
            color: #fff;
        }

        .left-glow {
            position: absolute;
            width: 340px;
            height: 340px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(200, 180, 0, 0.22) 0%, transparent 70%);
            top: -80px;
            right: -80px;
            pointer-events: none;
        }

        .left-glow-bottom {
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.2) 0%, transparent 70%);
            bottom: -70px;
            left: -70px;
            pointer-events: none;
        }

        .left-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            width: fit-content;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(224, 204, 0, 0.4);
            color: #f7e45b;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .left-title {
            font-size: 32px;
            font-weight: 800;
            line-height: 1.25;
            margin-bottom: 14px;
            position: relative;
            z-index: 1;
        }

        .left-desc {
            font-size: 14px;
            line-height: 1.7;
            color: rgba(255, 255, 255, 0.8);
            max-width: 360px;
            position: relative;
            z-index: 1;
        }

        .right-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
            background: #fff;
        }

        .reset-container {
            width: 100%;
            max-width: 440px;
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 18px;
            margin-bottom: 30px;
        }

        .brand-ekanisius {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-ekanisius img {
            width: 44px;
            height: 44px;
            object-fit: contain;
        }

        .brand-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
        }

        .header-divider {
            width: 1.5px;
            height: 34px;
            background: #dce1ee;
        }

        .brand-sakti img {
            width: 120px;
            height: auto;
            object-fit: contain;
        }

        .form-title {
            font-size: 26px;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 6px;
        }

        .form-desc {
            font-size: 13.5px;
            color: var(--muted);
            line-height: 1.6;
            margin-bottom: 24px;
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 18px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 7px;
        }

        .input-wrapper {
            position: relative;
        }

        .form-input {
            width: 100%;
            height: 48px;
            padding: 0 46px 0 15px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            color: var(--text);
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-input:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(26, 42, 108, 0.1);
        }

        .form-input.is-invalid {
            border-color: var(--error);
            background: #fff8f8;
        }

        .toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            padding: 4px 6px;
        }

        .error-msg {
            display: block;
            font-size: 12px;
            color: var(--error);
            margin-top: 5px;
        }

        .strength-wrap {
            margin-top: 8px;
        }

        .strength-bar {
            height: 5px;
            background: #e5e9f4;
            border-radius: 99px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: width 0.25s ease, background 0.25s ease;
        }

        .strength-label {
            display: block;
            font-size: 11.5px;
            color: var(--muted);
            margin-top: 4px;
        }

        .submit-btn {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 11px;
            background: var(--navy);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s;
            margin-top: 6px;
        }

        .submit-btn:hover {
            background: var(--navy-dark);
            transform: translateY(-1px);
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .footer-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 20px;
            font-size: 13px;
            color: var(--muted);
            flex-wrap: wrap;
        }

        .footer-links a {
            color: var(--navy);
            font-weight: 600;
            text-decoration: none;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 900px) {
            body { flex-direction: column; }
            .left-section {
                width: 100%;
                min-height: auto;
                padding: 32px 24px;
            }
            .left-title { font-size: 24px; }
        }
    </style>
</head>
<body>
    <div class="left-section">
        <div class="left-glow"></div>
        <div class="left-glow-bottom"></div>
        <div class="left-badge">Keamanan Akun · SAKTI Portal</div>
        <h1 class="left-title">Atur Ulang Password Akun Anda</h1>
        <p class="left-desc">
            Gunakan password baru minimal 8 karakter dengan kombinasi huruf dan angka agar akun pendaftaran putra-putri Anda tetap aman.
        </p>
    </div>

    <div class="right-section">
        <div class="reset-container">
            <div class="header">
                <div class="brand-ekanisius">
                    <img src="{{ asset('img/image 1 (1).png') }}" alt="E-Kanisius Logo">
                    <span class="brand-name">E-Kanisius</span>
                </div>
                <div class="header-divider"></div>
                <div class="brand-sakti">
                    <img src="{{ asset('img/E-Kanisius 1.png') }}" alt="SAKTI Logo">
                </div>
            </div>

            <h2 class="form-title">Buat Password Baru</h2>
            <p class="form-desc">
                Masukkan alamat email terdaftar dan password baru untuk menyelesaikan proses reset password.
            </p>

            @if ($errors->any())
                <div class="alert-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" id="resetPasswordForm" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="form-group">
                    <label for="email" class="form-label">Email Terdaftar</label>
                    <div class="input-wrapper">
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-input @error('email') is-invalid @enderror"
                            value="{{ old('email', $email) }}"
                            placeholder="nama@email.com"
                            required
                            autocomplete="email"
                        >
                    </div>
                    @error('email')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password Baru</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input @error('password') is-invalid @enderror"
                            placeholder="Minimal 8 karakter"
                            minlength="8"
                            required
                            autocomplete="new-password"
                        >
                        <button type="button" class="toggle-btn" onclick="toggleField('password', this)">Lihat</button>
                    </div>
                    <div class="strength-wrap">
                        <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                        <span class="strength-label" id="strengthLabel">Minimal 8 karakter</span>
                    </div>
                    @error('password')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-input"
                            placeholder="Ulangi password baru"
                            minlength="8"
                            required
                            autocomplete="new-password"
                        >
                        <button type="button" class="toggle-btn" onclick="toggleField('password_confirmation', this)">Lihat</button>
                    </div>
                    <span class="error-msg" id="confirmError" style="display:none;">Konfirmasi password tidak cocok.</span>
                </div>

                <button type="submit" class="submit-btn" id="submitResetBtn">Simpan Password Baru</button>

                <div class="footer-links">
                    <a href="{{ route('password.request') }}">Minta link baru</a>
                    <a href="{{ route('login') }}">Kembali ke Login</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleField(id, btn) {
            const input = document.getElementById(id);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Tutup' : 'Lihat';
        }

        const pwdInput = document.getElementById('password');
        const confirmInput = document.getElementById('password_confirmation');
        const confirmError = document.getElementById('confirmError');
        const strengthFill = document.getElementById('strengthFill');
        const strengthLabel = document.getElementById('strengthLabel');

        pwdInput.addEventListener('input', () => {
            const val = pwdInput.value;
            let score = 0;
            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/\d/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            const configs = [
                { width: '0%', color: '#e5e9f4', text: 'Minimal 8 karakter' },
                { width: '25%', color: '#dc2626', text: 'Lemah' },
                { width: '55%', color: '#f59e0b', text: 'Cukup' },
                { width: '80%', color: '#2563eb', text: 'Baik' },
                { width: '100%', color: '#16a34a', text: 'Kuat' },
            ];

            const cfg = val.length === 0 ? configs[0] : configs[Math.max(1, score)];
            strengthFill.style.width = cfg.width;
            strengthFill.style.background = cfg.color;
            strengthLabel.textContent = cfg.text;
        });

        document.getElementById('resetPasswordForm').addEventListener('submit', (e) => {
            const emailInput = document.getElementById('email');
            let hasError = false;

            if (!emailInput.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim())) {
                emailInput.classList.add('is-invalid');
                hasError = true;
            } else {
                emailInput.classList.remove('is-invalid');
            }

            if (pwdInput.value.length < 8) {
                pwdInput.classList.add('is-invalid');
                hasError = true;
            } else {
                pwdInput.classList.remove('is-invalid');
            }

            if (pwdInput.value !== confirmInput.value) {
                confirmInput.classList.add('is-invalid');
                confirmError.style.display = 'block';
                hasError = true;
            } else {
                confirmInput.classList.remove('is-invalid');
                confirmError.style.display = 'none';
            }

            if (hasError) {
                e.preventDefault();
                return;
            }

            const btn = document.getElementById('submitResetBtn');
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        });
    </script>
</body>
</html>
