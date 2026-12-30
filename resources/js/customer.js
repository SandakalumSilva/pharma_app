$(document).ready(function () {
    const $form = $("#customerForm");
    const $modal = $("#customerModal");
    const $saveBtn = $("#saveCustomerBtn");
    const $table = $("#customersTable");
    const $branchFilter = $("#customerBranchFilter");
    const $statusFilter = $("#customerStatusFilter");

    const table = $table.DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: $table.data("url"),
            type: "GET",
            data: function (data) {
                data.branch_id = $branchFilter.length ? $branchFilter.val() : "";
                data.status = $statusFilter.length ? $statusFilter.val() : "all";
            },
        },
        order: [[9, "desc"]],
        columnDefs: [{ targets: "_all", className: "whitespace-nowrap" }],
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "name", name: "name" },
            { data: "phone", name: "phone", orderable: false, searchable: true },
            { data: "email", name: "email" },
            { data: "city", name: "city" },
            { data: "branch", name: "branch", orderable: false, searchable: true },
            { data: "is_active", name: "is_active", orderable: false, searchable: false },
            { data: "created_at", name: "created_at", searchable: false },
            { data: "action", name: "action", orderable: false, searchable: false },
            { data: "id", name: "id", visible: false, searchable: false },
        ],
    });

    $branchFilter.on("change", function () {
        table.ajax.reload(null, false);
    });

    $statusFilter.on("change", function () {
        table.ajax.reload(null, false);
    });

    function clearErrors() {
        $form.find(".error-text").text("");
    }

    function setWalkingCustomerMode(isWalking) {
        $("#customer_name, #customer_branch_id, #customer_is_active").prop("disabled", isWalking);
        $("#customerWalkingNotice").toggleClass("hidden", !isWalking);
    }

    function setCreateMode() {
        $form[0].reset();
        clearErrors();
        setWalkingCustomerMode(false);
        $form.attr("action", $form.data("add-url"));
        $("#customerFormMethod").val("POST");
        $("#customer_is_active").prop("checked", true);
        $("#customerModalTitle").text("Add New Customer");
        $("#customerModalSubtitle").text("Enter the customer information below.");
        $saveBtn.prop("disabled", false).text("Save Customer");
    }

    function closeModal() {
        $modal.addClass("hidden").removeClass("flex");
        setCreateMode();
    }

    function openCreateModal() {
        setCreateMode();
        $modal.removeClass("hidden").addClass("flex");
    }

    $("#openCustomerModal").on("click", openCreateModal);
    $("#closeCustomerModal, #cancelCustomerModal").on("click", closeModal);

    $modal.on("click", function (e) {
        if (e.target === this) {
            closeModal();
        }
    });

    $(document).on("keydown", function (e) {
        if (e.key === "Escape" && !$modal.hasClass("hidden")) {
            closeModal();
        }
    });

    $form.on("submit", function (e) {
        e.preventDefault();

        if ($saveBtn.prop("disabled")) {
            return;
        }

        clearErrors();

        const isEdit = $("#customerFormMethod").val() === "PUT";
        const url = $form.attr("action");

        $saveBtn.prop("disabled", true).text(isEdit ? "Updating..." : "Saving...");

        $.ajax({
            url: url,
            type: "POST",
            data: $form.serialize(),
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            success: function (response) {
                closeModal();
                notyf.success(response.message);
                table.ajax.reload(null, false);
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    const errors = xhr.responseJSON.errors;
                    const messages = [];

                    $.each(errors, function (key, value) {
                        $("." + key + "_error").text(value[0]);
                        messages.push(value[0]);
                    });

                    messages.forEach(function (message, index) {
                        setTimeout(function () {
                            notyf.error(message);
                        }, index * 300);
                    });
                } else {
                    notyf.error(xhr.responseJSON?.message || "Something went wrong. Please try again.");
                }
            },
            complete: function () {
                $saveBtn.prop("disabled", false).text(isEdit ? "Update Customer" : "Save Customer");
            },
        });
    });

    $(document).on("click", ".edit-customer", function () {
        const id = $(this).data("id");

        $.ajax({
            url: "/customers/" + id + "/edit",
            type: "GET",
            headers: { Accept: "application/json" },
            success: function (response) {
                setCreateMode();
                $("#customerModalTitle").text("Update Customer");
                $("#customerModalSubtitle").text("Update the customer information below.");
                $("#customer_branch_id").val(String(response.branch_id));
                $("#customer_name").val(response.name);
                $("#customer_phone").val(response.phone || "");
                $("#customer_email").val(response.email || "");
                $("#customer_date_of_birth").val(response.date_of_birth || "");
                $("#customer_address").val(response.address || "");
                $("#customer_city").val(response.city || "");
                $("#customer_notes").val(response.notes || "");
                $("#customer_is_active").prop("checked", Boolean(response.is_active));
                setWalkingCustomerMode(Boolean(response.is_walking_customer));
                $("#customerFormMethod").val("PUT");
                $form.attr("action", "/customers/" + id);
                $saveBtn.text("Update Customer");
                $modal.removeClass("hidden").addClass("flex");
            },
            error: function (xhr) {
                Swal.fire("Error", xhr.responseJSON?.message || "Unable to fetch customer details.", "error");
            },
        });
    });

    $(document).on("click", ".delete-customer", function () {
        const customerId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this customer!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6b7280",
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel",
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: "/customers/" + customerId,
                type: "DELETE",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
                },
                success: function (response) {
                    Swal.fire({
                        title: "Deleted!",
                        text: response.message,
                        icon: "success",
                        timer: 2000,
                        showConfirmButton: false,
                    });
                    table.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire({
                        title: "Error!",
                        text: xhr.responseJSON?.message || "Something went wrong. Please try again.",
                        icon: "error",
                    });
                },
            });
        });
    });
});
