$(document).ready(function () {
    const $form = $("#categoryForm");
    const $modal = $("#categoryModal");
    const $saveBtn = $("#saveCategoryBtn");
    const $table = $("#categoriesTable");

    const table = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: $table.data("url"),
            type: "GET",
        },
        order: [[6, "desc"]],
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "name", name: "name" },
            { data: "description", name: "description", orderable: false, searchable: true },
            { data: "is_active", name: "is_active", orderable: false, searchable: false },
            { data: "created_at", name: "created_at", searchable: false },
            { data: "action", name: "action", orderable: false, searchable: false },
            { data: "id", name: "id", visible: false, searchable: false },
        ],
    });

    function clearErrors() {
        $form.find(".error-text").text("");
    }

    function setCreateMode() {
        $form[0].reset();
        clearErrors();
        $form.attr("action", $form.data("add-url"));
        $("#categoryFormMethod").val("POST");
        $("#category_is_active").prop("checked", true);
        $("#categoryModalTitle").text("Add New Category");
        $("#categoryModalSubtitle").text("Enter the category information below.");
        $saveBtn.prop("disabled", false).text("Save Category");
    }

    function closeModal() {
        $modal.addClass("hidden").removeClass("flex");
        setCreateMode();
    }

    function openCreateModal() {
        setCreateMode();
        $modal.removeClass("hidden").addClass("flex");
    }

    $("#openCategoryModal").on("click", openCreateModal);
    $("#closeCategoryModal, #cancelCategoryModal").on("click", closeModal);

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

        const isEdit = $("#categoryFormMethod").val() === "PUT";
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
                $saveBtn.prop("disabled", false).text(isEdit ? "Update Category" : "Save Category");
            },
        });
    });

    $(document).on("click", ".edit-category", function () {
        const id = $(this).data("id");

        $.ajax({
            url: "/categories/" + id + "/edit",
            type: "GET",
            headers: { Accept: "application/json" },
            success: function (response) {
                setCreateMode();
                $("#categoryModalTitle").text("Update Category");
                $("#categoryModalSubtitle").text("Update the category information below.");
                $("#category_name").val(response.name);
                $("#category_description").val(response.description || "");
                $("#category_is_active").prop("checked", Boolean(response.is_active));
                $("#categoryFormMethod").val("PUT");
                $form.attr("action", "/categories/" + id);
                $saveBtn.text("Update Category");
                $modal.removeClass("hidden").addClass("flex");
            },
            error: function (xhr) {
                Swal.fire("Error", xhr.responseJSON?.message || "Unable to fetch category details.", "error");
            },
        });
    });

    $(document).on("click", ".delete-category", function () {
        const categoryId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this category!",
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
                url: "/categories/" + categoryId,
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
