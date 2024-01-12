@extends('layout', [
'namePage' => 'Items List',
'activePage' => 'item_list',
'user' => isset($user) ? $user : null
])

@section('style')
<style nonce="{{ csp_nonce() }}">
    .margin-top--45px {
        margin-top: -45px;
    }

    .letter-spacing-1px {
        letter-spacing: 1px;
    }

    .custom-badge-success {
        background-color: #D1EEC4 !important;
        border: 1px solid #58C266 !important;
        color: #58C266 !important;
    }
</style>
@endsection

@section('page-header')
<div class="content-header pb-2">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3>Items List</h3>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="/">Home</a></li>
                    <li class="breadcrumb-item active"><a href="/">Items List</a></li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection

@section('content')
<section class="content">
    <div class="container-fluid">
        <div class="card card-outline card-success">
            <div class="card-body">
                <div class="row mb-2">
                    <div class="col-3 offset-6 d-flex justify-content-end align-items-center">
                        <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#sync-modal"><i class="fas fa-sync"></i> Sync Items</button>

                        <div class="modal fade" id="sync-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header bg-teal">
                                        <h5 class="modal-title" id="exampleModalLabel">Sync Items</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <h4>Sync Lazada Product Qty with ERP Stocks?</h4> <br>
                                        <small><b>Note: </b> Product Qty will be synced with Inventory Stocks in Warehouse B</small>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                        <button type="button" class="btn btn-primary sync-items">Sync <i class="fa fa-sync fa-spin loading-icon d-none"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-3 pl-0">
                        <select name="item[]" class="items-selection width-100" required></select>
                    </div>
                </div>
                <div class="row" id="items-list"></div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('script')
<script nonce="{{ csp_nonce() }}">
    $(document).ready(function (){
        const showNotification = (color, message, icon) => {
            $.notify({
                icon: icon,
                message: message
            },{
                type: color,
                timer: 500,
                z_index: 1060,
                placement: {
                    from: 'top',
                    align: 'center'
                }
            })
        }

        const load = () => {
            const q = $('.items-selection').val()
            $.ajax({
                type: 'get',
                url: `/items/list`,
                data: {q},
                success: (response) => {
                    $('#items-list').html(response)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        }

        const load_item = (item_code) => {
            $.ajax({
                type: 'get',
                url: `/items/${item_code}`,
                success: (response) => {
                    $('#item-' + item_code + '-modal').modal('show')
                    $('#' + item_code + '-container').html(response)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        }

        load()

        const add_store_row = () => {
            const row = '<div class="row p-0">' +
                '<div class="col-11">' +
                    '<input type="text" class="form-control mb-1" name="barcode[]" value="">' +
                '</div>' +
                '<div class="col-1 d-flex justify-content-center align-items-center">' +
                    '<i class="fa fa-remove text-danger remove-row"></i>' +
                '</div>' +
            '</div>';

			$('.barcode-input').append(row);
		}

        $(document).on('click', '.open-items-modal', function (e){
            e.preventDefault()
            const item_code = $(this).data('item-code');
            load_item(item_code)
        })

        $(document).on('click', '.add-barcode-row', function (e){
            e.preventDefault();
            add_store_row()
        })

        $(document).on('click', '.remove-row', function (e){
            e.preventDefault();
            $(this).closest('.row').remove();
        })

        $(document).on('change', '.items-selection', function (e) {
            e.preventDefault();
            load()
        })

        $(document).on('submit', '.sku-form', function (e){
            e.preventDefault();
            const form = $(this)

            $.ajax({
                type: 'post',
                url: form.attr('action'),
                data: form.serialize(),
                success: (response) => {
                    if(response.success){
                        showNotification("success", response.message, "fa fa-info")
                        $('.modal').modal('hide')
                        load()
                    }
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        })

        $(document).on('click', '.sync-items', function (e){
            e.preventDefault();

            $('.loading-icon').removeClass('d-none')

            $.ajax({
                type: 'get',
                url: '/items/sync',
                success: (response) => {
                    if(response.success){
                        showNotification("success", response.message, "fa fa-info")
                        $('.loading-icon').addClass('d-none')
                        $('.modal').modal('hide')
                        load()
                    }else{
                        showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                    }
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        })

        $('.items-selection').select2({
            allowClear: true,
            placeholder: 'Select an Item',
            dropdownCssClass: "font-responsive",
            ajax: {
                url: '/get_items',
                method: 'GET',
                dataType: 'json',
                data: (data) => {
                    return {
                        q: data.term // search term
                    };
                },
                processResults: (response) => {
                    return {
                        results: response.items
                    };
                },
                cache: true
            }
        });

    })
</script>
@endsection