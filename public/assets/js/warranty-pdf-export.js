(function (window, $) {
    'use strict';

    var fields = [
        ['First Name', 'first_name'], ['Last Name', 'last_name'],
        ['Contact No', 'contact_no'], ['Product', 'product'],
        ['Product Name', 'product_name'], ['Serial No', 'serial_no'],
        ['Purchase Date', 'purchase_date'], ['Receipt No', 'receipt_no'],
        ['Store Name', 'store_name'], ['Status', 'status']
    ];

    window.exportWarrantyPdf = function (event, table, node, config) {
        var button = $(node);
        if (button.prop('disabled')) return;
        button.prop('disabled', true);

        // Request all rows only when the user explicitly exports. Paging and search
        // stay on the server during ordinary browsing.
        var params = $.extend(true, {}, table.ajax.params());
        params.export = 1;
        params.start = 0;
        params.from_date = $('#fromDate').val();
        params.to_date = $('#toDate').val();

        $.ajax({ url: table.ajax.url(), data: params, dataType: 'json' })
            .done(function (result) {
                var rows = (result.data || []).map(function (row) {
                    return fields.map(function (field) {
                        return String(row[field[1]] || '');
                    });
                });
                if (!rows.length) {
                    swal('No records to export', '', 'info');
                    return;
                }

                var document = {
                    content: [
                        { text: window.document.title || 'Warranty Registrations' },
                        { table: { headerRows: 1, body: [fields.map(function (field) { return field[0]; })].concat(rows) } }
                    ],
                    styles: { tableHeader: { bold: true } },
                    defaultStyle: {}
                };
                // Keep each brand's existing PDF logo, layout and styling.
                config.customize(document, config, table);
                window.pdfMake.createPdf(document).download('warranty-records.pdf');
            })
            .fail(function () {
                swal('Export failed', 'Unable to load the filtered records. Please try again.', 'error');
            })
            .always(function () { button.prop('disabled', false); });
    };
})(window, jQuery);
