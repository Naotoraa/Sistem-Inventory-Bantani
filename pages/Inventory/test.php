<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TEST SCANNER</title>
    <link rel="stylesheet" href="../../assets/css/Opsional/scan.css">
    <script src="../../assets/vendor/qr/html5-qrcode.min.js"></script>
</head>

<body>

    <!-- Wadah kamera dipakai pustaka pemindai yang sudah digunakan aplikasi. -->
    <main class="scan-container">
        <h1 class="scan-title">TEST SCAN</h1>
        <div id="reader" aria-label="Barcode and QR code camera scanner"></div>
    </main>

    <script>
        // Menampilkan teks hasil pemindaian pada halaman uji ini.
        function onScanSuccess(decodedText) {
            alert("KEBACA: " + decodedText);
        }

        // Memulai pemindai QR dengan jumlah bingkai dan ukuran kotak yang ditentukan.
        let scanner = new Html5QrcodeScanner("reader", {
            fps: 10,
            qrbox: 250
        });

        scanner.render(onScanSuccess);
    </script>

</body>

</html>