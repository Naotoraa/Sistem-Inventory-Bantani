// Menyiapkan warna tooltip agar mengikuti tema terang atau gelap.
let isChartDark =
  localStorage.getItem("theme") === "dark" ||
  document.body.classList.contains("dark-mode");
let bgTooltip = isChartDark
  ? "rgba(26, 26, 26, 0.95)"
  : "rgba(255, 255, 255, 0.95)";
let textTooltip = isChartDark ? "#f8fafc" : "#1e293b";

// Menampilkan pergerakan stok dengan gaya yang selaras dengan kartu ringkasan.
// Nilai data berasal dari variabel yang disediakan oleh halaman dashboard PHP.
Highcharts.chart("bar-chart", {
  chart: {
    type: "column",
    backgroundColor: "transparent",
    spacing: [32, 18, 30, 18],
    style: { fontFamily: "Montserrat, sans-serif" },
  },
  title: { text: null },
  credits: { enabled: false },
  xAxis: {
    categories: ["Masuk", "Keluar", "Migrasi", "Error", "Stok Akhir"],
    labels: {
      autoRotation: false,
      rotation: 0,
      reserveSpace: true,
      style: {
        fontSize: "12px",
        fontWeight: "700",
        color:
          typeof isChartDark !== "undefined" && isChartDark
            ? "#cbd5e1"
            : "#64748b",
      },
    },
    lineWidth: 0,
    tickWidth: 0,
  },
  yAxis: {
    title: { text: null },
    minPadding: 0.06,
    maxPadding: 0.16,
    labels: {
      style: { color: "#94a3b8", fontWeight: "600", fontSize: "12px" },
      // Menampilkan angka sumbu tanpa pecahan dan memakai pemisah ribuan.
      formatter: function () {
        return Highcharts.numberFormat(this.value, 0, ",", ".");
      },
    },
    gridLineColor:
      typeof isChartDark !== "undefined" && isChartDark
        ? "rgba(255,255,255,0.05)"
        : "rgba(0,0,0,0.04)",
    gridLineDashStyle: "LongDash",
  },
  tooltip: {
    backgroundColor:
      typeof bgTooltip !== "undefined"
        ? bgTooltip
        : "rgba(255, 255, 255, 0.95)",
    style: {
      color: typeof textTooltip !== "undefined" ? textTooltip : "#1e293b",
      fontFamily: "Montserrat, sans-serif",
    },
    borderRadius: 12,
    borderWidth: 0,
    shadow: { color: "rgba(0,0,0,0.08)", offsetX: 0, offsetY: 8, width: 16 },
    useHTML: false,
    // Menampilkan nama kategori dan jumlah stok pada tooltip.
    formatter: function () {
      let listKategori = ["Masuk", "Keluar", "Migrasi", "Error", "Stok Akhir"];
      let jumlah = Highcharts.numberFormat(this.y, 0, ",", ".");
      return (
        "<b>" +
        listKategori[this.x] +
        "</b><br/>Jumlah: <b>" +
        jumlah +
        " Unit</b>"
      );
    },
  },
  plotOptions: {
    column: {
      borderRadius: 6, // Membulatkan sudut batang agar selaras dengan kartu.
      colorByPoint: true,
      pointWidth: 46, // Menjaga lebar batang tetap seimbang.
      borderWidth: 0,
      dataLabels: {
        enabled: true,
        allowOverlap: false,
        crop: false,
        overflow: "justify",
        padding: 2,
        y: -10,
        // Menampilkan nilai di atas setiap batang tanpa pecahan.
        formatter: function () {
          return Highcharts.numberFormat(this.y, 0, ",", ".");
        },
        style: {
          fontSize: "12px",
          fontWeight: "800",
          color:
            typeof isChartDark !== "undefined" && isChartDark
              ? "#f8fafc"
              : "#1e293b",
          textOutline: "none",
        },
      },
    },
    spline: {
      lineWidth: 3,
    },
  },
  colors: ["#689f38", "#bd5b55", "#4b78a5", "#8062a3", "#6faa3f"],
  series: [
    {
      name: "Total",
      type: "column",
      data: [dataMasuk, dataKeluar, dataMigrasi, dataError, dataTotalStok],
      showInLegend: false,
      shadow: {
        color: "rgba(0,0,0,0.1)", // Memberi bayangan tipis pada batang grafik.
        width: 8,
        offsetX: 0,
        offsetY: 4,
      },
    },
    {
      name: "Tren",
      type: "spline",
      data: [dataMasuk, dataKeluar, dataMigrasi, dataError, dataTotalStok],
      color: "#cbd5e1",
      marker: {
        radius: 6,
        fillColor: "#ffffff",
        lineWidth: 2,
        // Menyamakan warna titik tren dengan warna hijau Bantani pada grafik.
        lineColor: "#689f38",
      },
      showInLegend: false,
      enableMouseTracking: false,
    },
  ],
  responsive: {
    rules: [
      {
        condition: { maxWidth: 480 },
        chartOptions: {
          chart: { spacing: [28, 8, 24, 8] },
          xAxis: {
            labels: {
              autoRotation: false,
              rotation: 0,
              style: { fontSize: "10px" },
            },
          },
          yAxis: { labels: { style: { fontSize: "10px" } } },
          plotOptions: {
            column: { dataLabels: { style: { fontSize: "11px" } } },
          },
        },
      },
    ],
  },
});

