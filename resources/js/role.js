$(document).ready(function () {
    (function () {
        const $form = $("#roleForm");
        const $modal = $("#roleModal");
        const $viewModal = $("#viewRoleModal");
        const $saveBtn = $("#saveRoleBtn");
        const $selectAll = $("#selectAllPermissions");
        const $groupToggles = $(".group-permission-toggle");
        const $permissionCheckboxes = $(".permission-checkbox");
        const $count = $("#selectedPermissionsCount");
        const $rolesTable = $("#rolesTable");

        let isEdit = false;

        const table = $rolesTable.DataTable({
            processing: true,
            serverSide: true,

            ajax: {
                url: $rolesTable.data("url"),
                type: "GET",
            },

            columns: [
                {
                    data: "DT_RowIndex",
                    name: "DT_RowIndex",
                    orderable: false,
                    searchable: false,
                },
                {
                    data: "name",
                    name: "name",
                },
                {
                    data: "guard_name",
                    name: "guard_name",
                },
                {
                    data: "permissions_count",
                    name: "permissions_count",
                    orderable: false,
                    searchable: false,
                },
                {
                    data: "created_at",
                    name: "created_at",
                    orderable: true,
                    searchable: false,
                },
                {
                    data: "action",
                    name: "action",
                    orderable: false,
                    searchable: false,
                },
            ],
        });

        function syncSelectionStates() {
            const total = $permissionCheckboxes.length;
            const checked = $permissionCheckboxes.filter(":checked").length;

            $count.text(
                checked +
                    " " +
                    (checked === 1 ? "permission" : "permissions") +
                    " selected",
            );

            $selectAll
                .prop("checked", total > 0 && checked === total)
                .prop("indeterminate", checked > 0 && checked < total);

            $groupToggles.each(function () {
                const group = $(this).data("group");
                const $groupBoxes = $permissionCheckboxes.filter(function () {
                    return $(this).data("group") === group;
                });
                const groupChecked = $groupBoxes.filter(":checked").length;

                $(this)
                    .prop(
                        "checked",
                        $groupBoxes.length > 0 &&
                            groupChecked === $groupBoxes.length,
                    )
                    .prop(
                        "indeterminate",
                        groupChecked > 0 &&
                            groupChecked < $groupBoxes.length,
                    );
            });
        }

        function clearValidationErrors() {
            $form.find(".error-text").text("");
        }

        function closeRoleModal() {
            $modal.addClass("hidden").removeClass("flex");
            clearValidationErrors();
        }

        function closeViewRoleModal() {
            $viewModal.addClass("hidden").removeClass("flex");
        }

        function resetRoleForm() {
            $form[0].reset();
            $permissionCheckboxes.prop("checked", false);
            clearValidationErrors();
            $form.attr("action", $form.data("add-url"));
            $("#roleModalTitle").text("Add New Role");
            $saveBtn.prop("disabled", false).text("Add Role");
            isEdit = false;
            syncSelectionStates();
        }

        $selectAll.on("change", function () {
            $permissionCheckboxes.prop("checked", $(this).prop("checked"));
            syncSelectionStates();
        });

        $groupToggles.on("change", function () {
            const group = $(this).data("group");
            const isChecked = $(this).prop("checked");

            $permissionCheckboxes
                .filter(function () {
                    return $(this).data("group") === group;
                })
                .prop("checked", isChecked);

            syncSelectionStates();
        });

        $permissionCheckboxes.on("change", syncSelectionStates);

        $("#clearAllPermissions").on("click", function () {
            $permissionCheckboxes.prop("checked", false);
            syncSelectionStates();
        });

        $("#openRoleModal").on("click", function () {
            resetRoleForm();
            $modal.removeClass("hidden").addClass("flex");
        });

        $("#closeRoleModal, #cancelRoleModal").on("click", closeRoleModal);
        $("#closeViewRoleModal, #cancelViewRoleModal").on(
            "click",
            closeViewRoleModal,
        );

        $modal.add($viewModal).on("click", function (e) {
            if (e.target === this) {
                $(this).addClass("hidden").removeClass("flex");
            }
        });

        $(document).on("keydown", function (e) {
            if (e.key === "Escape") {
                closeRoleModal();
                closeViewRoleModal();
            }
        });

        $form.on("submit", function (e) {
            e.preventDefault();

            if ($saveBtn.prop("disabled")) {
                return;
            }

            clearValidationErrors();

            const url = $form.attr("action");
            isEdit = url !== $form.data("add-url");

            $saveBtn
                .prop("disabled", true)
                .text(isEdit ? "Updating..." : "Saving...");

            $.ajax({
                url: url,
                type: isEdit ? "PUT" : "POST",
                data: $form.serialize(),
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr(
                        "content",
                    ),
                },

                success: function (response) {
                    closeRoleModal();
                    resetRoleForm();
                    notyf.success(response.message);
                    table.ajax.reload(null, false);
                },

                error: function (xhr) {
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        const errors = xhr.responseJSON.errors;

                        Object.keys(errors).forEach(function (field) {
                            const selector = field.startsWith("permissions")
                                ? ".permissions_error"
                                : "." + field + "_error";

                            $(selector).text(errors[field][0]);
                            notyf.error(errors[field][0]);
                        });
                    } else {
                        notyf.error(
                            xhr.responseJSON?.message ||
                                "Something went wrong. Please try again.",
                        );
                    }
                },

                complete: function () {
                    $saveBtn
                        .prop("disabled", false)
                        .text(isEdit ? "Update Role" : "Add Role");
                },
            });
        });

        $(document).on("click", ".edit-role", function () {
            const $button = $(this);

            $.ajax({
                type: "GET",
                url: $button.data("edit-url"),
                headers: { Accept: "application/json" },

                success: function (response) {
                    resetRoleForm();
                    $("#role_name").val(response.name);

                    $permissionCheckboxes.each(function () {
                        $(this).prop(
                            "checked",
                            response.permissions.includes($(this).val()),
                        );
                    });

                    $form.attr("action", $button.data("update-url"));
                    $("#roleModalTitle").text("Update Role");
                    $saveBtn.text("Update Role");
                    isEdit = true;
                    syncSelectionStates();

                    $modal.removeClass("hidden").addClass("flex");
                },

                error: function (xhr) {
                    notyf.error(
                        xhr.responseJSON?.message ||
                            "Unable to fetch role details!",
                    );
                },
            });
        });

        $(document).on("click", ".view-role", function () {
            $.ajax({
                type: "GET",
                url: $(this).data("view-url"),
                headers: { Accept: "application/json" },

                success: function (response) {
                    $("#viewRoleName").text(response.name);
                    $("#viewRoleGuard").text(response.guard_name);
                    $("#viewRoleCreated").text(response.created_at || "-");
                    $("#viewRoleUpdated").text(response.updated_at || "-");

                    const $badges = $("#viewRolePermissions").empty();

                    if (response.permissions.length === 0) {
                        $badges.append(
                            $("<span>")
                                .addClass("text-sm text-gray-500")
                                .text("No permissions assigned."),
                        );
                    } else {
                        response.permissions.forEach(function (permission) {
                            $badges.append(
                                $("<span>")
                                    .addClass(
                                        "rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700",
                                    )
                                    .text(permission),
                            );
                        });
                    }

                    $viewModal.removeClass("hidden").addClass("flex");
                },

                error: function (xhr) {
                    notyf.error(
                        xhr.responseJSON?.message ||
                            "Unable to fetch role details!",
                    );
                },
            });
        });

        $(document).on("click", ".delete-role", function () {
            const url = $(this).data("delete-url");

            Swal.fire({
                title: "Are you sure?",
                text: "You won't be able to recover this role!",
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
                    url: url,
                    type: "DELETE",
                    headers: {
                        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr(
                            "content",
                        ),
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
                            text:
                                xhr.responseJSON?.message ||
                                "Something went wrong. Please try again.",
                            icon: "error",
                        });
                    },
                });
            });
        });

        syncSelectionStates();
    })();
});
