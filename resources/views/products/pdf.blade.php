<!-- <!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Product Report</title>
</head>

<body>
    <h1>Shopify Products</h1>
    <ul>
        @foreach($products as $p)
            <li>{{ $p['title'] ?? 'No title' }}</li>
        @endforeach
    </ul>
</body>

</html> -->

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Product Report - {{ $shop->shop_domain ?? 'Shopify Store' }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            margin: 20px;
        }

        h1 {
            text-align: center;
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #444;
            padding: 8px 10px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }

        tr:nth-child(even) {
            background-color: #fafafa;
        }
    </style>
</head>

<body>
    <h1>Product Report - {{ $shop->shop_domain }}</h1>

    <table>
        <thead>
            <tr>
                <!-- <th>ID</th> -->
                <th>Title</th>
                <th>Price</th>
                <!-- <th>Stock</th> -->
                <th>Status</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $p)
                <tr>
                    <!-- <td>{{ $p['id'] }}</td> -->
                    <td>{{ $p['title'] }}</td>
                    <td>
                        @if(!empty($p['variants'][0]['price']))
                            {{ $p['variants'][0]['price'] }}
                        @else
                            -
                        @endif
                    </td>
                    <!-- <td>
                            @if(!empty($p['variants'][0]['stock']))
                                {{ $p['variants'][0]['stock'] }}
                            @else
                                0
                            @endif
                        </td> -->
                    <td>{{ $p['status'] }}</td>
                    <td>{{ \Carbon\Carbon::parse($p['created_at'])->format('Y-m-d') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>