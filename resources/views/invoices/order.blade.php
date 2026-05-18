<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Invoice #{{ $order->id }}</title>

    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            direction: ltr;
            text-align: left;
            color: #333;
            line-height: 1.2;
        }

        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 20px;
            border: 1px solid #eee;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .title {
            color: #2c3e50;
            font-size: 22px;
            font-weight: bold;
        }

        .info-table,
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .items-table th {
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            padding: 8px;
            text-align: left;
        }

        .items-table td {
            padding: 8px;
            border-bottom: 1px solid #eee;
        }

        .total-section {
            margin-top: 20px;
            text-align: right;
        }

        .total-amount {
            font-size: 18px;
            font-weight: bold;
            color: #e74c3c;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <div class="invoice-box">

        <table class="header-table">
            <tr>
                <td class="title">Electronic Purchase Invoice</td>
                <td style="text-align: right;">
                    Order Number: #{{ $order->id }}
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td>
                    <strong>Customer Information:</strong><br>
                    Name: {{ $order->user->name ?? 'Default Customer' }}<br>
                    Order Date: {{ $order->created_at->format('Y-m-d H:i') }}
                </td>

                <td style="text-align: right;">
                    <strong>E-Commerce Store</strong><br>
                    Parallel Programming Project 2026<br>
                    Damascus, Syria
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>

            <tbody>
                @if($order->items && $order->items->count() > 0)

                    @foreach($order->items as $item)
                        <tr>
                            <td>{{ $item->product->name ?? 'General Product' }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ number_format($item->price, 2) }} SYP</td>
                            <td>{{ number_format($item->quantity * $item->price, 2) }} SYP</td>
                        </tr>
                    @endforeach

                @else

                    <tr>
                        <td>Quick Purchase Product</td>
                        <td>1</td>
                        <td>{{ number_format($order->total_amount, 2) }} SYP</td>
                        <td>{{ number_format($order->total_amount, 2) }} SYP</td>
                    </tr>

                @endif
            </tbody>
        </table>

        <div class="total-section">
            <p>Total Amount Due:</p>

            <span class="total-amount">
                {{ number_format($order->total_amount, 2) }} SYP
            </span>
        </div>

        <div class="footer">
            This invoice was processed asynchronously within the high-performance processing engine system.
        </div>

    </div>
</body>

</html>
