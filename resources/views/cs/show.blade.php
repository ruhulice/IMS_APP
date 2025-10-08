@extends('layouts.backend-master')

@section('css_before')
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/bootstrap-select/css/bootstrap-select.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/bootstrap-datepicker/css/bootstrap-datepicker.css') }}" />
@endsection

@section('content')
    <div class="bg-body-light border-b">
        <div class="content py-1 text-center">
            <nav class="breadcrumb bg-body-light mb-1" style="font-size: 14px;">
                <a class="breadcrumb-item" href="{{ url('/dashboard') }}">
                    <i class="fa fa-dashboard"></i> Dashboard
                </a>
                <span class="breadcrumb-item active">CS Dashboard</span>
            </nav>
        </div>
    </div>

    <div class="content p-3">
        <!-- Requisition Info -->
        <div class="content mb-3">
            <div class="row">
                <div class="col-md-4"><strong>Memo No:</strong> {{ $csdata[0]->id }}</div>
                <div class="col-md-4"><strong>Date:</strong>
                    {{ \Carbon\Carbon::parse($csdata[0]->csdate)->format('d M Y') }}
                </div>
                <div class="col-md-4"><strong>Created By:</strong> {{ $csdata[0]->user_name }}</div>
            </div>
            {{-- <div class="row mt-2">
                <div class="col-md-4"><strong>Division:</strong> {{ $csdata[0]->divisionname }}</div>
                <div class="col-md-4"><strong>Project No:</strong> {{ $csdata[0]->projectno }}</div>
            </div> --}}
            <hr>
            <p><strong>Purpose of Requisition:</strong> {{ $csdata[0]->reqpurpose }}</p>
        </div>

        <!-- Requisition Table -->
        <div class="content mb-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-primary text-center">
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
            </div>
        </div>

        <!-- Approval Summary -->
        <div class="content">
            <p>From the CS mentioned above table it is found that <strong>{{ $mincsdata->vendorname }} </strong> quoted the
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

        <!-- Approver Comment and Actions -->
        <div class="content mt-2">
            <form action="{{ route('admin.cs.update', $csdata[0]->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group" style="min-width: 400px;">
                            <label class="font-weight-bold">Approver Comment</label>
                            <textarea class="form-control" id="approver_comment" name="approver_comment" rows="2"
                                placeholder="Enter your comment here...">{{ old('approver_comment') }}</textarea>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="d-flex justify-content-start mt-4">
                            <button type="submit" class="btn btn-success mr-2">Approve</button>
                            <a class="btn btn-warning mr-2" href="{{ route('admin.cs.index') }}">Reject</a>
                            <a class="btn btn-danger" href="{{ route('admin.cs.index') }}">Back</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('js_after')
    <script src="{{ asset('assets/js/plugins/bootstrap-select/js/bootstrap-select.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap-datepicker/js/bootstrap-datepicker.js') }}"></script>

    <!-- Script to toggle PDF views (if attachments are re-enabled) -->
    <script>
        function numberToWords(num) {
            const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
                'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen',
                'Nineteen'
            ];
            const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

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

            const toggleButtons = document.querySelectorAll('.togglePdf');
            toggleButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    const targetId = btn.getAttribute('data-target');
                    const pdfContainer = document.getElementById(targetId);
                    if (pdfContainer.style.display === 'none') {
                        pdfContainer.style.display = 'block';
                        btn.textContent = 'Hide PDF';
                    } else {
                        pdfContainer.style.display = 'none';
                        btn.textContent = 'View / Download';
                    }
                });
            });
        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            document.querySelectorAll(".togglePdf").forEach(button => {
                button.addEventListener("click", function() {
                    const targetId = this.getAttribute("data-target");
                    const target = document.getElementById(targetId);

                    if (!target) {
                        console.warn("PDF container not found for:", targetId);
                        return;
                    }

                    // Close all other PDF containers
                    document.querySelectorAll(".pdfContainer").forEach(container => {
                        if (container.id !== targetId) {
                            container.style.display = "none";
                        }
                    });

                    // Toggle this one
                    target.style.display =
                        (target.style.display === "none" || target.style.display === "") ?
                        "block" :
                        "none";
                });
            });
        });
    </script>
@endsection
