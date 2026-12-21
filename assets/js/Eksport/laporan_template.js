/* ============================================================
   Aurora Letterhead — satu templat untuk seluruh export PDF.
   ------------------------------------------------------------
   Dipakai oleh kesepuluh skrip di folder ini. Skripnya hanya
   mengumpulkan baris dari tabel yang sedang tampil lalu
   memanggil bantaniCetakLaporan(); seluruh tata letak, warna,
   huruf, nomor halaman, dan area pengesahan diatur di sini
   supaya semua laporan tampil seragam.

   Satuan yang dipakai pt (1 mm = 2.8346 pt), kertas A4 mendatar
   842 x 595 pt, dengan tepi 15 mm.
   ============================================================ */

(function () {
  "use strict";

  var MM = 2.8346457;
  var TEPI = 15 * MM; // 42.5 pt

  // Warna diambil dari palet aplikasi supaya cetakannya satu nada
  // dengan tampilan layar.
  var WARNA = {
    emeraldTua: [4, 78, 59],
    emerald: [6, 95, 70],
    jade: [0, 168, 107],
    jadeMuda: [110, 231, 183],
    kuning: [212, 163, 41],
    kuningMuda: [250, 221, 109],
    mint: [232, 243, 237],
    mintLembut: [244, 250, 247],
    garis: [205, 222, 213],
    tinta: [31, 45, 38],
    tintaRedup: [93, 111, 101],
  };

  // Berkas huruf situs dipakai ulang di PDF. Diambil sekali lalu
  // disimpan supaya export berikutnya tidak mengunduh lagi.
  var HURUF = "Sora";
  var berkasHuruf = {
    "sora-regular.ttf": { gaya: "normal", data: null },
    "sora-bold.ttf": { gaya: "bold", data: null },
  };
  var hurufSiap = null;

  function akarAset() {
    // Halaman berada di pages/<modul>/, jadi aset dua tingkat di atas.
    return "../../assets/";
  }

  function keBase64(buffer) {
    var bytes = new Uint8Array(buffer);
    var biner = "";
    for (var i = 0; i < bytes.length; i += 0x8000) {
      biner += String.fromCharCode.apply(
        null,
        bytes.subarray(i, i + 0x8000)
      );
    }
    return btoa(biner);
  }

  function muatHuruf() {
    if (hurufSiap) return hurufSiap;
    var nama = Object.keys(berkasHuruf);
    hurufSiap = Promise.all(
      nama.map(function (n) {
        return fetch(akarAset() + "fonts/" + n)
          .then(function (r) {
            if (!r.ok) throw new Error(n);
            return r.arrayBuffer();
          })
          .then(function (b) {
            berkasHuruf[n].data = keBase64(b);
          });
      })
    ).catch(function () {
      // Bila berkasnya tidak terjangkau, laporan tetap dibuat dengan
      // huruf bawaan jsPDF daripada gagal sama sekali.
      Object.keys(berkasHuruf).forEach(function (n) {
        berkasHuruf[n].data = null;
      });
    });
    return hurufSiap;
  }

  function pasangHuruf(doc) {
    var terpasang = false;
    Object.keys(berkasHuruf).forEach(function (n) {
      var f = berkasHuruf[n];
      if (!f.data) return;
      doc.addFileToVFS(n, f.data);
      doc.addFont(n, HURUF, f.gaya);
      terpasang = true;
    });
    return terpasang;
  }

  /** Memuat logo sekali lalu menyimpannya sebagai gambar siap pakai. */
  var logoSiap = null;
  function muatLogo() {
    if (logoSiap) return logoSiap;
    logoSiap = new Promise(function (resolve) {
      var img = new Image();
      img.onload = function () {
        resolve(img);
      };
      img.onerror = function () {
        resolve(null);
      };
      img.src = akarAset() + "img/Bantani 1.png";
    });
    return logoSiap;
  }

  /**
   * Menggambar satu pita gelombang selebar halaman.
   * Tepi dalamnya satu kurva bezier, jadi bentuknya luwes tanpa
   * gambar latar apa pun.
   */
  function pita(doc, opsi) {
    var W = doc.internal.pageSize.getWidth();
    var atas = opsi.dariAtas;
    var y = opsi.y;
    var a = opsi.amplitudo;

    doc.setFillColor(opsi.warna[0], opsi.warna[1], opsi.warna[2]);

    // Jalur: tepi luar lurus menempel sisi kertas, tepi dalam melengkung.
    var naik = atas ? 1 : -1;
    doc.lines(
      [
        [W * 0.34, a * naik, W * 0.62, -a * naik * 1.25, W, opsi.beda * naik],
        [0, -opsi.tebal * naik],
        [-W, 0],
      ],
      0,
      y,
      [1, 1],
      "F",
      true
    );
  }

  /** Kepala surat: tiga pita emerald dengan aksen kuning. */
  function gambarKepala(doc) {
    pita(doc, {
      dariAtas: true,
      y: 30,
      amplitudo: 16,
      beda: 6,
      tebal: 36,
      warna: WARNA.kuningMuda,
    });
    pita(doc, {
      dariAtas: true,
      y: 24,
      amplitudo: 18,
      beda: 2,
      tebal: 30,
      warna: WARNA.kuning,
    });
    pita(doc, {
      dariAtas: true,
      y: 26,
      amplitudo: 14,
      beda: -14,
      tebal: 32,
      warna: WARNA.jade,
    });
    pita(doc, {
      dariAtas: true,
      y: 20,
      amplitudo: 15,
      beda: -16,
      tebal: 26,
      warna: WARNA.emerald,
    });
    pita(doc, {
      dariAtas: true,
      y: 13,
      amplitudo: 14,
      beda: -18,
      tebal: 20,
      warna: WARNA.emeraldTua,
    });
  }

  /** Kaki surat: cerminan kepala, lebih tipis. */
  function gambarKaki(doc) {
    var H = doc.internal.pageSize.getHeight();
    pita(doc, {
      dariAtas: false,
      y: H - 28,
      amplitudo: 14,
      beda: 4,
      tebal: 32,
      warna: WARNA.kuningMuda,
    });
    pita(doc, {
      dariAtas: false,
      y: H - 22,
      amplitudo: 16,
      beda: 0,
      tebal: 26,
      warna: WARNA.kuning,
    });
    pita(doc, {
      dariAtas: false,
      y: H - 24,
      amplitudo: 13,
      beda: -12,
      tebal: 28,
      warna: WARNA.jade,
    });
    pita(doc, {
      dariAtas: false,
      y: H - 18,
      amplitudo: 14,
      beda: -14,
      tebal: 22,
      warna: WARNA.emerald,
    });
    pita(doc, {
      dariAtas: false,
      y: H - 12,
      amplitudo: 13,
      beda: -16,
      tebal: 18,
      warna: WARNA.emeraldTua,
    });
  }

  /** Logo, judul, dan anak judul di tengah halaman pertama. */
  function gambarJudul(doc, opsi, logo) {
    var W = doc.internal.pageSize.getWidth();
    var tengah = W / 2;

    if (logo) {
      var tinggi = 34;
      var lebar = (logo.width / logo.height) * tinggi || tinggi;
      doc.addImage(logo, "PNG", tengah - lebar / 2, 46, lebar, tinggi);
    }

    doc.setFont(opsi.huruf, "bold");
    doc.setFontSize(14);
    doc.setTextColor(WARNA.emerald[0], WARNA.emerald[1], WARNA.emerald[2]);
    doc.text(opsi.judul, tengah, 104, { align: "center" });

    doc.setFont(opsi.huruf, "normal");
    doc.setFontSize(10);
    doc.setTextColor(WARNA.tinta[0], WARNA.tinta[1], WARNA.tinta[2]);
    doc.text(opsi.anakJudul, tengah, 120, { align: "center" });

    // Dua garis pendek mengapit anak judul, seperti pada acuan.
    var lebarTeks = doc.getTextWidth(opsi.anakJudul);
    doc.setDrawColor(WARNA.jade[0], WARNA.jade[1], WARNA.jade[2]);
    doc.setLineWidth(1.2);
    var jarak = lebarTeks / 2 + 14;
    doc.line(tengah - jarak - 60, 117, tengah - jarak, 117);
    doc.line(tengah + jarak, 117, tengah + jarak + 60, 117);
  }

  /** Baris periode di kiri, di atas tabel. */
  function gambarPeriode(doc, opsi) {
    doc.setFontSize(10);
    doc.setFont(opsi.huruf, "bold");
    doc.setTextColor(WARNA.tinta[0], WARNA.tinta[1], WARNA.tinta[2]);
    doc.text("Periode:", TEPI, 146);
    var lebar = doc.getTextWidth("Periode: ");
    doc.setFont(opsi.huruf, "normal");
    doc.text(opsi.periode, TEPI + lebar, 146);
  }

  /**
   * Area pengesahan di kanan bawah: ruang tanda tangan kosong 28 mm,
   * lalu garis, nama, dan jabatan.
   */
  function gambarPengesahan(doc, opsi, atasKaki) {
    var W = doc.internal.pageSize.getWidth();
    var kanan = W - TEPI;
    var lebarGaris = 150;
    var ruang = 28 * MM;

    var yJabatan = atasKaki - 10;
    var yNama = yJabatan - 13;
    var yGaris = yNama - 11;
    var yLabel = yGaris - ruang;

    doc.setFont(opsi.huruf, "normal");
    doc.setFontSize(10);
    doc.setTextColor(WARNA.tinta[0], WARNA.tinta[1], WARNA.tinta[2]);
    doc.text("Disetujui oleh,", kanan - lebarGaris / 2, yLabel, {
      align: "center",
    });

    doc.setDrawColor(WARNA.tintaRedup[0], WARNA.tintaRedup[1], WARNA.tintaRedup[2]);
    doc.setLineWidth(0.8);
    doc.line(kanan - lebarGaris, yGaris, kanan, yGaris);

    doc.setFont(opsi.huruf, "bold");
    doc.text(opsi.penandatangan, kanan - lebarGaris / 2, yNama, {
      align: "center",
    });
    doc.setFont(opsi.huruf, "normal");
    doc.setFontSize(9);
    doc.setTextColor(WARNA.tintaRedup[0], WARNA.tintaRedup[1], WARNA.tintaRedup[2]);
    doc.text(opsi.jabatan, kanan - lebarGaris / 2, yJabatan, {
      align: "center",
    });

    return yLabel;
  }

  /** Tanggal export di kiri bawah dan nomor halaman di tengah. */
  function gambarKakiTeks(doc, opsi, atasKaki, halaman, jumlah) {
    doc.setFont(opsi.huruf, "normal");
    doc.setFontSize(9);
    doc.setTextColor(WARNA.tintaRedup[0], WARNA.tintaRedup[1], WARNA.tintaRedup[2]);
    doc.text("Exported: " + opsi.tanggalExport, TEPI, atasKaki - 10);
    doc.text(
      "Halaman " + halaman + " dari " + jumlah,
      doc.internal.pageSize.getWidth() / 2,
      atasKaki - 10,
      { align: "center" }
    );
  }

  /**
   * Membuat dan menyimpan satu laporan.
   *
   * @param {Object} o
   *   judul          Judul besar, mis. "LAPORAN BARANG KELUAR".
   *   berkas         Nama berkas tanpa periode dan tanpa .pdf.
   *   periode        Keterangan periode, mis. "November 2025".
   *   berkasPeriode  Potongan periode untuk nama berkas.
   *   kolom          [{ label, lebar?, rata? }, ...]
   *   baris          Array berisi array teks sel.
   *   total          { span, nilai } atau null.
   *   penandatangan  Nama yang menandatangani.
   *   jabatan        Jabatannya.
   */
  function cetakLaporan(o) {
    return Promise.all([muatHuruf(), muatLogo()]).then(function (hasil) {
      var logo = hasil[1];
      var jsPDF = window.jspdf.jsPDF;
      var doc = new jsPDF("l", "pt", "a4");

      var huruf = pasangHuruf(doc) ? HURUF : "helvetica";
      var opsi = {
        huruf: huruf,
        judul: o.judul,
        anakJudul: o.anakJudul || "Sistem Inventory PT Bantani Media Utama",
        periode: o.periode || "Semua Periode",
        penandatangan: o.penandatangan || "Dede Irfan",
        jabatan: o.jabatan || "Manager Gudang",
        tanggalExport: new Date().toLocaleDateString("id-ID"),
      };

      var H = doc.internal.pageSize.getHeight();
      // Ruang bawah menampung pita kaki, tanggal, dan area pengesahan
      // sehingga tabel tidak pernah menimpa keduanya.
      var atasKaki = H - 34;
      // Dibuat sedikit lebih besar daripada tinggi blok pengesahan, supaya
      // tabel selalu berhenti di atasnya dan tidak pernah mendorong tanda
      // tangan ke halaman kosong tersendiri.
      var ruangBawah = 162;

      var kolom = o.kolom || [];
      var gayaKolom = {};
      kolom.forEach(function (k, i) {
        gayaKolom[i] = { halign: k.rata || "center" };
        if (k.lebar) gayaKolom[i].cellWidth = k.lebar;
      });

      var kaki = null;
      if (o.total) {
        var span = o.total.span;
        var sisa = kolom.length - span - 1;
        var barisKaki = [
          {
            content: o.total.label || "TOTAL",
            colSpan: span,
            styles: { halign: "center", fontStyle: "bold" },
          },
          {
            content: o.total.nilai,
            styles: { halign: "center", fontStyle: "bold" },
          },
        ];
        if (sisa > 0) {
          barisKaki.push({ content: "", colSpan: sisa });
        }
        kaki = [barisKaki];
      }

      doc.autoTable({
        head: [
          kolom.map(function (k) {
            return k.label;
          }),
        ],
        body: o.baris,
        foot: kaki,
        startY: 162,
        theme: "plain",
        margin: { top: 150, bottom: ruangBawah, left: TEPI, right: TEPI },
        // Baris tidak boleh terpotong di pergantian halaman, dan kepala
        // tabel diulang di setiap halaman.
        rowPageBreak: "avoid",
        showHead: "everyPage",
        showFoot: "lastPage",
        styles: {
          font: huruf,
          fontSize: 9.5,
          cellPadding: 6,
          lineWidth: 0.4,
          lineColor: WARNA.garis,
          textColor: WARNA.tinta,
          overflow: "linebreak",
          valign: "middle",
        },
        headStyles: {
          font: huruf,
          fontStyle: "bold",
          fillColor: WARNA.emeraldTua,
          textColor: [255, 255, 255],
          fontSize: 10,
          lineWidth: 0,
          cellPadding: 7,
        },
        bodyStyles: { fillColor: [255, 255, 255] },
        alternateRowStyles: { fillColor: WARNA.mintLembut },
        footStyles: {
          font: huruf,
          fontStyle: "bold",
          fillColor: WARNA.mint,
          textColor: WARNA.emerald,
          fontSize: 10,
          lineWidth: 0.4,
          lineColor: WARNA.garis,
        },
        columnStyles: gayaKolom,
        didDrawPage: function () {
          gambarKepala(doc);
          gambarKaki(doc);
          gambarJudul(doc, opsi, logo);
          gambarPeriode(doc, opsi);
        },
        didDrawCell: function (data) {
          // Aksen kuning tipis di bawah baris total.
          if (data.section === "foot" && data.column.index === 0) {
            doc.setDrawColor(WARNA.kuning[0], WARNA.kuning[1], WARNA.kuning[2]);
            doc.setLineWidth(1.4);
            var bawah = data.cell.y + data.cell.height;
            doc.line(TEPI, bawah, doc.internal.pageSize.getWidth() - TEPI, bawah);
          }
        },
      });

      // Pengesahan hanya di halaman terakhir. Bila sisa ruangnya kurang,
      // halaman baru dibuat supaya tanda tangan tidak menimpa tabel.
      var akhirTabel = doc.lastAutoTable.finalY || 162;
      var butuh = 28 * MM + 44;
      if (akhirTabel + 24 > atasKaki - butuh) {
        doc.addPage();
        gambarKepala(doc);
        gambarKaki(doc);
        gambarJudul(doc, opsi, logo);
        gambarPeriode(doc, opsi);
      }
      gambarPengesahan(doc, opsi, atasKaki);

      var jumlah = doc.internal.getNumberOfPages();
      for (var i = 1; i <= jumlah; i++) {
        doc.setPage(i);
        gambarKakiTeks(doc, opsi, atasKaki, i, jumlah);
      }

      var potongan = (o.berkasPeriode || opsi.periode).replace(/\s+/g, "_");
      doc.save(o.berkas + " - " + potongan + ".pdf");
      return doc;
    });
  }

  /** Pesan seragam ketika tabel yang sedang tampil tidak berisi data. */
  function adaData(baris) {
    if (baris && baris.length) return true;
    if (window.Swal) {
      window.Swal.fire({
        icon: "info",
        title: "Tidak ada data",
        text: "Data untuk periode ini kosong, tidak bisa diexport.",
        confirmButtonText: "OK",
      });
    }
    return false;
  }

  window.bantaniCetakLaporan = cetakLaporan;
  window.bantaniAdaData = adaData;
})();
