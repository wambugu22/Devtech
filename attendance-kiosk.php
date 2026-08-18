<?php
/**
 * DevTech Systems - Attendance Scan Kiosk
 * Camera-based scanner for a shared front-desk device/tablet.
 */
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$page_title = 'Scan Kiosk';
$scan_base = SITE_URL . '/attendance-scan.php';
?>

<div class="page-header">
    <h1 class="page-title">Scan Kiosk</h1>
    <div class="page-actions">
        <a href="<?php echo SITE_URL; ?>/attendance.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Attendance
        </a>
    </div>
</div>

<div class="card" style="max-width: 480px; text-align: center;">
    <p style="color: var(--text-light); margin-bottom: 15px;">
        Point an employee's QR badge at the camera to check them in or out.
    </p>
    <div id="reader" style="width: 100%; border-radius: 12px; overflow: hidden;"></div>
    <div id="reader-status" style="margin-top: 15px; color: var(--text-light); font-size: 14px;">
        <i class="fas fa-camera"></i> Starting camera...
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
const scanBase = <?php echo json_encode($scan_base); ?>;
const statusEl = document.getElementById('reader-status');
let handled = false;

function onScanSuccess(decodedText) {
    if (handled) return;
    try {
        const url = new URL(decodedText);
        const expected = new URL(scanBase);
        if (url.origin !== expected.origin || url.pathname !== expected.pathname || !url.searchParams.get('token')) {
            statusEl.innerHTML = '<span style="color: var(--danger);"><i class="fas fa-exclamation-triangle"></i> Not a DevTech attendance badge.</span>';
            return;
        }
        handled = true;
        url.searchParams.set('kiosk', '1');
        statusEl.innerHTML = '<i class="fas fa-check"></i> Badge recognized, loading...';
        window.location.href = url.toString();
    } catch (e) {
        statusEl.innerHTML = '<span style="color: var(--danger);"><i class="fas fa-exclamation-triangle"></i> Unrecognized QR code.</span>';
    }
}

const scanner = new Html5Qrcode("reader");
Html5Qrcode.getCameras().then(cameras => {
    if (!cameras || !cameras.length) {
        statusEl.innerHTML = '<span style="color: var(--danger);">No camera found on this device.</span>';
        return;
    }
    const cameraId = cameras.find(c => /back|rear|environment/i.test(c.label))?.id || cameras[0].id;
    scanner.start(cameraId, { fps: 10, qrbox: 220 }, onScanSuccess).then(() => {
        statusEl.innerHTML = '<i class="fas fa-qrcode"></i> Ready — show a badge to the camera';
    }).catch(err => {
        statusEl.innerHTML = '<span style="color: var(--danger);">Could not start camera: ' + err + '</span>';
    });
}).catch(err => {
    statusEl.innerHTML = '<span style="color: var(--danger);">Camera access denied or unavailable.</span>';
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
