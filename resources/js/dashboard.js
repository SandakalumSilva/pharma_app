window.toggleSidebar = function (open) {
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("sidebarOverlay");

    if (sidebar) {
        sidebar.classList.toggle("-translate-x-full", !open);
        sidebar.classList.toggle("translate-x-0", open);
    }

    if (overlay) {
        overlay.classList.toggle("hidden", !open);
    }
};

window.setActive = function (element) {
    document
        .querySelectorAll(".nav-link")
        .forEach((link) => link.classList.remove("bg-blue-600", "text-white", "font-semibold"));

    element.classList.add("bg-blue-600", "text-white", "font-semibold");
};

document.addEventListener("DOMContentLoaded", function () {
    const button = document.getElementById("profileDropdownBtn");
    const dropdown = document.getElementById("profileDropdown");

    if (!button || !dropdown) {
        return;
    }

    button.addEventListener("click", function (event) {
        event.stopPropagation();
        dropdown.classList.toggle("hidden");
    });

    document.addEventListener("click", function (event) {
        if (!dropdown.contains(event.target) && !button.contains(event.target)) {
            dropdown.classList.add("hidden");
        }
    });
});
