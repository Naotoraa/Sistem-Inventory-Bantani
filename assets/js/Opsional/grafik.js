// Grafik membaca tema sekali saat digambar, jadi seluruh penyusunannya
// dibungkus dalam satu fungsi dan dipanggil ulang ketika tema berganti.
// Tanpa ini warna label dan garis tertinggal memakai tema sebelumnya.
function renderDashboardCharts() {
  // init_theme.js sudah memasang kelas tema pada body sebelum berkas ini
  // dijalankan, jadi kelas itulah acuannya. localStorage tidak dipakai di sini
  // karena change_theme.js menulisnya sesaat setelah mengubah kelas, sehingga
  // keduanya bisa berbeda tepat saat tema diganti.
  const isChartDark = document.body.classList.contains("dark-mode");
  let bgTooltip = isChartDark
    ? "rgba(26, 26, 26, 0.95)"
    : "rgba(255, 255, 255, 0.97)";
  let textTooltip = isChartDark ? "#f8fafc" : "#1e293b";

  const CHART_FONT = '"Plus Jakarta Sans", "Sora", Inter, "Segoe UI", sans-serif';
  const chartSurface = isChartDark ? "#1b211c" : "#ffffff";
  const chartMuted = isChartDark ? "#9aa8a0" : "#64748b";
  const chartInk = isChartDark ? "#e6eee6" : "#1e293b";
  const chartTrack = isChartDark
    ? "rgba(255, 255, 255, 0.05)"
    : "rgba(100, 116, 139, 0.08)";

  // Satu gradien vertikal per kategori. Arah dan titik hentinya sama supaya
  // kelima batang terbaca sebagai satu keluarga warna.
  function barGradient(top, bottom) {
    return {
      linearGradient: { x1: 0, y1: 0, x2: 0, y2: 1 },
      stops: [
        [0, top],
        [1, bottom],
      ],
    };
  }

  const barColors = [
    barGradient("#10b981", "#047857"), // Masuk - emerald
    barGradient("#fb8a6b", "#ef4444"), // Keluar - coral
    barGradient("#38bdf8", "#2563eb"), // Migrasi - biru
    barGradient("#c4b5fd", "#7c3aed"), // Error - violet
    barGradient("#a3e635", "#4d9f2f"), // Stok akhir - lime
  ];

  const barLabels = ["Masuk", "Keluar", "Migrasi", "Error", "Stok Akhir"];
  const barValues = [
    dataMasuk,
    dataKeluar,
    dataMigrasi,
    dataError,
    dataTotalStok,
  ];

  // Nilai puncak track dibulatkan ke atas agar sumbu dan latar batang sejajar.
  const barPeak = Math.max.apply(null, barValues.concat([1]));
  const barStep = Math.pow(10, Math.max(0, String(Math.round(barPeak)).length - 2));
  const barMax = Math.ceil((barPeak * 1.18) / (barStep * 5)) * barStep * 5;

  // Menampilkan pergerakan stok. Nilainya berasal dari variabel yang disediakan
  // halaman dashboard PHP, jadi grafik ini tidak pernah menghitung ulang stok.
  Highcharts.chart("bar-chart", {
    chart: {
      type: "column",
      backgroundColor: "transparent",
      spacing: [6, 8, 4, 2],
      style: { fontFamily: CHART_FONT },
      animation: { duration: 650 },
    },
    title: { text: null },
    credits: { enabled: false },
    legend: { enabled: false },
    xAxis: {
      categories: barLabels,
      labels: {
        autoRotation: false,
        rotation: 0,
        reserveSpace: true,
        style: { fontSize: "11px", fontWeight: "500", color: chartMuted },
      },
      lineWidth: 0,
      tickWidth: 0,
      crosshair: false,
    },
    yAxis: {
      title: { text: null },
      min: 0,
      max: barMax,
      endOnTick: false,
      labels: {
        style: { color: chartMuted, fontWeight: "500", fontSize: "11px" },
        // Menampilkan angka sumbu tanpa pecahan dan memakai pemisah ribuan.
        formatter: function () {
          return Highcharts.numberFormat(this.value, 0, ",", ".");
        },
      },
      gridLineColor: isChartDark
        ? "rgba(255,255,255,0.05)"
        : "rgba(15,23,42,0.05)",
      gridLineWidth: 1,
    },
    tooltip: {
      backgroundColor: bgTooltip,
      style: { color: textTooltip, fontFamily: CHART_FONT, fontSize: "12px" },
      borderRadius: 10,
      borderWidth: 0,
      shadow: { color: "rgba(15,23,42,0.1)", offsetX: 0, offsetY: 6, width: 12 },
      useHTML: false,
      // Tooltip digambar di luar SVG supaya tidak ikut terpotong oleh
      // overflow:hidden milik kartu grafik.
      outside: true,
      // Menampilkan nama kategori dan jumlah stok pada tooltip.
      formatter: function () {
        return (
          "<b>" +
          barLabels[this.x] +
          "</b><br/>Jumlah: <b>" +
          Highcharts.numberFormat(this.y, 0, ",", ".") +
          " Unit</b>"
        );
      },
    },
    plotOptions: {
      column: {
        borderRadius: 6, // Membulatkan sudut atas batang.
        borderWidth: 0,
        pointPadding: 0.16,
        groupPadding: 0.12,
        maxPointWidth: 46,
      },
      series: {
        states: {
          hover: { brightness: 0.08 },
          inactive: { opacity: 1 },
        },
      },
    },
    series: [
      {
        // Track latar: satu batang penuh setinggi sumbu di belakang tiap nilai.
        name: "Track",
        type: "column",
        data: [barMax, barMax, barMax, barMax, barMax],
        color: chartTrack,
        grouping: false,
        enableMouseTracking: false,
        showInLegend: false,
        animation: false,
        zIndex: 0,
      },
      {
        name: "Total",
        type: "column",
        data: barValues.map(function (value, index) {
          return { y: Number(value) || 0, color: barColors[index] };
        }),
        grouping: false,
        showInLegend: false,
        zIndex: 1,
        animation: { duration: 750 },
        dataLabels: {
          enabled: true,
          crop: false,
          overflow: "allow",
          padding: 2,
          y: -6,
          // Menampilkan nilai di atas setiap batang tanpa pecahan.
          formatter: function () {
            return Highcharts.numberFormat(this.y, 0, ",", ".");
          },
          style: {
            fontSize: "12px",
            fontWeight: "500",
            color: chartInk,
            textOutline: "none",
          },
        },
      },
    ],
    responsive: {
      rules: [
        {
          condition: { maxWidth: 480 },
          chartOptions: {
            chart: { spacing: [10, 2, 4, 0] },
            xAxis: { labels: { style: { fontSize: "10px" } } },
            yAxis: { labels: { style: { fontSize: "10px" } } },
            plotOptions: {
              column: { dataLabels: { style: { fontSize: "11px" } } },
            },
          },
        },
      ],
    },
  });

  // Grafik pengeluaran hanya dibuat jika halaman menyediakan wadahnya.
  if (document.getElementById("donut-chart")) {
    // Jari-jari tiap potong ditentukan nilai z, sudutnya oleh y. Keduanya diisi
    // angka yang sama, jadi potongan terbesar juga yang paling menjulur.
    const expenseData = [
      { name: "Operasional", value: Number(expOps) || 0, top: "#34f0d2", bottom: "#09d4b0" },
      { name: "Service", value: Number(expSvc) || 0, top: "#ffe066", bottom: "#ffd43b" },
      { name: "Cicilan", value: Number(expCic) || 0, top: "#ff8f70", bottom: "#ff6347" },
      { name: "Utilitas", value: Number(expUtl) || 0, top: "#c4b5fd", bottom: "#7c3aed" },
    ].filter(function (row) {
      // Kategori tanpa pengeluaran tidak digambar agar tidak ada potongan nol.
      return row.value > 0;
    });

    Highcharts.chart("donut-chart", {
      chart: {
        type: "variablepie",
        backgroundColor: "transparent",
        style: { fontFamily: CHART_FONT },
        spacing: [6, 4, 6, 4],
        animation: { duration: 650 },
      },
      title: { text: null },
      credits: { enabled: false },
      tooltip: {
        backgroundColor: bgTooltip,
        style: { color: textTooltip, fontFamily: CHART_FONT, fontSize: "12px" },
        borderRadius: 10,
        borderWidth: 0,
        shadow: { color: "rgba(15,23,42,0.1)", offsetX: 0, offsetY: 6, width: 12 },
        useHTML: false,
        outside: true,
        // Mengubah nilai pengeluaran menjadi rupiah pada tooltip.
        formatter: function () {
          return (
            "<b>" +
            this.point.name +
            "</b><br/>Total: <b>Rp " +
            Highcharts.numberFormat(this.y, 0, ",", ".") +
            "</b><br/>" +
            Highcharts.numberFormat(this.percentage, 1, ",", ".") +
            "% dari pengeluaran"
          );
        },
      },
      legend: {
        enabled: true,
        align: "right",
        verticalAlign: "middle",
        layout: "vertical",
        symbolRadius: 6,
        symbolHeight: 10,
        symbolWidth: 10,
        itemMarginBottom: 8,
        itemStyle: {
          fontSize: "11px",
          fontWeight: "500",
          color: chartMuted,
        },
        itemHoverStyle: { color: chartInk },
      },
      plotOptions: {
        variablepie: {
          innerSize: "40%",
          center: ["50%", "50%"],
          // Jari-jari dipetakan dari nilai, bukan dari luas, supaya selisih
          // antarkategori benar-benar terlihat. Rentang 18%-96% diukur langsung
          // di halaman: lebih sempit dari ini potongannya jadi seragam, lebih
          // lebar kategori terkecil menipis sampai sulit dibaca.
          sizeBy: "radius",
          minPointSize: "18%",
          maxPointSize: "96%",
          zMin: 0,
          borderColor: chartSurface,
          borderWidth: 2,
          dataLabels: { enabled: false },
          showInLegend: true,
          animation: { duration: 750 },
          states: {
            hover: { brightness: 0.06, halo: { size: 6, opacity: 0.12 } },
            inactive: { opacity: 0.45 },
          },
        },
      },
      series: [
        {
          name: "Expenses",
          data: expenseData.map(function (row) {
            return {
              name: row.name,
              y: row.value,
              z: row.value,
              color: {
                linearGradient: { x1: 0, y1: 0, x2: 1, y2: 1 },
                stops: [
                  [0, row.top],
                  [1, row.bottom],
                ],
              },
            };
          }),
        },
      ],
      responsive: {
        rules: [
          {
            condition: { maxWidth: 248 },
            chartOptions: {
              legend: {
                align: "center",
                verticalAlign: "bottom",
                layout: "horizontal",
                itemMarginBottom: 2,
              },
              plotOptions: {
                variablepie: { center: ["50%", "42%"], maxPointSize: "80%" },
              },
            },
          },
        ],
      },
    });
  }
}

// Membuang grafik lama sebelum menggambar ulang agar tidak menumpuk.
function destroyDashboardCharts() {
  ["bar-chart", "donut-chart"].forEach(function (id) {
    const el = document.getElementById(id);
    const chart =
      el &&
      Highcharts.charts.filter(Boolean).find(function (c) {
        return c.renderTo === el;
      });
    if (chart) {
      chart.destroy();
    }
  });
}

renderDashboardCharts();

// Tombol tema hanya mengubah kelas pada body, jadi perubahan itu yang diamati.
(function watchThemeForCharts() {
  let pending = 0;
  let wasDark = document.body.classList.contains("dark-mode");

  new MutationObserver(function () {
    const isDark = document.body.classList.contains("dark-mode");
    if (isDark === wasDark) {
      return;
    }
    wasDark = isDark;
    // Penggambaran ulang ditunda satu putaran agar tidak terjadi dua kali
    // ketika kelas tema sempat berubah beberapa kali dalam satu langkah.
    window.clearTimeout(pending);
    pending = window.setTimeout(function () {
      destroyDashboardCharts();
      renderDashboardCharts();
    }, 60);
  }).observe(document.body, {
    attributes: true,
    attributeFilter: ["class"],
  });
})();
