
document.addEventListener('DOMContentLoaded', function () {

    // Confirmation avant suppression
    const deleteForms = document.querySelectorAll(
        'form[action*="supprimer"]'
    );

    deleteForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const confirmation = confirm(
                'Voulez-vous vraiment supprimer cet élément ?'
            );

            if (!confirmation) {
                event.preventDefault();
            }

        });

    });

    console.log("Module 7 AgriTwin chargé avec succès.");

});
