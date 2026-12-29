$(document).ready(function () {
    const MAX_LOGO_SIZE = 2 * 1024 * 1024;
    const ALLOWED_TYPES = ["image/jpeg", "image/png", "image/webp"];

    const page = $("#settingsPage");
    const form = $("#settingForm");
    const modal = $("#settingModal");
    const submitBtn = $("#saveSettingBtn");
    const currencySelect = $("#setting_currency_code");
    const logoInput = $("#setting_logo");
    const logoPreview = $("#logoPreview");
    const removeLogo = $("#remove_logo");
    const removeLogoWrapper = $("#removeLogoWrapper");

    let submitting = false;

    const state = {
        pharmacyName: page.data("pharmacy-name") || "",
        currencyCode: page.data("currency-code") || "USD",
        currencySymbol: page.data("currency-symbol") || "$",
        currencyName: page.data("currency-name") || "US Dollar",
        logoUrl: page.data("logo-url") || "",
    };

    if ($.fn.select2) {
        currencySelect.select2({
            width: "100%",
            dropdownParent: modal,
        });
    }

    function clearErrors() {
        form.find(".error-text").text("");
    }

    function syncCurrencySymbol() {
        const selected = currencySelect.find("option:selected");
        const symbol = selected.data("symbol") || "";
        $("#setting_currency_symbol").val(symbol);
        $("#selectedCurrencySymbol").text(symbol);
    }

    function showCurrentLogo() {
        if (state.logoUrl) {
            $("#modalLogoImage").attr("src", state.logoUrl).removeClass("hidden");
            $("#modalLogoPlaceholder").addClass("hidden");
            removeLogoWrapper.removeClass("hidden").addClass("flex");
        } else {
            $("#modalLogoImage").attr("src", "").addClass("hidden");
            $("#modalLogoPlaceholder").removeClass("hidden");
            removeLogoWrapper.addClass("hidden").removeClass("flex");
        }
    }

    function populateModal() {
        clearErrors();
        form[0].reset();
        logoPreview.attr("src", "").addClass("hidden");
        removeLogo.prop("checked", false);
        $("#setting_name").val(state.pharmacyName);
        currencySelect.val(state.currencyCode).trigger("change");
        syncCurrencySymbol();
        showCurrentLogo();
    }

    function closeModal() {
        populateModal();
        submitBtn.prop("disabled", false).text("Save Settings");
        modal.addClass("hidden").removeClass("flex");
    }

    function openModal() {
        populateModal();
        modal.removeClass("hidden").addClass("flex");
    }

    function renderOverviewLogo() {
        const box = $("#overviewLogoBox");

        if (state.logoUrl) {
            box.find("#overviewLogoPlaceholder").remove();
            let image = box.find("#overviewLogoImage");
            if (!image.length) {
                image = $('<img id="overviewLogoImage" alt="Pharmacy Logo" class="h-full w-full object-contain p-2">');
                box.append(image);
            }
            image.attr("src", state.logoUrl);
        } else {
            box.find("#overviewLogoImage").remove();
            if (!box.find("#overviewLogoPlaceholder").length) {
                box.append(
                    '<div id="overviewLogoPlaceholder" class="flex h-full w-full flex-col items-center justify-center text-gray-400">' +
                        '<i class="fa-solid fa-image text-2xl"></i>' +
                        '<span class="mt-1 text-xs">No logo</span>' +
                    "</div>",
                );
            }
        }
    }

    function refreshOverview(data) {
        state.pharmacyName = data.pharmacy_name;
        state.currencyCode = data.currency_code;
        state.currencySymbol = data.currency_symbol;
        state.currencyName = data.currency_name;
        state.logoUrl = data.logo_url || "";

        $("#overviewPharmacyName").text(state.pharmacyName);
        $("#overviewCurrencyName").text(state.currencyName);
        $("#overviewCurrencyCode").text(state.currencyCode);
        $("#overviewCurrencySymbol").text(state.currencySymbol);
        renderOverviewLogo();

        $("#sidebarPharmacyName").text(state.pharmacyName);
        const sidebarLogo = $("#sidebarPharmacyLogo");
        if (sidebarLogo.length) {
            if (state.logoUrl) {
                sidebarLogo.attr("src", state.logoUrl).removeClass("hidden");
                $("#sidebarBrandIcon").addClass("hidden");
            } else {
                sidebarLogo.addClass("hidden").attr("src", "");
                $("#sidebarBrandIcon").removeClass("hidden");
            }
        }
    }

    $("#openSettingModal").on("click", openModal);
    $("#closeSettingModal, #cancelSettingModal").on("click", closeModal);

    modal.on("click", function (e) {
        if (e.target === this) {
            closeModal();
        }
    });

    $(document).on("keydown", function (e) {
        if (e.key === "Escape" && !modal.hasClass("hidden")) {
            closeModal();
        }
    });

    currencySelect.on("change", syncCurrencySymbol);

    logoInput.on("change", function () {
        clearErrors();
        logoPreview.attr("src", "").addClass("hidden");

        const file = this.files && this.files[0];
        if (!file) {
            return;
        }

        if (!ALLOWED_TYPES.includes(file.type)) {
            notyf.error("Only JPG, PNG and WebP images are allowed.");
            logoInput.val("");
            return;
        }

        if (file.size > MAX_LOGO_SIZE) {
            notyf.error("Logo must not exceed 2 MB.");
            logoInput.val("");
            return;
        }

        removeLogo.prop("checked", false);
        const reader = new FileReader();
        reader.onload = function (event) {
            logoPreview.attr("src", event.target.result).removeClass("hidden");
        };
        reader.readAsDataURL(file);
    });

    removeLogo.on("change", function () {
        if (this.checked) {
            logoInput.val("");
            logoPreview.attr("src", "").addClass("hidden");
        }
    });

    form.on("submit", function (e) {
        e.preventDefault();

        if (submitting) {
            return;
        }

        clearErrors();
        submitting = true;
        submitBtn.prop("disabled", true).text("Saving...");

        $.ajax({
            url: form.attr("action"),
            type: "POST",
            data: new FormData(this),
            processData: false,
            contentType: false,
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },

            success: function (response) {
                refreshOverview(response.data);
                notyf.success(response.message);
                closeModal();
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
                        }, index * 500);
                    });
                } else {
                    notyf.error(
                        xhr.responseJSON?.message ||
                            "Something went wrong. Please try again.",
                    );
                }
            },

            complete: function () {
                submitting = false;
                submitBtn.prop("disabled", false).text("Save Settings");
            },
        });
    });
});
