$(document).ready(function () {
    const $form = $("#unitForm");
    const $modal = $("#unitModal");
    const $saveBtn = $("#saveUnitBtn");
    const $table = $("#unitsTable");

    const table = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: $table.data("url"),
            type: "GET",
        },
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "name", name: "name" },
            { data: "short_name", name: "short_name" },
            { data: "is_active", name: "is_active", orderable: false, searchable: false },
            { data: "created_at", name: "created_at", searchable: false },
            { data: "action", name: "action", orderable: false, searchable: false },
        ],
    });

    function clearErrors() {
        $form.find(".error-text").text("");
    }

    function setCreateMode() {
        $form[0].reset();
        clearErrors();
        $form.attr("action", $form.data("add-url"));
        $("#unitFormMethod").val("POST");
        $("#unit_is_active").prop("checked", true);
        $("#unitModalTitle").text("Add New Unit");
        $("#unitModalSubtitle").text("Enter the unit information below.");
        $saveBtn.prop("disabled", false).text("Save Unit");
    }

    function closeModal() {
        $modal.addClass("hidden").removeClass("flex");
        setCreateMode();
    }

    function openCreateModal() {
        setCreateMode();
        $modal.removeClass("hidden").addClass("flex");
    }

    $("#openUnitModal").on("click", openCreateModal);
    $("#closeUnitModal, #cancelUnitModal").on("click", closeModal);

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

        const isEdit = $("#unitFormMethod").val() === "PUT";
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
                $saveBtn.prop("disabled", false).text(isEdit ? "Update Unit" : "Save Unit");
            },
        });
    });

    $(document).on("click", ".edit-unit", function () {
        const id = $(this).data("id");

        $.ajax({
            url: "/units/" + id + "/edit",
            type: "GET",
            headers: { Accept: "application/json" },
            success: function (response) {
                setCreateMode();
                $("#unitModalTitle").text("Update Unit");
                $("#unitModalSubtitle").text("Update the unit information below.");
                $("#unit_name").val(response.name);
                $("#unit_short_name").val(response.short_name);
                $("#unit_is_active").prop("checked", Boolean(response.is_active));
                $("#unitFormMethod").val("PUT");
                $form.attr("action", "/units/" + id);
                $saveBtn.text("Update Unit");
                $modal.removeClass("hidden").addClass("flex");
            },
            error: function (xhr) {
                Swal.fire("Error", xhr.responseJSON?.message || "Unable to fetch unit details.", "error");
            },
        });
    });

    $(document).on("click", ".delete-unit", function () {
        const unitId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this unit!",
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
                url: "/units/" + unitId,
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
