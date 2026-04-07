<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Generation - DHT Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .header-section { border-bottom: 2px solid #ccc; padding-bottom: 10px; margin-bottom: 20px; }
        .company-title { font-weight: bold; font-size: 1.5rem; color: #0d6efd; }
        .table th { background-color: #f8f9fa; }
    </style>
</head>
<body class="bg-light">

<div class="container my-5 bg-white p-4 shadow rounded">
    <div id="message_alert" class="alert d-none" role="alert"></div>
    <form id="invoice_form">
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label>Invoice Number</label>
                <input type="text" name="invoice_number" id="invoice_number" class="form-control" required placeholder="e.g. INV-1001">
            </div>
            <div class="col-md-6">
                <label>Customer Mobile Number <small class="text-primary">(Type '7023188822' for demo)</small></label>
                <input type="text" name="customer_mobile" id="customer_mobile" class="form-control" required placeholder="Enter Mobile Number">
            </div>
            
            <div class="col-md-4">
                <label>Name</label>
                <input type="text" name="customer_name" id="customer_name" class="form-control bg-light" readonly>
            </div>
            <div class="col-md-4">
                <label>GST Number</label>
                <input type="text" name="gst_number" id="gst_number" class="form-control bg-light" readonly>
            </div>
            <div class="col-md-4">
                <label>Address</label>
                <input type="text" name="customer_address" id="customer_address" class="form-control bg-light" readonly>
            </div>
        </div>
        <div class="table-responsive mb-3">
            <table class="table table-bordered align-middle" id="invoice_table">
                <thead>
                    <tr>
                        <th width="25%">Product</th>
                        <th width="15%">Rate</th>
                        <th width="10%">Quantity</th>
                        <th width="15%">Total</th>
                        <th width="10%">GST Slab</th>
                        <th width="15%">Total Price</th>
                        <th width="10%">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><input type="text" name="product[]" class="form-control product" required></td>
                        <td><input type="number" step="0.01" name="rate[]" class="form-control rate text-end" required></td>
                        <td><input type="number" name="quantity[]" class="form-control qty text-end" required></td>
                        <td><input type="number" step="0.01" name="total[]" class="form-control total text-end bg-light" readonly tabindex="-1"></td>
                        <td>
                            <select name="gst_slab[]" class="form-select gst">
                                <option value="5">5%</option>
                                <option value="12">12%</option>
                                <option value="18" selected>18%</option>
                                <option value="28">28%</option>
                            </select>
                        </td>
                        <td><input type="number" step="0.01" name="total_price[]" class="form-control total-price text-end bg-light" readonly tabindex="-1"></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-success add-row">+</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="p-3 bg-light border rounded">
                    <strong>Amount in words: </strong> 
                    <span id="amount_in_words" class="text-primary fst-italic">Zero Only</span>
                </div>
            </div>
            <div class="col-md-4 text-end">
                <h4 class="mb-3">Grand Total: <span id="grand_total_display">0.00</span></h4>
                <button type="submit" class="btn btn-primary btn-lg w-100" id="save_btn">SAVE INVOICE</button>
            </div>
        </div>
    </form>
</div>

<script>
$(document).ready(function() {
    $('#customer_mobile').on('blur', function() {
        let mobile = $(this).val();
        if(mobile.length >= 10) {
            $.ajax({
                url: 'process.php',
                type: 'GET',
                data: { action: 'fetch_customer', mobile: mobile },
                dataType: 'json',
                success: function(response) {
                    if(response.success) {
                        $('#customer_name').val(response.data.customer_name);
                        $('#customer_address').val(response.data.customer_address);
                        $('#gst_number').val(response.data.gst_number);
                        $('#message_alert').addClass('d-none');
                    } else {
                        // Clear fields if not found
                        $('#customer_name, #customer_address, #gst_number').val('');
                        showAlert('Customer not found in database.', 'warning');
                    }
                }
            });
        }
    });
    $(document).on('click', '.add-row', function() {
        let row = `
            <tr>
                <td><input type="text" name="product[]" class="form-control product" required></td>
                <td><input type="number" step="0.01" name="rate[]" class="form-control rate text-end" required></td>
                <td><input type="number" name="quantity[]" class="form-control qty text-end" required></td>
                <td><input type="number" step="0.01" name="total[]" class="form-control total text-end bg-light" readonly tabindex="-1"></td>
                <td>
                    <select name="gst_slab[]" class="form-select gst">
                        <option value="5">5%</option>
                        <option value="12">12%</option>
                        <option value="18" selected>18%</option>
                        <option value="28">28%</option>
                    </select>
                </td>
                <td><input type="number" step="0.01" name="total_price[]" class="form-control total-price text-end bg-light" readonly tabindex="-1"></td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger remove-row">X</button>
                </td>
            </tr>`;
        $('#invoice_table tbody').append(row);
    });

    $(document).on('click', '.remove-row', function() {
        if($('#invoice_table tbody tr').length > 1) {
            $(this).closest('tr').remove();
            calculateGrandTotal(); // Recalculate after removal
        }
    });

    $(document).on('input', '.rate, .qty', function() {
        let row = $(this).closest('tr');
        calculateRow(row);
    });

    $(document).on('change', '.gst', function() {
        let row = $(this).closest('tr');
        calculateRow(row);
    });

    function calculateRow(row) {
        let rate = parseFloat(row.find('.rate').val()) || 0;
        let qty = parseFloat(row.find('.qty').val()) || 0;
        let gst = parseFloat(row.find('.gst').val()) || 0;

        let total = rate * qty;
        row.find('.total').val(total.toFixed(2)); // Multiply rate by quantity

        let totalPrice = total + (total * (gst / 100));
        row.find('.total-price').val(totalPrice.toFixed(2)); // Add GST to total

        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        let grandTotal = 0;
        $('.total-price').each(function() {
            grandTotal += parseFloat($(this).val()) || 0;
        });
        $('#grand_total_display').text(grandTotal.toFixed(2));
        
        // Auto-generate total in words
        $('#amount_in_words').text(numberToWords(Math.round(grandTotal)));
    }

    function numberToWords(num) {
        if (num === 0) return 'Zero Only';
        const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ', 'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ', 'Eighteen ', 'Nineteen '];
        const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        if ((num = num.toString()).length > 9) return 'Overflow';
        let n = ('000000000' + num).substr(-9).match(/^(\d{2})(\d{2})(\d{2})(\d{1})(\d{2})$/);
        if (!n) return '';
        let str = '';
        str += (n[1] != 0) ? (a[Number(n[1])] || b[n[1][0]] + ' ' + a[n[1][1]]) + 'Crore ' : '';
        str += (n[2] != 0) ? (a[Number(n[2])] || b[n[2][0]] + ' ' + a[n[2][1]]) + 'Lakh ' : '';
        str += (n[3] != 0) ? (a[Number(n[3])] || b[n[3][0]] + ' ' + a[n[3][1]]) + 'Thousand ' : '';
        str += (n[4] != 0) ? (a[Number(n[4])] || b[n[4][0]] + ' ' + a[n[4][1]]) + 'Hundred ' : '';
        str += (n[5] != 0) ? ((str != '') ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[n[5][1]]) + 'Only' : 'Only';
        return str;
    }

    $('#invoice_form').submit(function(e) {
        e.preventDefault();
        
        let formData = $(this).serialize();
        formData += '&action=save_invoice';

        $('#save_btn').prop('disabled', true).text('Saving...');

        $.ajax({
            url: 'process.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    showAlert(response.message, 'success');
                    $('#invoice_form')[0].reset();
                    $('#invoice_table tbody tr:not(:first)').remove(); // Remove extra rows
                    calculateGrandTotal(); // Reset totals
                } else {
                    showAlert(response.message, 'danger');
                }
            },
            error: function() {
                showAlert('An error occurred while saving. Check console.', 'danger');
            },
            complete: function() {
                $('#save_btn').prop('disabled', false).text('SAVE INVOICE');
            }
        });
    });

    function showAlert(msg, type) {
        let alertBox = $('#message_alert');
        alertBox.removeClass('d-none alert-success alert-danger alert-warning');
        alertBox.addClass('alert-' + type).text(msg);
        $('html, body').animate({ scrollTop: 0 }, 'fast');
    }
});
</script>
</body>
</html>