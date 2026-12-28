# Reka bentuk: Pendaftaran & APC, fasa 1 (APC dan RON)

Tarikh: 28 Disember 2026. Status: menunggu semakan anda.

Sumber: BRS SPMJM v.01 bahagian 3.2.2.3 (BF-JR-PA-NA dan BF-JR-PA-NR), drawio modul APC, serta borang dan senarai semak rasmi LJM (APC-003, BKJ-BOR-DAF/APC-02 dan APC-03 Pin 1/2023, garis panduan CPD 2021).

## Tujuan

Jururawat KKM memohon APC dan RON sendiri dalam SPMJM. Permohonan disahkan, dibayar dan diluluskan dalam talian, kemudian sijil APC atau surat RON digital terus masuk ke rekod jururawat. Kini majikan menghantar borang secara berkumpulan dan rekod lesen dimasukkan dengan tangan.

Fasa ini berjaya apabila:

- jururawat boleh pergi daripada permohonan ke sijil tanpa borang kertas;
- setiap pihak nampak permohonan yang menunggu tindakannya;
- status "Boleh amal" kekal betul sebelum, semasa dan selepas pembaharuan;
- VOR, VOT, LOGS dan sub modul seterusnya boleh ditambah tanpa menulis semula aliran yang sama.

## Skop

Termasuk: permohonan APC dan RON untuk jururawat dalam rekod SPMJM, semakan, bayaran simulasi, kelulusan, sijil dan surat PDF, halaman pengesahan awam untuk kod QR APC, notifikasi loceng dan data demo.

Tidak termasuk: jururawat swasta, bayaran sebenar melalui iGFMAS, tandatangan digital, sambungan myCPD sebenar, lapan sub modul lain, log masuk Google, permohonan berkumpulan oleh majikan dan peringatan musim pembaharuan.

## Pendekatan

| Pilihan | Kelebihan | Kekurangan |
|---|---|---|
| **A. Satu rangka permohonan dikongsi** (dipilih) | Sub modul berikutnya hanya tambah borang dan peraturan | Lebih kerja pada asas dalam fasa 1 |
| B. APC dan RON berasingan, seperti TPC | Mudah untuk dua sub modul | Kerja sama berulang bagi setiap sub modul |
| C. Aliran boleh diubah oleh admin | Paling fleksibel | Besar dan rumit, sedangkan aliran sudah tetap |

Anda memilih A. Rangka ini memegang status, sejarah, akses, bayaran dan kelulusan. Setiap jenis permohonan (NA untuk APC, NR untuk RON) memberikan borang, lampiran, syarat, yuran dan dokumennya sendiri. Bahagian TPC yang memang umum (kunci perubahan status, nombor berjalan, simpanan PDF, medan lampiran) dipindahkan ke tempat kongsi. Aliran TPC tidak berubah.

## Siapa boleh buat apa

"Pemohon" ialah mana-mana akaun yang dipautkan kepada rekod jururawat, bukan peranan Jururawat sahaja, sebab Matron juga perlu APC.

| Pengguna | APC | RON |
|---|---|---|
| Pemohon | Mohon dan lihat permohonan sendiri | Sama |
| Matron | Sahkan permohonan wadnya | Tidak nampak |
| HR | Sahkan permohonan dalam skop fasiliti, negeri atau negaranya | Tidak nampak |
| Unit APC (peranan baharu `unit_apc`) | Lihat sahaja | Semak |
| Pendaftar/Setiausaha | Lulus, pulangkan atau tolak | Sama |
| Admin dan juruaudit peringkat kebangsaan | Lihat ringkasan, tanpa lampiran | Lihat ringkasan, tanpa lampiran atau sebab RON |

- Tiada sesiapa boleh mengesahkan atau meluluskan permohonannya sendiri.
- Matron dan HR tidak nampak RON kerana sebabnya boleh mengandungi maklumat penyakit.
- Pendaftar dan Unit APC nampak maklumat dalam permohonan sahaja, bukan rekod penuh jururawat.
- Draf hanya dilihat oleh pemohon. Juruaudit nampak No. KP yang disembunyikan sebahagian.

## Aliran APC

