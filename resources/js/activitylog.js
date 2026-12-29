$(document).ready(function () {
    const branchFilter = $("#activityBranchFilter");

    const activityLogTable = $("#activityLogTable").DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: $("#activityLogTable").data("url"),
            type: "GET",
            data: function (d) {
                if (branchFilter.length) {
                    d.branch_id = branchFilter.val();
                }
            },
        },
        columns: [
            {
                data: "DT_RowIndex",
                name: "DT_RowIndex",
                orderable: false,
                searchable: false,
            },
            {
                data: "created_at",
                name: "created_at",
            },
            {
                data: "causer",
                name: "causer",
                orderable: false,
                searchable: false,
            },
            {
                data: "branch",
                name: "branch",
                orderable: false,
                searchable: false,
            },
            {
                data: "description",
                name: "description",
            },
            {
                data: "properties",
                name: "properties",
                orderable: false,
                searchable: false,
            },
        ],
    });

    branchFilter.on("change", function () {
        activityLogTable.ajax.reload(null, false);
    });
});
