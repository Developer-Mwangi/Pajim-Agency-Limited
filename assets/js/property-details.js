
document.addEventListener('DOMContentLoaded', function () {

    const mainImage = document.getElementById('propertyMainImage');

    const thumbnails = document.querySelectorAll('.property-thumbnail');

    if (!mainImage || thumbnails.length === 0) {
        return;
    }

    thumbnails.forEach(function (thumbnail) {

        thumbnail.addEventListener('click', function () {

            const imagePath = this.dataset.image;

            if (!imagePath) {
                return;
            }

            mainImage.src = imagePath;

            thumbnails.forEach(function (item) {
                item.classList.remove('active');
            });

            this.classList.add('active');

        });

    });

});
