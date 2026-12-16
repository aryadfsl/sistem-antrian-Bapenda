document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
    if (window.bootstrap) {
        new window.bootstrap.Tooltip(element);
    }
});
