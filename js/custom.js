// Confirmation avant une action sensible : <form data-confirm="Question ?">
document.addEventListener('submit', function (e) {
    var q = e.target.getAttribute('data-confirm');
    if (q && !window.confirm(q)) {
        e.preventDefault();
    }
});

// Les deux saisies du nouveau mot de passe doivent être identiques
document.addEventListener('input', function (e) {
    if (e.target.id !== 'new_pswd' && e.target.id !== 'new_pswd2') {
        return;
    }
    var a = document.getElementById('new_pswd');
    var b = document.getElementById('new_pswd2');
    b.setCustomValidity(a.value === b.value ? '' : 'Les deux mots de passe sont différents.');
});