// Grafik ini hanya dibuat jika halaman menyediakan wadahnya.
if (document.getElementById("donut-chart")) {
  Highcharts.chart("donut-chart", {
  chart: {
    type: "pie",
    backgroundColor: "transparent",
    style: { fontFamily: "Montserrat, sans-serif" },
    options3d: { enabled: false },
    marginLeft: 35,
    marginRight: 35,
  },
  title: { text: null },
  credits: { enabled: false },

  tooltip: {
    backgroundColor: typeof bgTooltip !== "undefined" ? bgTooltip : "#ffffff",
    style: {
      color: typeof textTooltip !== "undefined" ? textTooltip : "#333333",
      fontFamily: "Montserrat, sans-serif",
    },
    borderRadius: 12,
    borderWidth: 0,
    shadow: true,
    useHTML: false,
    // Mengubah nilai pengeluaran menjadi rupiah pada tooltip.
    formatter: function () {
      let rupiah = Highcharts.numberFormat(this.y, 0, ",", ".");
      return (
        '<span style="color:' +
        this.point.color +
        '">\u25CF</span> ' +
        "<b>" +
        this.point.name +
        "</b><br/>" +
        "Total: <b>Rp " +
        rupiah +
        "</b>"
      );
    },
  },

  plotOptions: {
    pie: {
      innerSize: "65%",
      size: "75%",
      borderColor: isChartDark ? "#1e293b" : "#ffffff",
      borderWidth: 2,
      slicedOffset: 15,
      animation: { duration: 1500 },
      shadow: {
        color: "rgba(0,0,0,0.08)",
        width: 10,
        offsetX: 2,
        offsetY: 8,
      },
      dataLabels: {
        enabled: true,
        distance: 10,
        useHTML: false,
        crop: false,
        overflow: "justify",
        format:
          '<span style="color:#64748b; font-size:12px">{point.name}</span><br><span style="color:{point.color}; font-size:14px; font-weight:bold">{point.percentage:.0f}%</span>',
        style: {
          textOutline: "none",
          fontFamily: "Montserrat, sans-serif",
          fontWeight: "normal",
        },
        connectorColor: "#cbd5e1",
        connectorWidth: 1.5,
        connectorPadding: 5,
      },
      colors: [
        "#0d9488", // Hijau kebiruan untuk pengeluaran operasional.
        "#d97706", // Kuning keemasan untuk biaya layanan.
        "#ea580c", // Jingga untuk biaya cicilan.
        "#7c2d12", // Cokelat tua untuk biaya utilitas.
      ],
    },
  },
  series: [
    {
      name: "Expenses",
      colorByPoint: true,
      data: [
        { name: "Operasional", y: Number(expOps) || 0 },
        { name: "Service", y: Number(expSvc) || 0 },
        { name: "Cicilan", y: Number(expCic) || 0 },
        { name: "Utilitas", y: Number(expUtl) || 0 },
      ],
    },
  ],
  });
}