| Langkah BRS | Apa yang berlaku | Status |
|---|---|---|
| 01 | Pemohon pilih tahun, isi borang dan hantar. Sistem semak tatatertib (02) dan CPD (03) | Draf → Menunggu semakan |
| 05 | Matron atau HR sahkan perkhidmatan, mata CPD dan dokumen, atau pulangkan dengan sebab | Menunggu semakan |
| 06 | Pemohon betulkan dan hantar semula | Perlu dibetulkan |
| 07, 08 | Sistem jana satu bil. Langkah ini dilangkau jika jumlahnya RM0 | Menunggu bayaran |
| 09 | Pendaftar lulus, pulangkan atau tolak dengan sebab | Menunggu kelulusan |
| 04, 10 | APC atau RON lama dibatalkan jika perlu, sijil APC dijana dan direkod | Selesai |

Pembatalan (langkah 04) sengaja dibuat selepas kelulusan, bukan sebelum pengesahan majikan seperti dalam rajah. Jika tidak, jururawat hilang status "Boleh amal" sementara menunggu.

## Aliran RON

| Langkah BRS | Apa yang berlaku | Status |
|---|---|---|
| 01 | Pemohon pilih sebab dan 1 hingga 3 tahun, lalu hantar. Sistem semak tatatertib (02) | Draf → Menunggu semakan |
| 03 | Unit APC semak dokumen atau pulangkan dengan sebab | Menunggu semakan |
| 04 | Pemohon betulkan dan hantar semula | Perlu dibetulkan |
| 05 | Pemohon bayar yuran mengikut kategori dan bilangan tahun | Menunggu bayaran |
| 06 | Pendaftar lulus, pulangkan atau tolak dengan sebab | Menunggu kelulusan |
| 07, 08 | APC yang masih sah dibatalkan, surat RON dijana dan direkod | Selesai |

Untuk kedua-dua aliran:

- Pemohon boleh padam draf, dan boleh tarik balik permohonan selagi belum membayar.
- Permohonan yang dipulangkan oleh Pendaftar melalui semakan semula tetapi tidak dibayar dua kali. Tahun, bilangan tahun dan kategori jururawat dikunci selepas bayaran.
- Bayaran tidak dikembalikan jika ditolak. Pemohon diberitahu tentang hal ini sebelum membayar.
- Seorang jururawat hanya boleh ada satu permohonan APC atau RON yang sedang berjalan.

## Peraturan

### Syarat umum

Permohonan disekat, dengan sebab yang jelas pada skrin, jika jururawat:

- mempunyai bendera tatatertib, atau berstatus Tatatertib, Digantung atau Disenarai Hitam;
- warga asing yang menggunakan TPC;
- belum ada No. Pendaftaran LJM dalam profil;
- mempunyai APC atau RON yang sedang digantung;
- masih ada permohonan lain yang sedang berjalan.

Syarat ini disemak semasa mula, hantar, pengesahan, bayaran dan sekali lagi semasa kelulusan, bersama semakan bahawa tahun yang dimohon belum tamat. Bayaran tidak dikembalikan, jadi bil yang tidak lagi boleh membawa kepada kelulusan tidak boleh dibayar. Permohonan yang sudah dibayar sentiasa diteruskan kepada Pendaftar, kerana hanya Pendaftar boleh menamatkannya.

Jika nama, No. KP atau No. Pendaftaran LJM dibetulkan selepas permohonan dihantar, permohonan perlu dipulangkan dan dikemas kini sebelum disahkan atau diluluskan.

### APC

- Pemohon mesti berstatus aktif dan mempunyai fasiliti.
- **Tahun semasa** boleh dimohon jika tiada APC untuk tahun itu, atau jika APC itu dikeluarkan untuk fasiliti lain.
- **Tahun hadapan** boleh dimohon mulai 1 Mac jika pemohon ada APC tahun semasa.
- Jika APC tahun semasa belum ada dalam rekod, HR perlu merekodkannya dahulu sebelum tahun hadapan boleh dimohon. Borang menyatakan hal ini.
- APC sah dari 1 Januari tahun itu, atau dari tarikh lulus jika lebih lewat, hingga 31 Disember.

