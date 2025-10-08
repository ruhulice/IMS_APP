@extends('layouts.backend-master')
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
                <span class="breadcrumb-item active">CS Dashboard</span>
            </nav>
        </div>
    </div>

    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="block modify_section">
                    <form action="{{ route('admin.cs.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="block-header block-header-default">
                            <h2 class="block-title">CS Creation</h2>
                            <div class="block-options">
                                <a class="btn btn-danger" href="{{ route('admin.requisitions.index') }}">Back</a>
                                <button type="submit" class="btn btn-success">Submit</button>
                            </div>
                        </div>

                        <div class="block-content">
                            <div class="row modify_section">
                                <div class="col-md-12">
                                    <div class="row">
                                        {{-- <div class="col-md-4">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Category <span
                                                        style="color: red">*</span></label>
                                                <select class="form-control" id="categoryid" name="categoryid"
                                                    onchange="getEquipmentbyCategory()" required>
                                                    <option value="">Select One</option>
                                                    @foreach ($category as $item)
                                                        <option value="{{ $item->id }}">{{ $item->categoryname }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div> --}}

                                        {{-- <div class="col-md-4">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Subcategory <span
                                                        style="color: red">*</span></label>
                                                <select class="form-control" id="subcategoryid" name="subcategoryid"
                                                    required>
                                                    <option value="">Select One</option>
                                                </select>
                                            </div>
                                        </div> --}}


                                        {{-- <div class="col-md-4">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Division <span
                                                        style="color: red">*</span></label>
                                                <select class="form-control" id="divisionid" name="divisionid"
                                                    onchange="getDistrictListByDivCode()" required>
                                                    <option value="">Select One</option>
                                                    @foreach ($divisions as $item)
                                                        <option value="{{ $item->divisionid }}">{{ $item->divisionname }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div> --}}

                                        {{-- <div class="col-md-4">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Project <span
                                                        style="color: red">*</span></label>
                                                <select class="form-control" id="projectno" name="projectno" required>
                                                    <option value="">Select One</option>
                                                </select>
                                            </div>
                                        </div> --}}

                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label class="font-weight-bold">CS Date <span
                                                        style="color: red">*</span></label>
                                                <input type="date" class="form-control" id="csdate" name="csdate"
                                                    value="{{ date('Y-m-d') }}" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Body of CS <span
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
                                                <th>Vendor Name<span style="color: red">*</span></th>
                                                <th>Memo subject+ Details ID<span style="color: red">*</span></th>
                                                {{-- <th>Sub Category<span style="color: red">*</span></th> --}}
                                                <th>Technical Specification <span style="color: red">*</span></th>
                                                <th>Division<span style="color: red">*</span></th>
                                                <th>Project No<span style="color: red">*</span></th>
                                                <th>Unit Price(Approx.) <span style="color: red">*</span></th>
                                                <th>Quantity <span style="color: red">*</span></th>
                                                <th>Price (With VAT & IT) <span style="color: red">*</span></th>
                                                <th>Upload File <span style="color: red"></span></th>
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
        $(document).ready(function() {
            // Datepicker initialization
            $('#memodate').datepicker({
                format: 'yyyy-mm-dd',
                autoclose: true,
                orientation: "bottom left"
            });

            // 🔹 Load District list by Division Code
            function getDistrictListByDivCode(rowId) {
                let division_code = $('#divisionid' + rowId).val();
                $.ajax({
                    type: "GET",
                    url: "/bd-district-list",
                    data: {
                        division_code
                    },
                    dataType: "json",
                    success: function(response) {
                        $('#projectno' + rowId)
                            .empty()
                            .append('<option value="">Select One</option>');
                        $.each(response, function(projectTitle, projectno) {
                            $('#projectno' + rowId).append(
                                `<option value="${projectno}">${projectno} - ${projectTitle}</option>`
                            );
                        });
                    }
                });
            }

            // 🔹 Load Equipment List by Category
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
                        $('#subcategoryid' + rowId)
                            .empty()
                            .append('<option value="">Select One</option>');
                        $.each(response, function(key, value) {
                            $('#subcategoryid' + rowId).append(
                                `<option value="${key}">${value}</option>`
                            );
                        });
                    }
                });
            }

            // 🔹 Find last row id
            function findTableMaxRowId(table_id) {
                let rows = $(table_id + " tr");
                if (rows.length > 0) {
                    return rows.last().data("rowid") || 0;
                }
                return 0;
            }

            // 🔹 Add new row dynamically
            let count_row = parseInt(findTableMaxRowId('#MemTable'));
            const tableMem = $('#MemTable').children('tbody');

            $('#addRow').click(function() {
                count_row++;
                tableMem.append(`
            <tr data-rowid="${count_row}">
                <td>
                    <select class="form-control" id="vendorid${count_row}" name="vendorid[]" required>
                        <option value="">Select One</option>
                        @foreach ($vendor as $item)
                            <option value="{{ $item->id }}">{{ $item->vendorname }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control memoid-select" id="memoid${count_row}" name="memoid[]" required>
                        <option value="">Select One</option>
                        @foreach ($memos as $item)
                            <option 
                                value="{{ $item->id }}" 
                                data-techspecification="{{ $item->techspecification }}"
                                data-divisionid="{{ $item->divisionid }}"
                                data-projectno="{{ $item->projectno }}"
                                data-rate="{{ $item->rate }}"
                                data-quantity="{{ $item->quantity }}"
                                data-price="{{ $item->price }}">
                                {{ $item->subjectrequ }}-{{ $item->memodetaulsid }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td><input type="text" class="form-control techspecification-input" name="techspecification[]" readonly></td>
                <td><input type="text" class="form-control divisionid-input" name="divisionid[]" readonly></td>
                <td><input type="text" class="form-control projectno-input" name="projectno[]" readonly></td>
                <td><input type="number" class="form-control rate-input" name="rate[]" value="0" min="0" readonly></td>
                <td><input type="number" class="form-control quantity-input" name="quantity[]" value="0" min="0" readonly></td>
                <td><input type="number" class="form-control price-input" name="price[]" value="0" readonly></td>
                <td><input type="file" name="pdffile[]" class="form-control-file" accept="application/pdf"></td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btnDeleteMem"><i class="fa fa-times"></i></button>
                </td>
            </tr>
        `);
            });

            // 🔹 Auto-calculate price when rate or quantity changes
            $(document).on('input', '.rate-input, .quantity-input', function() {
                const row = $(this).closest('tr');
                const rate = parseFloat(row.find('.rate-input').val()) || 0;
                const qty = parseFloat(row.find('.quantity-input').val()) || 0;
                row.find('.price-input').val((rate * qty).toFixed(2));
            });

            // 🔹 When memo is selected, fill rate, quantity, and price automatically
            $(document).on('change', '.memoid-select', function() {
                const selected = $(this).find('option:selected');
                const row = $(this).closest('tr');
                const techspecification = selected.data('techspecification');
                const divisionid = selected.data('divisionid');
                const projectno = selected.data('projectno');
                const rate = selected.data('rate') || 0;
                const quantity = selected.data('quantity') || 0;
                const price = selected.data('price') || 0;

                row.find('.techspecification-input').val(techspecification);
                row.find('.divisionid-input').val(divisionid);
                row.find('.projectno-input').val(projectno);
                row.find('.rate-input').val(rate);
                row.find('.quantity-input').val(quantity);
                row.find('.price-input').val(price);
            });

            // 🔹 Delete row
            $(document).on('click', '.btnDeleteMem', function() {
                $(this).closest('tr').remove();
            });
        });
    </script>

@endsection
