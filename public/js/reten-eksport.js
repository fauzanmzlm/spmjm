(function () {
    function teks(sel) {
        return (sel.innerText || sel.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function barisJadual(jadual) {
        var pengepala = Array.prototype.map.call(jadual.querySelectorAll('thead th'), teks);
        var data = Array.prototype.map.call(jadual.querySelectorAll('tbody tr'), function (baris) {
            return Array.prototype.map.call(baris.querySelectorAll('td'), teks);
        }).filter(function (baris) {
            return baris.some(function (sel) { return sel !== ''; });
        });

        return { pengepala: pengepala, data: data };
    }

    function binaBuku(tajuk, tempoh, jadual) {
        var kandungan = barisJadual(jadual);
        var aoa = [
            ['Contoh mockup SPMJM. Bukan bacaan rasmi sistem.'],
            [tajuk],
            [tempoh],
            [],
            kandungan.pengepala,
        ].concat(kandungan.data);
        var buku = XLSX.utils.book_new();
        var helaian = XLSX.utils.aoa_to_sheet(aoa);
        helaian['!cols'] = kandungan.pengepala.map(function (tajukLajur, indeks) {
            var lebar = tajukLajur.length;
            kandungan.data.forEach(function (baris) {
                lebar = Math.max(lebar, (baris[indeks] || '').length);
            });
            return { wch: Math.min(48, Math.max(14, lebar + 2)) };
        });
        XLSX.utils.book_append_sheet(buku, helaian, 'Statistik');

        return buku;
    }

    function eksport(butang) {
        var jadual = document.getElementById(butang.getAttribute('data-jadual'));
        if (!jadual || typeof XLSX === 'undefined') {
            return;
        }

        var fail = butang.getAttribute('data-fail');
        var buku = binaBuku(
            butang.getAttribute('data-tajuk') || '',
            butang.getAttribute('data-tempoh') || '',
            jadual
        );
        XLSX.writeFile(buku, fail);
        butang.setAttribute('data-dieksport', '1');
    }

    document.addEventListener('click', function (acara) {
        var butang = acara.target.closest('.js-eksport-excel');
        if (!butang) {
            return;
        }
        acara.preventDefault();
        eksport(butang);
    });
}());
