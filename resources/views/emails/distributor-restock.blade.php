<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $emailSubject }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1E2433; background-color: #F1F5F9; margin: 0; padding: 24px;">
<div style="max-width: 620px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 12px; overflow: hidden;">
    <div style="background-color: #1E2433; color: #FFFFFF; padding: 20px 24px; border-bottom: 4px solid #F59E0B;">
        <div style="font-size: 12px; font-weight: bold; color: #FCD34D; text-transform: uppercase; letter-spacing: 0.05em;">
            UMKM TJSL · PT POS Indonesia
        </div>
        <h1 style="margin: 6px 0 0 0; font-size: 18px; font-weight: 800; color: #FFFFFF;">
            {{ $poNumber ? 'Purchase Order: '.$poNumber : 'Permintaan Pasokan Stok Barang' }}
        </h1>
    </div>

    <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
        <p style="margin-top: 0;">Halo <strong>{{ $distributor->name }}</strong>,</p>
        <p>
            @if($poNumber)
                Berikut adalah rincian <strong>Purchase Order ({{ $poNumber }})</strong> dari toko <strong>UMKM TJSL</strong> untuk pasokan stok barang berikut:
            @else
                Berikut kami sampaikan informasi stok barang di toko <strong>UMKM TJSL</strong> yang perlu segera dipasok/dikirimkan:
            @endif
        </p>

        @if(!empty($items))
            <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px;">
                <thead>
                <tr style="background-color: #F8FAFC; border-bottom: 2px solid #CBD5E1; text-align: left;">
                    <th style="padding: 10px 8px;">Produk</th>
                    <th style="padding: 10px 8px; text-align: right;">Stok Saat Ini</th>
                    <th style="padding: 10px 8px; text-align: right;">Qty Pasok</th>
                </tr>
                </thead>
                <tbody>
                @foreach($items as $item)
                    <tr style="border-bottom: 1px solid #E2E8F0;">
                        <td style="padding: 10px 8px;">
                            <strong>{{ $item['name'] }}</strong><br>
                            <span style="color: #475569; font-size: 11px;">{{ $item['barcode'] }}</span>
                        </td>
                        <td style="padding: 10px 8px; text-align: right; color: #B91C1C;">
                            {{ $item['stock'] }} {{ $item['unit'] }} (Min: {{ $item['min_stock'] }})
                        </td>
                        <td style="padding: 10px 8px; text-align: right; font-weight: bold;">
                            {{ $item['qty'] }} {{ $item['unit'] }}
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif

        @if($totalAmount !== null)
            <div style="margin: 12px 0; padding: 10px 14px; background-color: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 13px; text-align: right;">
                Estimasi Total Nilai PO: <strong>Rp {{ number_format($totalAmount, 0, ',', '.') }}</strong>
            </div>
        @endif

        @if($notes)
            <div style="background-color: #FEF3C7; border: 1px solid #FCD34D; border-radius: 8px; padding: 12px 14px; margin: 16px 0; font-size: 13px;">
                <strong>Catatan Admin Toko:</strong><br>
                {{ $notes }}
            </div>
        @endif

        <p style="margin-bottom: 0; font-size: 12px; color: #475569;">
            Dikirim oleh: <strong>{{ $requestedBy }}</strong> · {{ now()->format('d/m/Y H:i') }}
        </p>
    </div>
</div>
</body>
</html>
