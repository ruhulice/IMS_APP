@extends('layouts.backend-master')
@section('title', 'SDEMS Memo Create')

@section('css_before')
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/bootstrap-select/css/bootstrap-select.min.css') }}">
@endsection

@section('content')
    <div class="bg-body-light border-b">
        <div class="content py-1 text-center">
            <nav class="breadcrumb bg-body-light mb-1" style="font-size: 14px;">
                <a class="breadcrumb-item" href="{{ url('/dashboard') }}">
                    <i class="fa fa-dashboard"></i> Dashboard
                </a>
                <span class="breadcrumb-item active">Memo Dashboard</span>
            </nav>
        </div>
    </div>
    <div class="content">
        <div class="block">
            <div class="block-header block-header-default">
                <h3 class="block-title">Add Requisitions to Memo</h3>
            </div>
            <div class="block-content">
                <form id="memoForm" method="POST" action="{{ route('admin.memo.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row mb-3">
                        <div class="col-md-5">
                            <select class="form-control selectpicker" id="requisition_id" data-live-search="true">
                                <option value="">-- Select Requisition --</option>
                                @foreach ($requisitions as $req)
                                    <option value="{{ $req->id }}">{{ $req->requisitionsubject }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button id="addRequisitionBtn" type="button" class="btn btn-success">+ Add Requisition</button>
                        </div>
                        <div class="col-md-3 d-flex align-items-center gap-2">
                            <input type="text" id="memoby" name="memoby" value="{{ $initial }}"
                                class="form-control form-control-sm w-auto" readonly>
                            <label for="memodate" class="mb-0">Date:</label>
                            <input type="date" class="form-control form-control-sm w-auto" id="memodate" name="memodate"
                                value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">Submit</button>
                            <a class="btn btn-danger" href="{{ route('admin.memo.index') }}">Back</a>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <label for="memobody" class="form-label fw-bold">Memo Body</label>
                            <textarea name="memobody" id="memobody" class="form-control" rows="4" placeholder="Enter memo details here..."></textarea>
                        </div>
                    </div>


                    <div id="requisitionList"></div>

                </form>
            </div>
        </div>
    </div>
@endsection

@section('js_after')
    <script src="{{ asset('assets/js/plugins/bootstrap-select/js/bootstrap-select.min.js') }}"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        $(document).ready(function() {
            let addedRequisitions = [];

            // Add requisition
            $('#addRequisitionBtn').click(function() {
                let requisitionId = $('#requisition_id').val();
                let requisitionText = $('#requisition_id option:selected').text();

                if (!requisitionId) {
                    alert('Please select a requisition.');
                    return;
                }

                if (addedRequisitions.includes(requisitionId)) {
                    alert('This requisition is already added.');
                    return;
                }

                $.ajax({
                    url: `/get-requisition-details/${requisitionId}`,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (data.length === 0) {
                            alert('No details found for this requisition.');
                            return;
                        }

                        addedRequisitions.push(requisitionId);

                        let rows = '';
                        data.forEach((item, index) => {
                            rows += `
<tr>
    <td><input type="hidden" name="requisitions[${requisitionId}][${index}][id]" value="${item.id ?? ''}">${item.id ?? ''}</td>
    <td><input type="hidden" name="requisitions[${requisitionId}][${index}][categoryid]" value="${item.categoryid ?? ''}">${item.categoryid ?? ''}</td>
    <td><input type="hidden" name="requisitions[${requisitionId}][${index}][subcategoryid]" value="${item.subcategoryid ?? ''}">${item.subcategoryid ?? ''}</td>
    <td><input type="hidden" name="requisitions[${requisitionId}][${index}][requisitionby]" value="${item.requisitionby ?? ''}">${item.requisitionby ?? ''}</td>
    <td>
        <input type="hidden" name="requisitions[${requisitionId}][${index}][requisitiondate]" value="${item.requisitiondate ?? ''}">
        ${item.requisitiondate ? new Date(item.requisitiondate).toISOString().split('T')[0] : ''}
    </td>
    <td><input type="hidden" name="requisitions[${requisitionId}][${index}][divisionname]" value="${item.divisionname ?? ''}">${item.divisionname ?? ''}</td>
    <td><input type="hidden" name="requisitions[${requisitionId}][${index}][projectno]" value="${item.projectno ?? ''}">${item.projectno ?? ''}</td>
    <td><input type="hidden" name="requisitions[${requisitionId}][${index}][subcategoryname]" value="${item.subcategoryname ?? ''}">${item.subcategoryname ?? ''}</td>
    <td><input type="text" class="form-control form-control-sm" name="requisitions[${requisitionId}][${index}][techspecification]" value="${item.techspecification ?? ''}"style="background-color: #d4edda;"></td>
    <td><input type="number" step="0.01" class="form-control form-control-sm quantity-field" name="requisitions[${requisitionId}][${index}][quantity]" value="${item.quantity ?? ''}"readonly></td>
    <td><input type="number" step="0.01" class="form-control form-control-sm rate-field" name="requisitions[${requisitionId}][${index}][rate]" value="${item.rate ?? ''}" style="background-color: #d4edda;"></td>
    <td><input type="number" step="0.01" class="form-control form-control-sm price-field" name="requisitions[${requisitionId}][${index}][price]" value="${item.price ?? ''}" readonly></td>
</tr>
`;
                        });

                        let requisitionBlock = `
<div class="requisition-block border rounded p-2 mb-3" data-reqid="${requisitionId}">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="mb-0">Requisition: ${requisitionText}</h5>
        <button type="button" class="btn btn-danger btn-sm remove-requisition">Remove</button>
    </div>
    <table class="table table-sm table-bordered">
        <thead>
            <tr>
                <th>ReqID</th>
                <th>CatID</th>               
                <th>SubID</th>
                <th>By</th>
                <th>Date</th>
                <th>Division</th>
                <th>Project</th>
                <th>Sub Category</th>
                <th>Technical Specification</th>
                <th>Quantity</th>
                <th>Rate</th>
                <th>Price</th>
            </tr>
        </thead>
        <tbody>
            ${rows}
        </tbody>
    </table>
</div>
`;

                        $('#requisitionList').append(requisitionBlock);
                    },
                    error: function() {
                        alert('Error fetching requisition details.');
                    }
                });
            });

            // Remove requisition
            $(document).on('click', '.remove-requisition', function() {
                let reqBlock = $(this).closest('.requisition-block');
                let reqId = reqBlock.data('reqid');

                reqBlock.remove();
                addedRequisitions = addedRequisitions.filter(id => id != reqId);
            });

            // Automatically update price when rate or quantity changes
            $(document).on('input', '.rate-field, .quantity-field', function() {
                let row = $(this).closest('tr');
                let rate = parseFloat(row.find('.rate-field').val()) || 0;
                let quantity = parseFloat(row.find('.quantity-field').val()) || 0;
                let price = rate * quantity;

                row.find('.price-field').val(price.toFixed(2));
            });
        });
    </script>

    <script>
        jQuery.fn.scrollLock = jQuery.fn.scrollLock || function() {
            return this;
        };
    </script>