| Kategori | Bila | CPD | Denda lewat | Lampiran wajib |
|---|---|---|---|---|
| Kali pertama | Tiada APC atau RON sebelum ini | Tidak | Tidak | Surat majikan, Perakuan Pendaftaran, surat lantikan SPA |
| Pembaharuan | Ada APC tahun sebelumnya | Ya | Ya | Borang CPD-LB; salinan APC terakhir jika tiada dalam sistem |
| Pemegang RON | RON meliputi tahun itu atau tahun sebelumnya | Tidak | Tidak | Surat tawaran majikan |
| Tidak aktif | Pernah ada APC atau RON, tetapi lebih awal | Tidak | Tidak | Surat tawaran majikan |
| Tukar majikan | APC tahun itu untuk fasiliti lain | Tidak | Tidak | Surat majikan baharu |

Jika tiada rekod APC dalam sistem, borang bertanya nombor dan tahun APC terakhir. Tanpa soalan ini, jururawat lama yang rekodnya belum dimasukkan akan tersalah dikira "kali pertama" dan terlepas CPD serta denda.

**CPD:** 20 mata antara 1 September dan 31 Ogos sebelum tahun APC (untuk APC 2028: 1 September 2026 hingga 31 Ogos 2027). Sambungan myCPD masih data palsu dan HR tidak boleh menambah rekod CPD. Jadi jumlah mata ialah mata dalam sistem campur mata yang diisi pemohon berdasarkan borang CPD-LB, dan majikan mengesahkannya. Kurang daripada 20 tidak boleh dihantar.

**Denda lewat:** RM10 bagi pembaharuan yang pertama kali dihantar selepas 30 September sebelum tahun APC. Tarikh hantar pertama yang dikira, supaya kelewatan majikan tidak mendenda jururawat.

**Yuran:** RM0 untuk staf KKM. Satu tetapan membolehkan RM10 (Jururawat Berdaftar) dan RM5 (lain-lain) dikenakan jika KKM memutuskan begitu.

### RON

- Dibuka kepada mana-mana jururawat dalam rekod, termasuk yang sudah bersara atau letak jawatan.
- Penghantaran pertama antara 1 Januari dan 30 September. Pembetulan selepas itu dibenarkan.
- Sah dari tarikh lulus hingga 31 Disember tahun terakhir, maksimum 3 tahun termasuk tahun semasa.
- Jika RON masih sah, permohonan berikutnya dibuka pada 1 Januari selepas RON itu tamat.
- Yuran setahun: RM25 untuk Jururawat Berdaftar, RM10 untuk Jururawat Masyarakat, Penolong Jururawat dan Bidan.
- Sebab: belajar di luar negara, bekerja di luar negara, bekerja dalam bidang lain, cuti sakit panjang, pesara, tidak bekerja, lain-lain. Kecuali pesara dan tidak bekerja, butirannya wajib diisi.
- Lampiran: Perakuan Pendaftaran sentiasa wajib. Bagi RON pertama, tambah satu mengikut sebab: surat tawaran universiti, surat cuti sakit atau surat pencen. Bagi sebab lain, surat peletakan jawatan wajib jika ada APC tahun semasa atau tahun lepas.

## Dokumen yang dikeluarkan

- **Sijil APC** (PDF): ayat dan susunan ikut contoh sijil sebenar yang anda beri (Jadual Keempat, Peraturan 8, Peraturan-Peraturan Pendaftaran Jururawat 1985). Ia menunjukkan No. APC, nama, No. KP, kategori, No. Pendaftaran LJM, tarikh habis tempoh, tarikh dikeluarkan, nama Pendaftar, serta No. resit dan amaun jika ada bayaran. Kod QR dan tarikh mula sah ditambah di bawah. Keratan "Untuk Kegunaan Pejabat Sahaja" tidak dicetak kerana maklumatnya sudah ada dalam sistem.
- **Surat RON** (PDF): nama, No. KP, No. Pendaftaran LJM, No. RON, tempoh dan nama Pendaftar.
- Kedua-duanya dibekukan semasa kelulusan. Jika fail gagal disimpan, kelulusan dibatalkan sepenuhnya.
- Kod QR membuka halaman awam yang menunjukkan nama, No. APC, tempat amalan, tempoh dan status. No. KP tidak dipaparkan. Jika jururawat sedang dikenakan tindakan tatatertib, halaman menyatakan perakuan tidak sah hari ini, tanpa sebabnya.
- Lesen yang dikeluarkan melalui permohonan tidak boleh dipadam atau diubah dalam rekod lesen, kecuali digantung dan dilepaskan semula. Dengan itu rekod, PDF dan halaman awam sentiasa sama, dan nombor tidak dikeluarkan dua kali.
- No. APC ikut sijil sebenar: nombor turutan dan tahun, contohnya `1/2028`. Satu tetapan menentukan nombor pertama, supaya tidak bertindih dengan nombor yang sudah dikeluarkan LJM. No. RON masih sementara (`RON-2027-0001`). Kedua-duanya ditentukan di satu tempat.

