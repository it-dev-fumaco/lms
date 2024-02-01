@extends('layout', [
'namePage' => 'Products',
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

    .max-width-500px{
        max-width: 500px;
    }

    .select2-container {
      width: 100%;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 15px !important;
        margin-top: 0 !important;
    }
    .min-width-50 {
        min-width: 50%;
    }

    .switch {
        position: relative;
        display: inline-block;
        width: 30px;
        height: 16px;
    }

    .switch input { 
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        -webkit-transition: .4s;
        transition: .4s;
    }

    .slider:before {
        position: absolute;
        content: "";
        height: 10px;
        width: 10px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        -webkit-transition: .4s;
        transition: .4s;
    }

    input:checked + .slider {
        background-color: #2196F3;
    }

    input:focus + .slider {
        box-shadow: 0 0 1px #2196F3;
    }

    input:checked + .slider:before {
        -webkit-transform: translateX(16px);
        -ms-transform: translateX(16px);
        transform: translateX(16px);
    }

    /* Rounded sliders */
    .slider.round {
        border-radius: 34px;
    }

    .slider.round:before {
        border-radius: 50%;
    }
</style>
@endsection

@section('page-header')
<div class="content-header pb-2">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3>Products</h3>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="/">Home</a></li>
                    <li class="breadcrumb-item active">Products</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection

@section('content')
<section class="content">
    <div class="container-fluid p-0">
        <div class="card p-2 card-outline card-success">
            <div class="card-body pt-1 pb-2 pl-2 pr-2">
                <div class="row mb-2">
                    <div class="col-4">
                        <div class="row">
                            <div class="col-8">
                                <input type="text" class="form-control" name="search" placeholder="Search Item SKU / Description">
                            </div>
                            <div class="col-4">
                                <button class="btn btn-primary search-item"><i class="fa fa-search"></i>&nbsp;Search</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-3 offset-5 d-flex justify-content-end align-items-center">
                        <button class="btn btn-info" data-toggle="modal" data-target="#sync-modal"><i class="fas fa-sync"></i> Sync Inventory</button>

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
                                        <small><b>Note: </b> Product stock qty will be synced with ERP actual qty in warehouse assigned per item.</small>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                        <button type="button" class="btn btn-primary sync-items">Sync <i class="fa fa-sync fa-spin loading-icon d-none"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row" id="items-list">
                    <div class="text-center container">
                        <div class="spinner-border" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                </div>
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

        const load = (page = 1) => {
            const search = $('input[name="search"]').val()

            $.ajax({
                type: 'get',
                url: `/items/list`,
                data: { page, search },
                success: (response) => {
                    $('#items-list').html(response)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", "An error occured. Please try again", "fa fa-info")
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
                    showNotification("danger", "An error occured. Please try again", "fa fa-info")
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

        $(document).on('click', '.add-barcode-row', function (e){
            e.preventDefault();
            add_store_row()
        })

        $(document).on('click', '.remove-row', function (e){
            e.preventDefault();
            $(this).closest('.row').remove();
        })

        $(document).on('submit', '.sku-form', function (e){
            e.preventDefault();
            const form = $(this)
            const page = $('#current-page').val()

            form.find('.fa-save').addClass('d-none')
            form.find('.spinner-border').removeClass('d-none')
            form.find('.save-barcode-btn').attr('disabled', true)

            $.ajax({
                type: 'post',
                url: form.attr('action'),
                data: form.serialize(),
                success: (response) => {
                    showNotification("success", 'Item SKU has been updated!', "fa fa-info")
                    $('.modal').modal('hide')
                    load(page)
                },
                error: (error, xhr, e) => {
                    form.find('.fa-save').removeClass('d-none')
                    form.find('.spinner-border').addClass('d-none')
                    form.find('.save-barcode-btn').attr('disabled', false)
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        })

        $(document).on('click', '.sync-items', function (e){
            e.preventDefault();

            $('.loading-icon').removeClass('d-none')

            const sku = $(this).data('sku') !== undefined ? $(this).data('sku') : '';
            const page = $('#current-page').val();

            $.ajax({
                type: 'get',
                url: '/items/sync',
                data: { sku },
                success: (response) => {
                    if(response.success){
                        showNotification("success", response.message, "fa fa-info")
                        $('.loading-icon').addClass('d-none')
                        $('.modal').modal('hide')
                        load(page)
                    }else{
                        showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                    }
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        })

        $(document).on('click', '.search-item', function (e){
            e.preventDefault()
            load()
        })

        $(document).on('click', '#tbl-pagination a', function(e){
            e.preventDefault();
            const page = $(this).attr('href').split('page=')[1];
            load(page);
        });

        $(document).on('change', 'input[name="allow_sync"]', function (e){
            const checkbox = $(this)
            const item_code = checkbox.val()
            const sync = checkbox.prop('checked') == true ? 1 : 0
            const _token = "{{ csrf_token() }}"

            if(checkbox.data('disabled')){
                checkbox.prop('checked', sync ? false : true)
                showNotification("danger", 'No Assigned ERP Item Code. Please assign an Item Code to allow inventory syncing', "fa fa-info")

                return false
            }

            $.ajax({
                type: 'post',
                url: '/items/allow_sync',
                data: { item_code, sync, _token },
                success: (response) => {
                    showNotification("success", response.message, "fa fa-info")
                },
                error: (error, xhr, e) => {
                    checkbox.prop('checked', sync ? false : true)
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        })
    })
</script>
@endsection