/* Interaksi minimum: tab, penghitung fakta, pilih-semua per grup.
   Semua angka tetap dihitung di PHP; halaman dimuat ulang bila perlu. */
(() => {
  // ---------------------------------------------------------- tabs
  const tabs = [...document.querySelectorAll('.tab')];
  const panels = [...document.querySelectorAll('.panel')];

  const buka = (nama) => {
    tabs.forEach((t) => t.classList.toggle('active', t.dataset.tab === nama));
    panels.forEach((p) => p.classList.toggle('active', p.id === 'panel-' + nama));
    if (history.replaceState) history.replaceState(null, '', '#' + nama);
  };

  tabs.forEach((t) => t.addEventListener('click', () => buka(t.dataset.tab)));

  if (location.hash) {
    const awal = location.hash.slice(1);
    if (panels.some((p) => p.id === 'panel-' + awal)) buka(awal);
  }

  // ---------------------------------------------------------- penghitung fakta
  const total = document.getElementById('jumlahFakta');
  const semuaFakta = [...document.querySelectorAll('.fakta input[type=checkbox]')];

  const segarkan = () => {
    let n = 0;
    semuaFakta.forEach((c) => { if (c.checked) n++; });
    if (total) total.textContent = n;

    document.querySelectorAll('.grup').forEach((g) => {
      const kode = g.dataset.grup;
      const isi = [...g.querySelectorAll('.fakta input[type=checkbox]')];
      const aktif = isi.filter((c) => c.checked).length;
      const badge = document.querySelector('[data-count="' + kode + '"]');
      if (badge) badge.textContent = aktif + ' dari ' + isi.length;
    });
  };

  semuaFakta.forEach((c) => c.addEventListener('change', segarkan));

  // ---------------------------------------------------------- pilih semua / kosongkan
  document.querySelectorAll('[data-pilih]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const kode = btn.dataset.pilih;
      document
        .querySelectorAll('.fakta input[data-grup="' + kode + '"]')
        .forEach((c) => { c.checked = true; });
      segarkan();
    });
  });

  document.querySelectorAll('[data-kosong]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const kode = btn.dataset.kosong;
      document
        .querySelectorAll('.fakta input[data-grup="' + kode + '"]')
        .forEach((c) => { c.checked = false; });
      segarkan();
    });
  });

  segarkan();
})();