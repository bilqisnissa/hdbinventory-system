<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approval Stok Keluar</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            color: #333;
        }

        .wrapper {
            max-width: 600px;
            margin: 30px auto;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header {
            background: #1e40af;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            color: #fff;
            font-size: 22px;
        }

        .header p {
            color: #93c5fd;
            font-size: 13px;
            margin-top: 5px;
        }

        .badge {
            display: inline-block;
            background: #fef3c7;
            color: #d97706;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-top: 10px;
        }

        .body {
            padding: 30px;
        }

        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #64748b;
        }

        .info-value {
            font-weight: bold;
            color: #1e293b;
        }

        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #475569;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-bottom: 20px;
        }

        th {
            background: #f1f5f9;
            padding: 10px 12px;
            text-align: left;
            color: #475569;
            font-size: 12px;
        }

        td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        .qty {
            font-weight: bold;
            color: #ea580c;
        }

        .stock-ok {
            color: #16a34a;
            font-weight: bold;
        }

        .stock-low {
            color: #dc2626;
            font-weight: bold;
        }

        .btn-group {
            text-align: center;
            margin: 25px 0;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            margin: 0 8px;
        }

        .btn-approve {
            background: #16a34a;
            color: #fff;
        }

        .btn-reject {
            background: #dc2626;
            color: #fff;
        }

        .note {
            background: #fef9c3;
            border-left: 4px solid #facc15;
            padding: 12px 16px;
            border-radius: 4px;
            font-size: 13px;
            color: #713f12;
            margin-bottom: 20px;
        }

        .footer {
            background: #f8fafc;
            padding: 20px 30px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>

<body>
    <div class="wrapper">

        {{-- Header --}}
        <div class="header">
            <h1>📦 Permintaan Stok Keluar</h1>
            <p>Memerlukan persetujuan Anda</p>
            <span class="badge">⏳ PENDING APPROVAL</span>
        </div>

        {{-- Body --}}
        <div class="body">

            <p style="font-size:14px; color:#475569; margin-bottom:20px;">
                Halo <strong>{{ $stockOut->approver?->name ?? 'Super Admin' }}</strong>, ada permintaan stok keluar baru
                yang memerlukan approval Anda.
            </p>

            {{-- Info Transaksi --}}
            <div class="section-title">Detail Transaksi</div>
            <div class="info-box">
                <div class="info-row">
                    <span class="info-label">No. Referensi </span>
                    <span class="info-value" style="font-family:monospace;">{{ $stockOut->reference_number }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Dibuat Oleh : </span>
                    <span class="info-value" style="color:#2563eb;">
                        👤 {{ $stockOut->creator->name }}
                        ({{ $stockOut->creator->division?->name ?? '-' }})
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email Pembuat : </span>
                    <span class="info-value">{{ $stockOut->creator->email }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Customer : </span>
                    <span class="info-value">{{ $stockOut->customer->name }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Departemen : </span>
                    <span class="info-value">{{ $stockOut->customer->department ?? '-' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal : </span>
                    <span class="info-value">{{ $stockOut->date->format('d F Y') }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Waktu Pengajuan : </span>
                    <span class="info-value">{{ $stockOut->created_at->format('d F Y, H:i') }}</span>
                </div>
                @if ($stockOut->notes)
                    <div class="info-row">
                        <span class="info-label">Keterangan : </span>
                        <span class="info-value">{{ $stockOut->notes }}</span>
                    </div>
                @endif
            </div>

            {{-- Lampiran Gambar jika ada --}}
            @if ($stockOut->image)
                <div class="section-title">Lampiran Foto</div>
                <div style="text-align:center; margin-bottom:20px;">
                    <img src="{{ asset('storage/' . $stockOut->image) }}" alt="Lampiran"
                        style="max-width:100%; max-height:300px; border-radius:8px; border:1px solid #e2e8f0;">
                </div>
            @endif

            {{-- Daftar Barang --}}
            <div class="section-title">Barang yang Diminta</div>
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Divisi</th>
                        <th style="text-align:center;">Qty Diminta</th>
                        <th style="text-align:center;">Stok Tersedia</th>
                        <th style="text-align:center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stockOut->items as $outItem)
                        <tr>
                            <td style="font-family:monospace; font-size:12px;">{{ $outItem->item->code }}</td>
                            <td>{{ $outItem->item->name }}</td>
                            <td>{{ $outItem->item->division->name }}</td>
                            <td style="text-align:center;" class="qty">
                                {{ number_format($outItem->quantity) }} {{ $outItem->item->unit }}
                            </td>
                            <td style="text-align:center;"
                                class="{{ $outItem->item->stock >= $outItem->quantity ? 'stock-ok' : 'stock-low' }}">
                                {{ number_format($outItem->item->stock) }} {{ $outItem->item->unit }}
                            </td>
                            <td style="text-align:center;">
                                @if ($outItem->item->stock >= $outItem->quantity)
                                    <span
                                        style="background:#dcfce7;color:#8cf7b3;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:bold;">
                                        ✓ Cukup
                                    </span>
                                @else
                                    <span
                                        style="background:#fee2e2;color:#dd6161;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:bold;">
                                        ✗ Kurang
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Catatan --}}
            <div class="note">
                ⚠️ Stok barang akan <strong>langsung berkurang</strong> ketika Anda menekan tombol Approve.
                Pastikan stok tersedia mencukupi sebelum menyetujui permintaan ini.
            </div>

            {{-- Tombol Approve / Reject --}}
            <div class="btn-group">
                <a href="{{ $approveUrl }}" class="btn btn-approve">
                    ✓ &nbsp; Approve
                </a>
                <a href="{{ $rejectUrl }}" class="btn btn-reject">
                    ✗ &nbsp; Reject
                </a>
            </div>

            <p style="text-align:center;font-size:12px;color:#94a3b8;">
                Atau login ke aplikasi:
                <a href="{{ url('/') }}" style="color:#3b82f6;">{{ url('/') }}</a>
            </p>

        </div>

        {{-- Footer --}}
        <div class="footer">
            <p>Email ini dikirim otomatis oleh <strong>Inventory System</strong></p>
            <p style="margin-top:4px;">Jangan balas email ini &bull; {{ now()->format('d F Y, H:i') }}</p>
        </div>

    </div>
</body>

</html>