@endsection

{{-- @extends('layouts.backend-master')
@section('title', 'SDEMS Memo Create')

@section('css_before')
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/bootstrap-select/css/bootstrap-select.min.css') }}">
@endsection

@section('content')
    <div class="content">
        <div class="block">
            <div class="block-header block-header-default">
                <h3 class="block-title">Add Requisitions to Memo</h3>
            </div>
            <div class="block-content">
                <form id="memoForm" method="POST" action="{{ route('admin.memo.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <select class="form-control selectpicker" id="requisition_id" data-live-search="true">
                                <option value="">-- Select Requisition --</option>
                                @foreach ($requisitions as $req)
                                    <option value="{{ $req->id }}">{{ $req->requisitionsubject }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button id="addRequisitionBtn" type="button" class="btn btn-success">+ Add Requisition</button>
                        </div>

                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">Submit</button>
                            <a class="btn btn-danger" href="{{ route('admin.memo.index') }}">Back</a>
                        </div>
                    </div>

                    <div id="requisitionList"></div>

                </form>
            </div>
        </div>
    </div>
@endsection

@section('js_after')
    <script src="{{ asset('assets/js/plugins/bootstrap-select/js/bootstrap-select.min.js') }}"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        $(document).ready(function() {
            let addedRequisitions = [];

            $('#addRequisitionBtn').click(function() {
                let requisitionId = $('#requisition_id').val();
                let requisitionText = $('#requisition_id option:selected').text();

                if (!requisitionId) {
                    alert('Please select a requisition.');
                    return;
                }

                if (addedRequisitions.includes(requisitionId)) {
                    alert('This requisition is already added.');
                    return;
                }

                $.ajax({
                    url: `/get-requisition-details/${requisitionId}`,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (data.length === 0) {
                            alert('No details found for this requisition.');
                            return;
                        }

                        addedRequisitions.push(requisitionId);

                        let rows = '';
                        data.forEach((item, index) => {
                            rows += `
                        <tr>
                            <td><input type="hidden" name="requisitions[${requisitionId}][${index}][requisitionby]" value="${item.requisitionby ?? ''}">${item.requisitionby ?? ''}</td>
                            <td>
                                <input type="hidden" name="requisitions[${requisitionId}][${index}][requisitiondate]" value="${item.requisitiondate ?? ''}">
                                ${item.requisitiondate ? new Date(item.requisitiondate).toISOString().split('T')[0] : ''}
                            </td>
                            <td><input type="hidden" name="requisitions[${requisitionId}][${index}][divisionname]" value="${item.divisionname ?? ''}">${item.divisionname ?? ''}</td>
                            <td><input type="hidden" name="requisitions[${requisitionId}][${index}][projectno]" value="${item.projectno ?? ''}">${item.projectno ?? ''}</td>
                            <td><input type="hidden" name="requisitions[${requisitionId}][${index}][categoryid]" value="${item.categoryid ?? ''}">${item.categoryid ?? ''}</td>
                            <td><input type="hidden" name="requisitions[${requisitionId}][${index}][subcategoryid]" value="${item.subcategoryid ?? ''}">${item.subcategoryid ?? ''}</td>
                            <td><input type="hidden" name="requisitions[${requisitionId}][${index}][subcategoryid]" value="${item.subcategoryname ?? ''}">${item.subcategoryname ?? ''}</td>
                            <td><input type="text" class="form-control form-control-sm" name="requisitions[${requisitionId}][${index}][techspecification]" value="${item.techspecification ?? ''}"></td>
                            <td>${item.quantity ?? ''}</td>
                            <td><input type="number" step="0.01" class="form-control form-control-sm" name="requisitions[${requisitionId}][${index}][rate]" value="${item.rate ?? ''}"></td>
                            <td><input type="number" step="0.01" class="form-control form-control-sm" name="requisitions[${requisitionId}][${index}][price]" value="${item.price ?? ''}"></td>
                        </tr>
                    `;
                        });

                        let requisitionBlock = `
                    <div class="requisition-block border rounded p-2 mb-3" data-reqid="${requisitionId}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Requisition: ${requisitionText}</h5>
                            <button type="button" class="btn btn-danger btn-sm remove-requisition">Remove</button>
                        </div>
                        <table class="table table-sm table-bordered">
                            <thead>
                                <tr>
                                    <th>By</th>
                                    <th>Date</th>
                                    <th>Division</th>
                                    <th>Project</th>
                                    <th>Category ID</th>
                                    <th>Sub Category</th>
                                    <th>subCategory</th>
                                    <th>Tech Specification</th>
                                    <th>Quantity</th>
                                    <th>Rate</th>
                                    <th>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rows}
                            </tbody>
                        </table>
                    </div>
                `;

                        $('#requisitionList').append(requisitionBlock);
                    },
                    error: function() {
                        alert('Error fetching requisition details.');
                    }
                });
            });


            $(document).on('click', '.remove-requisition', function() {
                let reqBlock = $(this).closest('.requisition-block');
                let reqId = reqBlock.data('reqid');

                reqBlock.remove();
                addedRequisitions = addedRequisitions.filter(id => id != reqId);
            });
        });
    </script>

    <script>
        jQuery.fn.scrollLock = jQuery.fn.scrollLock || function() {
            return this;
        };
    </script>
    <script>
        $(document).on('input', '.rate-field, .quantity-field', function() {
            let row = $(this).closest('tr');
            let rate = parseFloat(row.find('.rate-field').val()) || 0;
            let quantity = parseFloat(row.find('.quantity-field').val()) || 0;
            let price = rate * quantity;

            row.find('.price-field').val(price.toFixed(2));
        });
    </script>
@endsection --}}

