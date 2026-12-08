
document.addEventListener('DOMContentLoaded', function () {

    const menuToggle = document.getElementById('mobileMenuToggle');
    const navigation = document.getElementById('mainNavigation');

    if (!menuToggle || !navigation) {
        return;
    }

    function closeMenu() {
        navigation.classList.remove('show');

        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Open navigation menu');

        menuToggle.innerHTML =
            '<i class="fa-solid fa-bars"></i>';
    }

    function openMenu() {
        navigation.classList.add('show');

        menuToggle.setAttribute('aria-expanded', 'true');
        menuToggle.setAttribute('aria-label', 'Close navigation menu');

        menuToggle.innerHTML =
            '<i class="fa-solid fa-xmark"></i>';
    }

    menuToggle.addEventListener('click', function () {

        const isOpen =
            navigation.classList.contains('show');

        if (isOpen) {
            closeMenu();
        } else {
            openMenu();
        }

    });

    navigation.querySelectorAll('a').forEach(function (link) {

        link.addEventListener('click', closeMenu);

    });

    document.addEventListener('click', function (event) {

        if (
            !navigation.contains(event.target) &&
            !menuToggle.contains(event.target)
        ) {
            closeMenu();
        }

    });

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeMenu();
            menuToggle.focus();
        }

    });

});
