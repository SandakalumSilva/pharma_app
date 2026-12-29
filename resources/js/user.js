$(document).ready(function () {
    const globalBranchRoles = ['Super Admin', 'Admin'];

    const allUserTable = $("#userTable").DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: $("#userTable").data("url"),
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
                data: "branches",
                name: "branches",
                orderable: false,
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

    function isGlobalRole(roleName) {
        return globalBranchRoles.includes(roleName);
    }

    function syncBranchField() {
        const selectedRole = $("#user_role").val() || '';
        const globalRole = isGlobalRole(selectedRole);
        const branchSelect = $("#user_branch_id");

        if (globalRole) {
            branchSelect.prop("disabled", true).val("");
            $("#branchRequiredMark").addClass("hidden");
            $("#branchAccessHint").text("Super Admin and Admin can access all branches. No branch assignment is required.");
        } else {
            branchSelect.prop("disabled", false);
            $("#branchRequiredMark").removeClass("hidden");
            $("#branchAccessHint").text("This role can access only the assigned branch.");
        }
    }

    function resetUserForm() {
        const form = $("#userForm");

        form[0].reset();
        form.attr("action", form.data("add-url"));
        $("#saveUserBtn").text("Save User").prop("disabled", false);
        $("#userModal h2").text("Add New User");
        $("#userModal p").first().text("Enter the user information below.");
        $(".name_error, .email_error, .phone_error, .role_error, .branch_id_error").text("");
        syncBranchField();
    }

    $("#openUserModal").on("click", function () {
        resetUserForm();
        $("#userModal").removeClass("hidden").addClass("flex");
    });

    $("#closeUserModal, #cancelUserModal").on("click", function () {
        $("#userModal").addClass("hidden").removeClass("flex");
        resetUserForm();
    });

    $("#user_role").on("change", function () {
        syncBranchField();
    });

    $("#userForm").on("submit", function (e) {
        e.preventDefault();

        $(".name_error, .email_error, .phone_error, .role_error, .branch_id_error").text("");

        let form = $(this);
        let url = form.attr("action");
        let isEdit = url.includes("/user/update/");
        let button = $("#saveUserBtn");

        button.prop("disabled", true).text(isEdit ? "Updating..." : "Saving...");

        $.ajax({
            url: url,
            type: isEdit ? "PUT" : "POST",
            data: form.serialize(),
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            success: function (response) {
                $("#userModal").addClass("hidden").removeClass("flex");
                resetUserForm();
                notyf.success(response.message);
                allUserTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    let errorMessages = [];

                    $.each(errors, function (key, value) {
                        $("." + key + "_error").text(value[0]);
                        errorMessages.push(value[0]);
                    });

                    errorMessages.forEach(function (message, index) {
                        setTimeout(function () {
                            notyf.error(message);
                        }, index * 1500);
                    });
                } else {
                    notyf.error(xhr.responseJSON?.message || "Something went wrong. Please try again.");
                }
            },
            complete: function () {
                button.prop("disabled", false).text(isEdit ? "Update User" : "Save User");
            },
        });
    });

    $(document).on("click", ".edit-user", function (e) {
        e.preventDefault();

        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: "/user/edit/" + id,
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            success: function (response) {
                resetUserForm();

                $("#user_name").val(response.name);
                $("#user_email").val(response.email);
                $("#user_role").val(response.role || '');
                syncBranchField();

                if (!response.has_global_branch_access && response.branch_id) {
                    $("#user_branch_id").val(String(response.branch_id));
                }

                $("#userForm").attr("action", "/user/update/" + response.id);
                $("#userModal h2").text("Update User");
                $("#userModal p").first().text("Update the user information below.");
                $("#saveUserBtn").text("Update User");
                $("#userModal").removeClass("hidden").addClass("flex");
            },
            error: function (xhr) {
                notyf.error(xhr.responseJSON?.message || "Unable to fetch user details.");
            },
        });
    });

    $(document).on("click", ".delete-user", function () {
        let userId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this user!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6b7280",
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/user/delete/" + userId,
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

                        allUserTable.ajax.reload(null, false);
                    },
                    error: function (xhr) {
                        Swal.fire({
                            title: "Error!",
                            text: xhr.responseJSON?.message || "Something went wrong. Please try again.",
                            icon: "error",
                        });
                    },
                });
            }
        });
    });

    syncBranchField();
});
