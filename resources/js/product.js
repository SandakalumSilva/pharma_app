$(document).ready(function () {
    const $form = $("#productForm");
    const $modal = $("#productModal");
    const $viewModal = $("#productViewModal");
    const $saveBtn = $("#saveProductBtn");
    const $table = $("#productsTable");
    const $skuHint = $("#productSkuHint");

    const activeCategories = $modal.data("categories") || [];
    const activeUnits = $modal.data("units") || [];

    const table = $table.DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: $table.data("url"),
            type: "GET",
        },
        order: [[13, "desc"]],
        columnDefs: [{ targets: "_all", className: "whitespace-nowrap" }],
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "name", name: "name" },
            { data: "generic_name", name: "generic_name", orderable: false, searchable: true },
            { data: "brand_name", name: "brand_name" },
            { data: "sku", name: "sku" },
            { data: "barcode", name: "barcode", searchable: true },
            { data: "category", name: "category", orderable: false, searchable: true },
            { data: "unit", name: "unit", orderable: false, searchable: true },
            { data: "prescription_required", name: "prescription_required", orderable: false, searchable: false },
            { data: "reorder_level", name: "reorder_level" },
            { data: "is_active", name: "is_active", orderable: false, searchable: false },
            { data: "created_at", name: "created_at", searchable: false },
            { data: "action", name: "action", orderable: false, searchable: false },
            { data: "id", name: "id", visible: false, searchable: false },
        ],
    });

    function populateDropdowns() {
        const $category = $("#product_category_id");
        const $unit = $("#product_unit_id");
        const selectedCategory = $category.val();
        const selectedUnit = $unit.val();

        $category.find("option:not(:first)").remove();
        activeCategories.forEach(function (category) {
            $category.append(
                $("<option>").val(category.id).text(category.name)
            );
        });
        $category.val(selectedCategory);

        $unit.find("option:not(:first)").remove();
        activeUnits.forEach(function (unit) {
            const label = unit.short_name ? unit.name + " (" + unit.short_name + ")" : unit.name;
            $unit.append($("<option>").val(unit.id).text(label));
        });
        $unit.val(selectedUnit);
    }

    function clearErrors() {
        $form.find(".error-text").text("");
    }

    function setCreateMode() {
        $form[0].reset();
        clearErrors();
        populateDropdowns();
        $form.attr("action", $form.data("add-url"));
        $("#productFormMethod").val("POST");
        $("#product_reorder_level").val("0");
        $("#product_prescription_required").prop("checked", false);
        $("#product_is_active").prop("checked", true);
        $("#generateProductSkuBtn").prop("disabled", false);
        $skuHint.text("Leave blank to auto-generate a unique SKU (PRD-000001).").removeClass("text-blue-600");
        $("#productModalTitle").text("Add New Product");
        $("#productModalSubtitle").text("Enter the product master information below.");
        $saveBtn.prop("disabled", false).text("Save Product");
    }

    function closeModal() {
        $modal.addClass("hidden").removeClass("flex");
        setCreateMode();
    }

    function openCreateModal() {
        setCreateMode();
        $modal.removeClass("hidden").addClass("flex");
    }

    function openViewModal() {
        $viewModal.removeClass("hidden").addClass("flex");
    }

    function closeViewModal() {
        $viewModal.addClass("hidden").removeClass("flex");
    }

    populateDropdowns();

    $("#openProductModal").on("click", openCreateModal);
    $("#closeProductModal, #cancelProductModal").on("click", closeModal);
    $("#closeProductViewModal, #closeProductViewBtn").on("click", closeViewModal);

    $modal.on("click", function (e) {
        if (e.target === this) {
            closeModal();
        }
    });

    $viewModal.on("click", function (e) {
        if (e.target === this) {
            closeViewModal();
        }
    });

    $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
            if (!$modal.hasClass("hidden")) {
                closeModal();
            }
            if (!$viewModal.hasClass("hidden")) {
                closeViewModal();
            }
        }
    });

    $("#generateProductSkuBtn").on("click", function () {
        $("#product_sku").val("");
        $skuHint
            .text("A unique SKU will be generated automatically when you save.")
            .addClass("text-blue-600");
    });

    $form.on("submit", function (e) {
        e.preventDefault();

        if ($saveBtn.prop("disabled")) {
            return;
        }

        clearErrors();

        const isEdit = $("#productFormMethod").val() === "PUT";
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
                $saveBtn.prop("disabled", false).text(isEdit ? "Update Product" : "Save Product");
            },
        });
    });

    function badge(text, activeClass, inactiveClass, isActive) {
        return (
            '<span class="inline-block rounded-full px-3 py-1 text-xs font-semibold ' +
            (isActive ? activeClass : inactiveClass) +
            '">' +
            text +
            "</span>"
        );
    }

    $(document).on("click", ".view-product", function () {
        const id = $(this).data("id");

        $.ajax({
            url: "/products/" + id,
            type: "GET",
            headers: { Accept: "application/json" },
            success: function (response) {
                $("#view_product_name").text(response.name || "-");
                $("#view_product_generic_name").text(response.generic_name || "-");
                $("#view_product_brand_name").text(response.brand_name || "-");
                $("#view_product_category").text(response.category || "-");

                const unit = response.unit
                    ? response.unit + (response.unit_short_name ? " (" + response.unit_short_name + ")" : "")
                    : "-";
                $("#view_product_unit").text(unit);
                $("#view_product_sku").text(response.sku || "-");
                $("#view_product_barcode").text(response.barcode || "-");
                $("#view_product_barcode_svg").html(
                    response.barcode_svg ||
                        '<span class="text-sm text-gray-400">Barcode unavailable</span>'
                );
                $("#view_product_reorder_level").text(response.reorder_level || "0.000");
                $("#view_product_prescription").html(
                    badge(
                        response.prescription_required ? "Required" : "Not Required",
                        "bg-amber-100 text-amber-700",
                        "bg-gray-100 text-gray-600",
                        Boolean(response.prescription_required)
                    )
                );
                $("#view_product_status").html(
                    badge(
                        response.is_active ? "Active" : "Inactive",
                        "bg-green-100 text-green-700",
                        "bg-red-100 text-red-700",
                        Boolean(response.is_active)
                    )
                );
                $("#view_product_created_at").text(response.created_at || "-");
                $("#view_product_updated_at").text(response.updated_at || "-");

                openViewModal();
            },
            error: function (xhr) {
                Swal.fire("Error", xhr.responseJSON?.message || "Unable to fetch product details.", "error");
            },
        });
    });

    $(document).on("click", ".edit-product", function () {
        const id = $(this).data("id");

        $.ajax({
            url: "/products/" + id + "/edit",
            type: "GET",
            headers: { Accept: "application/json" },
            success: function (response) {
                setCreateMode();
                populateDropdowns();
                $("#productModalTitle").text("Update Product");
                $("#productModalSubtitle").text("Update the product master information below.");
                $("#product_category_id").val(response.category_id == null ? "" : String(response.category_id));
                $("#product_unit_id").val(response.unit_id == null ? "" : String(response.unit_id));
                $("#product_name").val(response.name);
                $("#product_generic_name").val(response.generic_name || "");
                $("#product_brand_name").val(response.brand_name || "");
                $("#product_sku").val(response.sku);
                $("#product_reorder_level").val(response.reorder_level);
                $("#product_prescription_required").prop("checked", Boolean(response.prescription_required));
                $("#product_is_active").prop("checked", Boolean(response.is_active));
                $("#generateProductSkuBtn").prop("disabled", true);
                $skuHint.text("Existing SKUs are preserved when updating a product.").addClass("text-blue-600");
                $("#productFormMethod").val("PUT");
                $form.attr("action", "/products/" + id);
                $saveBtn.text("Update Product");
                $modal.removeClass("hidden").addClass("flex");
            },
            error: function (xhr) {
                Swal.fire("Error", xhr.responseJSON?.message || "Unable to fetch product details.", "error");
            },
        });
    });

    $(document).on("click", ".delete-product", function () {
        const productId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this product!",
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
                url: "/products/" + productId,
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
