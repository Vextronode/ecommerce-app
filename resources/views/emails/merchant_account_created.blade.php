<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Mitra Pedagang CibendaMart</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f4f6f8;
            margin: 0;
            padding: 0;
            color: #1f2937;
            -webkit-text-size-adjust: none;
        }
        .wrapper {
            width: 100%;
            background-color: #f4f6f8;
            padding: 30px 12px;
        }
        .main-card {
            background-color: #ffffff;
            margin: 0 auto;
            max-width: 580px;
            border-radius: 16px;
            border: 1px solid #e5e7eb;
            overflow: hidden;
        }
        .header {
            background-color: #ed7218;
            padding: 28px 24px;
            text-align: center;
            color: #ffffff;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
        }
        .header p {
            margin: 6px 0 0;
            font-size: 13px;
            opacity: 0.92;
        }
        .content {
            padding: 24px;
            font-size: 14px;
            line-height: 1.6;
        }
        .cred-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            margin: 16px 0;
        }
        .cred-row {
            margin-bottom: 10px;
        }
        .cred-row:last-child {
            margin-bottom: 0;
        }
        .cred-label {
            font-size: 11px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            display: block;
        }
        .cred-value {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
            word-break: break-all;
        }
        .btn-group {
            margin: 22px 0 14px;
        }
        .btn {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            margin-right: 8px;
            margin-bottom: 8px;
        }
        .btn-primary {
            background-color: #ed7218;
            color: #ffffff;
        }
        .btn-secondary {
            background-color: #1f2937;
            color: #ffffff;
        }
        .note {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 12px;
            color: #92400e;
            margin-top: 16px;
        }
        .footer {
            padding: 16px 24px;
            background-color: #f9fafb;
            border-top: 1px solid #e5e7eb;
            font-size: 12px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-card">
            <div class="header">
                <h1>Selamat Bergabung di CibendaMart</h1>
                <p>Akun Mitra Pedagang Anda telah aktif</p>
            </div>
            <div class="content">
                <p>Halo <strong>{{ $ownerName }}</strong>,</p>
                <p>Akun mitra pedagang untuk toko <strong>{{ $storeName }}</strong> telah dibuat oleh Administrator Desa Cibenda. Berikut detail akses masuk Anda:</p>

                <div class="cred-box">
                    <div class="cred-row">
                        <span class="cred-label">Nama Toko</span>
                        <span class="cred-value">{{ $storeName }}</span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-label">Username Toko</span>
                        <span class="cred-value">{{ $storeSlug }}</span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-label">Email Login</span>
                        <span class="cred-value">{{ $email }}</span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-label">Kata Sandi Awal</span>
                        <span class="cred-value">{{ $plainPassword }}</span>
                    </div>
                </div>

                <div class="btn-group">
                    <a href="{{ $loginUrl }}" class="btn btn-primary">Masuk Portal Pedagang</a>
                    <a href="{{ $dashboardUrl }}" class="btn btn-secondary">Buka Dashboard Toko</a>
                </div>

                <p style="font-size: 12px; color: #4b5563;">
                    Link Login: <a href="{{ $loginUrl }}">{{ $loginUrl }}</a><br>
                    Link Dashboard: <a href="{{ $dashboardUrl }}">{{ $dashboardUrl }}</a>
                </p>

                <div class="note">
                    Demi keamanan akun Anda, sistem akan meminta Anda mengganti kata sandi awal dan melengkapi profil toko saat pertama kali masuk.
                </div>
            </div>
            <div class="footer">
                CibendaMart - Platform UMKM Desa Cibenda, Kabupaten Pangandaran
            </div>
        </div>
    </div>
</body>
</html>
