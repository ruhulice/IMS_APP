<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CS Report</title>
    <style>
        @media print {
            @page {
                size: A4;
                margin: 10mm;
            }

            #printPageButton {
                display: none;
            }
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 10mm;
            width: 210mm;
            height: auto;
            box-sizing: border-box;
        }

        .main_container {
            width: 100%;
            box-sizing: border-box;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .header img {
            width: 100px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .header p {
            margin: 5px 0;
            font-size: 14px;
        }

        .content p {
            margin: 4px 0;
            font-size: 14px;
        }

        table.table-container {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table.table-container th,
        table.table-container td {
            border: 1px solid #000;
            padding: 6px;
            font-size: 14px;
            text-align: left;
        }

        table.table-container th {
            background-color: #f0f0f0;
        }

        .total-row {
            font-weight: bold;
            background-color: #f9f9f9;
        }

        .printButton {
            background-color: #04AA6D;
            border: none;
            color: white;
            padding: 10px 20px;
            font-size: 16px;
            margin: 10px;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <button id="printPageButton" class="printButton" onclick="window.print()">Print</button>

    <div class="main_container">
        <div class="header">
            <img src="{{ asset('assets/landing/images/iwm2024.png') }}" alt="Logo">
            <h1>INSTITUTE OF WATER MODELLING</h1>
            <p>IWM BHABAN, House 06, Road 3C, Block H, Sector 15, Uttara, Dhaka 1230, Bangladesh</p>
            <p><strong>Internal Memo: {{ $csdata[0]->id }}</strong></p>
            {{-- <p>Sl No. <strong>{{ $items[0]->id }}</strong></p> --}}
        </div>
        <div class="content">
            <p><strong>TO: </strong>Executive Director</p>
            <p><strong>Through: </strong> DED (Operation)</p>
            <p><strong>Through: </strong> Director, {{ $csdata[0]->divisionname }} Division</p>
            <p><strong>From: </strong> {{ $csdata[0]->name }}</p>
            <p><strong>Subject: </strong> Procuring items.
            <p><strong>Date: </strong> {{ \Carbon\Carbon::parse($csdata[0]->csdate)->format('d M Y') }}</p>
            {{-- <p><strong>Category: </strong>{{ $csdata[0]->categoryname }}</p>
            <p><strong>Sub-Category: </strong>{{ $csdata[0]->subcategoryname }}</p> --}}
            <br>
            <hr>
            <br>
            <p><strong>Purpose of CS:</strong> {{ $csdata[0]->reqpurpose }}</p>
            <br>
        </div>
        <table class="table-container">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Vendor</th>
                    <th>Technical Specification</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Price (with VAT & IT)</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $currentVendor = null;
                    $vendorTotal = 0;
                    $serial = 1;
                @endphp

                @foreach ($csdata as $index => $req)
                    {{-- Check if vendor changed --}}
                    @if ($currentVendor !== $req->vendorname)
                        {{-- If this is not the first vendor, print total of previous vendor --}}
                        @if ($currentVendor !== null)
                            <tr class="table-secondary">
                                <td colspan="5" class="text-end"><strong>Total for {{ $currentVendor }}
                                        (BDT)
                                        :</strong></td>
                                <td class="text-right"><strong>{{ number_format($vendorTotal, 2) }}</strong></td>
                            </tr>
                        @endif
                        {{-- Start new vendor --}}
                        @php
                            $currentVendor = $req->vendorname;
                            $vendorTotal = 0;
                        @endphp
                    @endif

                    {{-- Print item row --}}
                    <tr>
                        <td>{{ $serial++ }}</td>
                        <td>{{ $req->vendorname }}</td>
                        <td>{{ $req->techspecification }}</td>
                        <td class="text-right">{{ number_format($req->unitprice, 2) }}</td>
                        <td class="text-center">{{ $req->quantity }}</td>
                        <td class="text-right">{{ number_format($req->totalprice, 2) }}</td>
                    </tr>

                    {{-- Accumulate vendor total --}}
                    @php
                        $vendorTotal += $req->totalprice;
                    @endphp

                    {{-- If this is the last row, print total for current vendor --}}
                    @if ($loop->last)
                        <tr class="table-secondary">
                            <td colspan="5" class="text-end"><strong>Total for {{ $currentVendor }}
                                    (BDT):</strong></td>
                            <td class="text-right"><strong>{{ number_format($vendorTotal, 2) }}</strong></td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>

        <div class="content">
            <p>From the CS mentioned above table it is found that <strong>{{ $mincsdata->vendorname }} </strong> quoted
                the
                lowest price of <strong>TK. {{ $mincsdata->totalprice }}</strong> for the accessories. </p>
            <p>I request your approval to procure</p>


            @foreach ($vendordata as $index => $item)
                <p>{{ $index + 1 }}. {{ $item->quantity }} Nos. {{ $item->subcategoryname }} from
                    {{ $item->vendorname }} at a
                    cost of TK. {{ $item->totalprice }}
                </p>
            @endforeach

            <p>
                <strong>Total cost of TK:
                    {{ number_format($mincsdata->totalprice, 2) }}</strong>
                (<span id="totalInWords"></span>)
                <strong>including VAT & IT.</strong>
            </p>
            <p>Recommended by the procurement committee:</p>
        </div>
        <div class="content" style="margin-top: 30px;">
            <div class="approval-flow-list" style="display: flex; gap: 20px; margin-top: 30px;">
                @foreach ($approvalFlows as $flow)
                    <div style="min-width: 50px;">
                        <p>{{ $flow->status }} By</p>
                        <br>
                        <p class="text-center">{{ $flow->name }} ({{ $flow->user_name }})</p>
                        <p>{{ $flow->submitdate }}</p>
                        <hr>
                        <p class="text-center"><strong>{{ $flow->designation }}</strong></p>

                    </div>
                @endforeach
            </div>
        </div>

    </div>
    <script>
        function numberToWords(num) {
            const a = [
                '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven',
                'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen',
                'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen',
                'Nineteen'
            ];
            const b = [
                '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty',
                'Sixty', 'Seventy', 'Eighty', 'Ninety'
            ];

            function convert(n) {
                if (n < 20) return a[n];
                if (n < 100) return b[Math.floor(n / 10)] + (n % 10 ? ' ' + a[n % 10] : '');
                if (n < 1000) return a[Math.floor(n / 100)] + ' Hundred' + (n % 100 ? ' and ' + convert(n % 100) : '');
                if (n < 100000) return convert(Math.floor(n / 1000)) + ' Thousand' + (n % 1000 ? ' ' + convert(n % 1000) :
                    '');
                if (n < 10000000) return convert(Math.floor(n / 100000)) + ' Lakh' + (n % 100000 ? ' ' + convert(n %
                    100000) : '');
                return convert(Math.floor(n / 10000000)) + ' Crore' + (n % 10000000 ? ' ' + convert(n % 10000000) : '');
            }

            return convert(num) + ' Taka only';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const total = parseFloat("{{ $mincsdata->totalprice }}");
            const inWords = numberToWords(Math.round(total));
            document.getElementById('totalInWords').innerText = inWords;
        });
    </script>

</body>

</html>