## Kesan pada bahagian sedia ada

- **Rekod lesen** menyimpan tarikh mula, fasiliti, pautan permohonan dan pembatalan, dengan status baharu "Dibatalkan". RON menjadi jenis lesen.
- **Boleh amal:** APC yang belum bermula atau telah dibatalkan tidak dikira. APC semasa kekal dipaparkan walaupun APC tahun hadapan sudah diluluskan.
- **Amaran luput** berhenti untuk lesen yang sudah diganti. Tanpa ini, setiap pembaharuan menambah amaran palsu.
- **Pemisahan perkhidmatan:** akaun kekal aktif sebagai Jururawat, dengan profil dan permohonan sahaja. Akaun Matron, HR atau lain-lain ditukar kepada Jururawat, jadi akses staf tamat serta-merta. Membatalkan pemisahan memulihkan peranan asal. Jika jururawat mempunyai lebih daripada satu akaun, semuanya terlibat. Akaun yang ditutup oleh pemisahan terdahulu dibuka semula dengan had yang sama, kecuali jururawat yang telah meninggal dunia.
- **Kematian:** akaun tetap ditutup, RON turut diluputkan dan permohonan yang berjalan ditutup.
- **Pemisahan** juga menutup permohonan APC yang berjalan, tetapi bukan RON.
- **Menu:** "Permohonan APC" dan "Permohonan RON" ditambah. Skrin rekod sedia ada menjadi "Rekod APC, RON & TPC".

## Andaian yang KKM perlu sahkan

Pembangunan boleh bermula dengan andaian ini. Setiap satu berada di satu tempat supaya mudah ditukar.

1. Staf KKM tidak dikenakan yuran APC, hanya denda lewat (No. 9 dalam senarai soalan).
2. Maksud akhiran `(SP)` pada No. APC, nombor pertama yang patut dikeluarkan SPMJM, dan format No. RON (No. 10). Contoh sijil mengesahkan APC tamat 31 Disember.
3. Reka letak surat RON, dan sama ada tandatangan diperlukan pada kedua-dua dokumen (No. 11). Sijil sebenar ditandatangani oleh Pendaftar.
4. Jururawat yang didaftarkan dengan LJM selepas tempoh CPD bermula dikecualikan daripada CPD bagi pembaharuan pertama. Denda dikecualikan jika APC semasa dikeluarkan selepas 30 September.
5. Pertukaran antara fasiliti KKM tidak mewajibkan APC baharu, tetapi jururawat boleh memohonnya.
6. Yuran RON Bidan sama dengan Jururawat Masyarakat, kerana borang LJM tidak menyebut Bidan.
7. Tarikh hantar, bukan tarikh bayar, dikira untuk tarikh tutup RON 30 September. Peraturan 12(3) merujuk kepada penerimaan fi.

## Keputusan reka bentuk saya

Beritahu saya jika mana-mana ini tidak sesuai:

- Matron wad diberitahu tentang permohonan baharu. Jika wad itu tiada Matron, HR fasiliti yang diberitahu.
- Jika jururawat bertukar fasiliti semasa menunggu, permohonan mesti dipulangkan untuk dikemas kini sebelum disahkan.
- Permohonan untuk tahun yang sudah tamat tidak boleh diluluskan, hanya ditolak.
- Jururawat yang dipisahkan atas sebab Dibuang Kerja masih boleh memohon RON, kecuali HR menghidupkan bendera tatatertib.
- No. rujukan permohonan: `PA-NA-2027-0001` dan `PA-NR-2027-0001`.
- Yuran, tarikh tutup dan had CPD ditulis dalam kod dan bukan pada skrin tetapan, kerana jarang berubah.
