<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi - {{ $transaction->invoice_number }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            margin: 0 auto;
            padding: 20px;
            max-width: 800px;
            color: #000;
        }
        h2, h3, p {
            margin: 5px 0;
            text-align: center;
        }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .divider {
            border-bottom: 1px dashed #000;
            margin: 10px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            font-size: 12px;
            padding: 2px 0;
        }
        .bold { font-weight: bold; }
        .btn-print {
            display: block;
            width: 100%;
            padding: 10px;
            margin-top: 20px;
            background-color: #000;
            color: #fff;
            border: none;
            cursor: pointer;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; margin: 0; }
        }
    </style>
</head>
<body>
    <h2>VANADAA TIRTA</h2>
    <p>Depot Air Minum & Galon</p>
    <div class="divider"></div>
    
    <table>
        <tr>
            <td class="text-left">No. Nota</td>
            <td class="text-right">{{ $transaction->invoice_number }}</td>
        </tr>
        <tr>
            <td class="text-left">Tanggal</td>
            <td class="text-right">{{ \Carbon\Carbon::parse($transaction->date)->format('d M Y') }}</td>
        </tr>
        <tr>
            <td class="text-left">Pelanggan</td>
            <td class="text-right">{{ $transaction->customer->name ?? 'Guest' }}</td>
        </tr>
        <tr>
            <td class="text-left">Pembayaran</td>
            <td class="text-right">{{ ucfirst($transaction->payment_method) }}</td>
        </tr>
    </table>
    
    <div class="divider"></div>
    
    <table>
        @foreach($transaction->transactionDetails as $detail)
        <tr>
            <td colspan="2" class="text-left bold">{{ $detail->product->name }}</td>
        </tr>
        <tr>
            <td class="text-left">{{ $detail->qty_kirim_isi }} x {{ number_format($detail->price, 0, ',', '.') }}</td>
            <td class="text-right">{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </table>
    
    <div class="divider"></div>
    
    <table>
        <tr>
            <td class="text-left bold">TOTAL</td>
            <td class="text-right bold">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</td>
        </tr>
    </table>
    
    <div class="divider"></div>
    
    <p>Terima Kasih</p>
    <p>Semoga Hari Anda Menyenangkan</p>
    
    <button class="btn-print no-print" onclick="window.print()">Print Struk</button>
</body>
</html>