{{-- @extends('layouts.backend-master')
@section('title', 'SDEMS Equipment Transfer Create')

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
                <span class="breadcrumb-item active">Memo Dashboard</span>
            </nav>
        </div>
    </div>

    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="block modify_section">
                    <form action="{{ route('admin.memo.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="block-header block-header-default">
                            <h2 class="block-title">Memo Creation</h2>
                            <div class="block-options">
                                <a class="btn btn-danger" href="{{ route('admin.memo.index') }}">Back</a>
                                <button type="submit" class="btn btn-success">Submit</button>
                            </div>
                        </div>

                        <div class="block-content">
                            <div class="row modify_section">
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Memo Date <span
                                                        style="color: red">*</span></label>
                                                <input type="text" class="form-control" id="memodate" name="memodate"
                                                    value="{{ date('Y-m-d') }}" required>
                                            </div>
                                        </div>
                                        <div class="col-md-10">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Upload memo </label>
                                                <input type="file" name="pdffile[]" id="pdffile"
                                                    class="form-control-file" accept="application/pdf" multiple>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Body of Memo <span
                                                        style="color: red">*</span></label>
                                                <textarea class="form-control" id="reqpurpose" name="reqpurpose" rows="3" required>{{ old('reqpurpose') }}</textarea>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <div class="row modify_section">
                                <div class="col-md-12 d-flex justify-content-between align-items-center">
                                    <h5>Items List</h5>
                                    <button id="addRow" type="button" class="btn btn-sm btn-success">Add New +</button>
                                </div>

                                <div class="col-md-12">
                                    <table id="MemTable" class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Category <span style="color: red">*</span></th>
                                                <th>Sub Category <span style="color: red">*</span></th>
                                                <th>Technical Specification <span style="color: red">*</span></th>
                                                <th>Division<span style="color: red">*</span></th>
                                                <th>Project <span style="color: red">*</span></th>
                                                <th>Initial</span></th>
                                                <th>Unit Price(Approx.) <span style="color: red">*</span></th>
                                                <th>Quantity <span style="color: red">*</span></th>
                                                <th>Price (With VAT & IT) <span style="color: red">*</span></th>
                                                <th class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="Metable"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js_after')
    <script src="{{ asset('assets/js/plugins/bootstrap-select/js/bootstrap-select.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap-datepicker/js/bootstrap-datepicker.js') }}"></script>
    <script>
        $('#memodate').datepicker({
            format: 'yyyy-mm-dd',
            autoclose: true,
            orientation: "bottom left"
        });

        function getDistrictListByDivCode(rowId) {
            let division_code = $('#divisionid' + rowId).val();
            console.log(division_code);
            $.ajax({
                type: "GET",
                url: "/bd-district-list",
                data: {
                    division_code
                },
                dataType: "json",
                success: function(response) {
                    $('#projectno' + rowId).empty().append('<option value="">Select One</option>');
                    $.each(response, function(key, value) {
                        console.log(key, value);
                        $('#projectno' + rowId).append(
                            `<option value="${value}">${value}-${key}</option>`);
                    });
                }
            });
        }

        function getEquipmentbyCategory(rowId) {
            let categoryId = $('#categoryid' + rowId).val();
            $.ajax({
                type: "GET",
                url: "/get-equipments-by-subcategory",
                data: {
                    categoryId
                },
                dataType: "json",
                success: function(response) {
                    $('#subcategoryid' + rowId).empty().append('<option value="">Select One</option>');
                    $.each(response, function(key, value) {
                        $('#subcategoryid' + rowId).append(`<option value="${key}">${value}</option>`);
                    });
                }
            });
        }

        let count_row = parseInt(findTableMaxRowId('#Metable'));
        const tableMem = $('#MemTable').children('tbody');
        $('#addRow').click(function() {
            count_row++;
            tableMem.append(`
            <tr data-rowid="${count_row}">
                <td>
                    <select class="form-control" id="categoryid${count_row}" name="categoryid[]" onchange="getEquipmentbyCategory(${count_row})" required>
                        <option value="">Select One</option>
                        @foreach ($category as $item)
                            <option value="{{ $item->id }}">{{ $item->categoryname }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control" id="subcategoryid${count_row}" name="subcategoryid[]" required>
                        <option value="">Select One</option>
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control" name="techspecification[]" placeholder="Enter techspecification" required>
                </td>
                <td>
                    <select class="form-control" id="divisionid${count_row}" name="divisionid[]" onchange="getDistrictListByDivCode(${count_row})" required>
                        <option value="">Select One</option>
                         @foreach ($divisions as $item)
                         <option value="{{ $item->divisionid }}">{{ $item->divisionname }}</option>
                         @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control" id="projectno${count_row}" name="projectno[]" required>
                    <option value="">Select One</option>
                    </select>
                </td>
                <td>
                    <select class="form-control" id="empinitial${count_row}" name="empinitial[]"  required>
                        <option value="">Select One</option>
                        @foreach ($initial as $item)
                            <option value="{{ $item->employeeinitial }}">{{ $item->employeeinitial }}</option>
                        @endforeach
                    </select>
                </td>
                <td><input type="number" class="form-control rate-input" name="rate[]" value="1" min="0" required></td>
                <td><input type="number" class="form-control quantity-input" name="quantity[]" value="1" min="0" required></td>
                <td><input type="number" class="form-control price-input" name="price[]" value="1" readonly></td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btnDeleteMem"><i class="fa fa-times"></i></button>
                </td>
            </tr>
        `);

            let $newRow = tableMem.find(`tr[data-rowid="${count_row}"]`);

            $newRow.find('.rate-input, .quantity-input').on('input', function() {
                let rate = parseFloat($newRow.find('.rate-input').val()) || 0;
                let quantity = parseFloat($newRow.find('.quantity-input').val()) || 0;
                let price = rate * quantity;
                $newRow.find('.price-input').val(price.toFixed(2));
            });

            $newRow.find('.rate-input').trigger('input');
        });

        $("#MemTable").on('click', '.btnDeleteMem', function() {
            $(this).closest('tr').remove();
        });

        function findTableMaxRowId(table_id) {
            let rows = $(table_id + " tr");
            if (rows.length > 0) {
                return rows.last().data("rowid") || 0;
            }
            return 0;
        }
    </script>
@endsection
 --}}
