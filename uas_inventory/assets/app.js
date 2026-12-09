// Lihat/sembunyikan password: tombol dengan data-toggle-pw="<id input>".
document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById(btn.dataset.togglePw);
        var tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        btn.textContent = tampil ? 'Sembunyikan' : 'Lihat';
        btn.setAttribute('aria-pressed', tampil);
    });
});

// Konfirmasi hapus: <form data-confirm="Hapus ...?">. Batal = form tidak terkirim.
document.addEventListener('submit', function (e) {
    var pesan = e.target.dataset && e.target.dataset.confirm;
    if (pesan && !confirm(pesan)) e.preventDefault();
});

// Validasi Bootstrap: <form class="needs-validation" novalidate>. Hanya bantuan UX; server tetap yang menentukan.
// Pesan di bawah field berbahasa Indonesia (bukan bahasa browser); pattern memakai atribut title.
function pesan(el) {
    var v = el.validity;
    if (v.valueMissing) return el.tagName === 'SELECT' ? 'Pilih salah satu.' : 'Wajib diisi.';
    if (v.patternMismatch) return el.title || 'Format tidak sesuai.';
    if (v.typeMismatch) return 'Format tidak valid.';
    if (v.rangeUnderflow) return 'Nilai minimal ' + el.min + '.';
    if (v.badInput || v.stepMismatch) return 'Masukkan bilangan bulat.';
    return el.validationMessage;
}
function tampilkanPesan(form) {
    form.querySelectorAll('input, select, textarea').forEach(function (el) {
        var host = el.closest('.input-group') || el;
        var fb = host.nextElementSibling;
        if (!fb || !fb.classList.contains('invalid-feedback')) {
            fb = document.createElement('div');
            fb.className = 'invalid-feedback';
            host.after(fb);
        }
        fb.textContent = pesan(el);
        fb.style.display = el.validity.valid ? 'none' : 'block'; // input-group: bukan saudara langsung, jadi tampilkan manual
    });
}
document.querySelectorAll('form.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            form.classList.add('was-validated');
            tampilkanPesan(form);
            var pertama = form.querySelector(':invalid');
            if (pertama) pertama.focus();
        }
    });
    ['input', 'change'].forEach(function (ev) {
        form.addEventListener(ev, function () {
            if (form.classList.contains('was-validated')) tampilkanPesan(form);
        });
    });
});
