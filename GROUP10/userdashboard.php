<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get zones
$zones = get_all_zone_noise(); // Get all zones with current noise
$THRESHOLD = 75;

// Get alerts/logs for this user
try {
    $logs_stmt = $pdo->query("SELECT * FROM alerts ORDER BY id DESC LIMIT 50");
    $logs = $logs_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $logs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Noise Monitoring</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="admin-page">

<!-- Mobile Menu Toggle -->
<button class="menu-toggle" id="menuToggle" onclick="toggleMenu()">
  <span></span>
  <span></span>
  <span></span>
</button>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <span>Noise Monitoring</span>
  </div>

  <a href="userdashboard.php" class="sidebar-link active">Dashboard</a>
  <a href="zones.php" class="sidebar-link">Zones</a>
  <a href="logs.php" class="sidebar-link">Logs</a>
  <a href="alert_settings.php" class="sidebar-link">Settings</a>

  <div class="sidebar-bottom">
    <span class="sidebar-user">👤 <?= htmlspecialchars($username) ?></span>
    <a href="#" onclick="return confirmLogout();" class="sidebar-link logout">Logout</a>
  </div>
</div>

<!-- Header -->
<header>
  <div class="brand-wrapper">
    <div class="brand">
      <div class="brand-text">
        <div class="brand-name">Noise Monitoring</div>
        <div class="brand-sub">User Dashboard</div>
      </div>
    </div>
  </div>
</header>

<!-- Main container -->
<div class="container">

  <!-- Zone Selection (FIRST - REQUIRED) -->
  <div class="card" style="border: 2px solid #0fa47f;">
    <h2>Zone selection</h2>
    <p class="sub">Select a zone to begin monitoring</p>
    
    <div style="margin: 15px 0;">
      <label for="zoneSelect" style="font-weight: 600; display: block; margin-bottom: 8px;">Select Zone:</label>
      <select id="zoneSelect" style="width: 100%; padding: 10px; border: 2px solid #0fa47f; border-radius: 6px; font-size: 14px;">
        <option value="">-- Choose a Zone --</option>
        <?php foreach ($zones as $zone): ?>
          <option value="<?= $zone['id'] ?>" data-location="<?= htmlspecialchars($zone['location']) ?>">
            <?= htmlspecialchars($zone['location']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div id="selectedZoneInfo" style="display: none; margin-top: 15px; padding: 15px; background: #d4edda; border-radius: 6px; border-left: 4px solid #28a745;">
      <p style="margin: 0 0 10px 0;"><strong>Currently Monitoring:</strong></p>
      <p id="currentZoneName" style="margin: 5px 0; font-size: 18px; color: #0fa47f; font-weight: bold;">--</p>
    </div>
  </div>

  <!-- Disabled State Message -->
  <div id="disabledMessage" class="card" style="background: #fff3cd; border-left: 4px solid #ff9800; display: none;">
    <p style="margin: 0; text-align: center; font-weight: bold; color: #ff6b6b;">
      Select a zone to enable controls
    </p>
  </div>

  <!-- Live Camera Card (Auto-triggered + Manual) -->
  <div class="card" id="cameraCard" style="opacity: 0.6; pointer-events: none;">
    <h2>Camera feed</h2>
    <p class="sub">Camera will automatically open when loud noise is detected for 10+ seconds, or click button to open manually.</p>
    <div class="camera-feed" id="cameraContainer" style="display:none; width: 320px; height: 240px; background: #000; margin-bottom: 15px;"></div>
    <div style="display: flex; gap: 10px; justify-content: center;">
      <button class="button" id="showCamBtn" onclick="console.log('Show camera clicked'); showCamera(false)" disabled>Show Camera Now</button>
      <button class="button" id="closeCamBtn" onclick="console.log('Close camera clicked'); closeCamera()" disabled>Close Camera</button>
    </div>
  </div>

  <!-- Servo Control & Buzzer Card -->
  <div id="controlsCard" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; opacity: 0.6; pointer-events: none;">
    
    <!-- Servo Control Card -->
    <div class="card">
      <h2>Servo control</h2>
      <div class="controls">
        <input type="range" min="0" max="180" id="servoSlider" value="90" disabled>
        <span id="servoVal">90°</span>
      </div>
      <div class="status" id="status">Status: Not connected</div>
    </div>

    <!-- Buzzer Control Card -->
    <div class="card">
      <h2>Buzzer control</h2>
      <div style="display: flex; gap: 10px; flex-direction: column;">
        <button class="button" onclick="toggleBuzzer('on')" id="buzzerOnBtn" style="background: #0fa47f;" disabled>Buzzer ON</button>
        <button class="button" onclick="toggleBuzzer('off')" id="buzzerOffBtn" style="background: #ccc; color: #333;" disabled>Buzzer OFF</button>
      </div>
      <div id="buzzerStatus" style="margin-top: 10px; text-align: center; font-weight: 600; color: #0fa47f;">Status: ON</div>
    </div>
  </div>

  <!-- Noise Level Card -->
  <div class="card" id="noiseCard" style="opacity: 0.6; pointer-events: none;">
    <h2>Noise level</h2>
    <div class="decibel">
      <div id="decibelBar"></div>
    </div>
    <span id="dBText" class="dB-label">Quiet</span>
  </div>

  <!-- All Zones Status Card -->
  <div class="card">
    <h2>All zones status</h2>
    <div id="liveNoiseTable">
      <?php if (count($zones) > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Location</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($zones as $zone):
            $noise = $zone['current_db'] ?? 0;
            $status = ($noise >= $THRESHOLD) ? 'Loud' : 'Quiet';
            $color = ($noise >= $THRESHOLD) ? 'red' : 'green';
          ?>
            <tr>
              <td><?= htmlspecialchars($zone['location']) ?></td>
              <td style="color:<?= $color ?>; font-weight:bold;"><?= $status ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="text-align: center; color: #666; padding: 20px;">
          No zones found. <a href="manage_zones.php" style="color: #0fa47f; font-weight: bold;">Add a zone</a>
        </p>
      <?php endif; ?>
    </div>
  </div>
    </div>

    <script>
// Zone-specific variables and UI setup
const servoSlider = document.getElementById("servoSlider");
const servoVal = document.getElementById("servoVal");
const statusEl = document.getElementById("status");
const cameraContainer = document.getElementById("cameraContainer");
const decibelBar = document.getElementById("decibelBar");
const dBText = document.getElementById("dBText");

let cameraTimer = null;
let alertTimer = null;
let loudStart = 0;
let alertShown = false;
let selectedZoneId = null;
let manualOpen = false;
let soundFetching = false;
let tableUpdateFetching = false;
let soundReadings = [];  // Array to store last 5 sound readings for averaging
const SOUND_SAMPLE_SIZE = 5;  // Average last 5 readings to smooth out lag

// Zone selection
const zoneSelect = document.getElementById('zoneSelect');
const selectedZoneInfo = document.getElementById('selectedZoneInfo');
const currentZoneName = document.getElementById('currentZoneName');
const disabledMessage = document.getElementById('disabledMessage');
const controlsCard = document.getElementById('controlsCard');
const cameraCard = document.getElementById('cameraCard');
const noiseCard = document.getElementById('noiseCard');

// Function to enable/disable controls
function updateControlsState() {
    if (selectedZoneId) {
        disabledMessage.style.display = 'none';
        controlsCard.style.opacity = '1';
        controlsCard.style.pointerEvents = 'auto';
        cameraCard.style.opacity = '1';
        cameraCard.style.pointerEvents = 'auto';
        noiseCard.style.opacity = '1';
        noiseCard.style.pointerEvents = 'auto';
        document.querySelectorAll('#cameraCard button, #controlsCard button, #servoSlider').forEach(el => {
            el.disabled = false;
        });
    } else {
        disabledMessage.style.display = 'block';
        controlsCard.style.opacity = '0.6';
        controlsCard.style.pointerEvents = 'none';
        cameraCard.style.opacity = '0.6';
        cameraCard.style.pointerEvents = 'none';
        noiseCard.style.opacity = '0.6';
        noiseCard.style.pointerEvents = 'none';
        document.querySelectorAll('#cameraCard button, #controlsCard button, #servoSlider').forEach(el => {
            el.disabled = true;
        });
    }
}

zoneSelect.addEventListener('change', function() {
    selectedZoneId = this.value;
    console.log('Zone selected:', selectedZoneId); // Debug
    if (selectedZoneId) {
        const selectedOption = this.options[this.selectedIndex];
        const zoneName = selectedOption.getAttribute('data-location');
        currentZoneName.innerText = zoneName;
        selectedZoneInfo.style.display = 'block';
        // Enable controls immediately
        disabledMessage.style.display = 'none';
        controlsCard.style.opacity = '1';
        controlsCard.style.pointerEvents = 'auto';
        cameraCard.style.opacity = '1';
        cameraCard.style.pointerEvents = 'auto';
        noiseCard.style.opacity = '1';
        noiseCard.style.pointerEvents = 'auto';
        document.querySelectorAll('#cameraCard button, #controlsCard button, #servoSlider').forEach(el => {
            el.disabled = false;
        });
    } else {
        selectedZoneInfo.style.display = 'none';
        loudStart = 0;
        alertShown = false;
        // Disable controls
        disabledMessage.style.display = 'block';
        controlsCard.style.opacity = '0.6';
        controlsCard.style.pointerEvents = 'none';
        cameraCard.style.opacity = '0.6';
        cameraCard.style.pointerEvents = 'none';
        noiseCard.style.opacity = '0.6';
        noiseCard.style.pointerEvents = 'none';
        document.querySelectorAll('#cameraCard button, #controlsCard button, #servoSlider').forEach(el => {
            el.disabled = true;
        });
    }
});

// Initial state - check if there's already a selected zone
updateControlsState();

// Also enable controls if zone has a value on page load
window.addEventListener('load', function() {
    if (zoneSelect.value) {
        selectedZoneId = zoneSelect.value;
        const selectedOption = zoneSelect.options[zoneSelect.selectedIndex];
        const zoneName = selectedOption.getAttribute('data-location');
        currentZoneName.innerText = zoneName;
        selectedZoneInfo.style.display = 'block';
        updateControlsState();
    }
});

// Servo slider - use AbortController timeout
servoSlider.addEventListener("input", () => {
    const val = servoSlider.value;
    servoVal.innerText = val + "°";
    
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 10000);  // Increased to 10s for weak WiFi
    
    fetch(`command.php?servo=${val}`, { signal: controller.signal })
        .then(res => res.text())
        .then(data => statusEl.innerText = "Status: " + data)
        .catch(err => {
            if (err.name === 'AbortError') {
                statusEl.innerText = "Status: Timeout (weak WiFi)";
            } else {
                statusEl.innerText = "Status: Error";
            }
        })
        .finally(() => clearTimeout(timeoutId));
});

// Show camera stream
function showCamera(isAutomatic = false){
    console.log('showCamera called, isAutomatic:', isAutomatic);
    if(!isAutomatic) manualOpen = true;
    
    // Clear any pending auto-close timers when camera is opened
    if(alertTimer) clearTimeout(alertTimer);
    alertTimer = null;
    
    cameraContainer.innerHTML = "";
    cameraContainer.style.display = "block";
    
    // Show loading state
    cameraContainer.innerHTML = '<div style="color: #0fa47f; padding: 20px; text-align: center; font-weight: bold; height: 100%; display: flex; align-items: center; justify-content: center;">Loading camera...</div>';
    
    // Use iframe to display MJPEG stream directly from ESP32 (like admin dashboard)
    const iframe = document.createElement("iframe");
    iframe.src = "http://10.16.88.136/stream";
    iframe.style.width = "320px";
    iframe.style.height = "240px";
    iframe.style.border = "none";
    iframe.style.backgroundColor = "#000";
    iframe.onload = function() {
        console.log('Camera iframe loaded');
    };
    iframe.onerror = function(err) {
        console.error('Camera iframe error:', err);
        cameraContainer.innerHTML = '<div style="color: #ff6b6b; padding: 20px; text-align: center; font-weight: bold; height: 100%; display: flex; align-items: center; justify-content: center;">❌ Camera not available</div>';
    };
    
    // Replace loading with iframe
    setTimeout(() => {
        if (cameraContainer.style.display !== "none") {
            cameraContainer.innerHTML = "";
            cameraContainer.appendChild(iframe);
            console.log('Camera iframe appended to ESP32 stream');
        }
    }, 500);

    if(cameraTimer) clearTimeout(cameraTimer);
    if(isAutomatic){
        console.log('Auto camera - will close in 10 seconds');
        alertTimer = setTimeout(()=>{
            if(manualOpen) {
                console.log('Manual open, not closing');
                return;
            }
            console.log('Auto closing camera after 10 seconds');
            closeCamera();
        }, 10000);
    }
}

function closeCamera(){
    console.log('closeCamera called');
    manualOpen = false;
    if(cameraTimer) clearTimeout(cameraTimer);
    cameraTimer = null;
    if(alertTimer) clearTimeout(alertTimer);
    alertTimer = null;
    cameraContainer.style.display = "none";
    cameraContainer.innerHTML = "";
}

// Buzzer control with timeout
function toggleBuzzer(state) {
    const onBtn = document.getElementById('buzzerOnBtn');
    const offBtn = document.getElementById('buzzerOffBtn');
    const buzzerStatus = document.getElementById('buzzerStatus');

    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 10000);  // Increased to 10s for weak WiFi

    fetch(`buzzer_control.php?action=${state}`, { signal: controller.signal })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (state === 'on') {
                    onBtn.style.background = '#0fa47f';
                    onBtn.style.color = 'white';
                    offBtn.style.background = '#ccc';
                    offBtn.style.color = '#333';
                    buzzerStatus.innerText = 'Status: ON';
                } else {
                    offBtn.style.background = '#d9534f';
                    offBtn.style.color = 'white';
                    onBtn.style.background = '#ccc';
                    onBtn.style.color = '#333';
                    buzzerStatus.innerText = 'Status: OFF';
                }
            }
        })
        .catch(err => console.log('Buzzer control error:', err.message))
        .finally(() => clearTimeout(timeoutId));
}

// Poll sound every 1 second (reduced from 500ms) with proper timeout
function updateSound(){
    if (!selectedZoneId) {
        decibelBar.style.width = "0%";
        dBText.innerText = "Quiet";
        loudStart = 0;
        alertShown = false;
        return;
    }
    
    // Skip if still fetching (throttle)
    if (soundFetching) return;
    
    soundFetching = true;
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 3000);
    
    // Fetch from server-side sound detection (command.php)
    fetch("command.php?sound_check=1", { signal: controller.signal })
        .then(res => res.json())
        .then(data => {
            console.log('Sound data from server:', data);
            let soundLevel = Number(data.sound) || 0;
            // Sanitize impossible readings (e.g., 2000dB on sensor error)
            if (soundLevel < 0) {
                soundLevel = 0;
            } else if (soundLevel > 150) {
                // Cap extreme values to a max display of 100dB
                soundLevel = 100;
            }

            // Map 0-100 dB to 0-100% bar width
            const perc = Math.min(Math.max(soundLevel, 0), 100);
            decibelBar.style.width = perc + "%";

            // Update selected zone noise level on every reading
            if (selectedZoneId) {
                fetch('update_zone_noise.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        zone_id: selectedZoneId,
                        noise_level: soundLevel,
                        duration_seconds: Number(data.duration || 0)
                    })
                })
                .then(() => {
                    // Immediately refresh zones table for real-time UX
                    updateZoneTable();
                })
                .catch(() => {});
            }

            if(soundLevel > <?= $THRESHOLD ?>){
                dBText.innerText = "LOUD (" + soundLevel + "dB)";
                
                // Check if server detected 10+ seconds
                if(data.alert && !alertShown){
                    console.log('Server detected 10+ seconds loud noise - triggering alert');
                    alertShown = true;
                    
                    let zoneName = 'Unknown Zone';
                    const zoneNameEl = document.querySelector('option[value="' + selectedZoneId + '"]');
                    if(zoneNameEl) zoneName = zoneNameEl.textContent;
                    
                    // OPEN CAMERA IMMEDIATELY
                    showCamera();
                    
                    Swal.fire({
                        title: '⚠️ Loud Noise Detected!',
                        text: `Zone: ${zoneName}`,
                        icon: 'warning',
                        allowOutsideClick: false,
                        confirmButtonText: 'OK'
                    });
                    
                    // Auto-close camera after 10 seconds (only if not manually opened)
                    if(alertTimer) clearTimeout(alertTimer);
                    alertTimer = setTimeout(() => {
                        if(!manualOpen) {
                            closeCamera();
                            console.log('Auto-closed camera after 10 seconds');
                        }
                    }, 10000);
                    
                    // Log alert
                    if(selectedZoneId) {
                        fetch('log_zone_alert.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({
                                zone_id: selectedZoneId,
                                noise_level: soundLevel
                            })
                        }).catch(() => {});
                    }
                    
                    // Send SMS alert
                    fetch('send_sms_alert_new.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            message: `Loud noise detected in ${zoneName} at ${new Date().toLocaleString()}`,
                            noise_level: soundLevel,
                            zone_name: zoneName
                        })
                    }).catch(() => {});
                    
                    // Send Telegram alert
                    fetch('capture_and_send_telegram.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            zone_id: selectedZoneId,
                            noise_level: soundLevel,
                            zone_name: zoneName
                        })
                    }).catch(() => {});
                }
            } else {
                dBText.innerText = "Quiet";
                alertShown = false;
                
                if(!manualOpen) closeCamera();

                // Zone update already sent above with current reading
            }
        })
        .catch(err => {
            console.error("Sound fetch error:", err.message);
            if (err.name === 'AbortError') {
                dBText.innerText = "⚠️ Timeout";
            } else {
                dBText.innerText = "Error";
            }
            decibelBar.style.width = "0%";
        })
        .finally(() => {
            clearTimeout(timeoutId);
            soundFetching = false;
        });
}

setInterval(updateSound, 2000);  // 2 seconds - adjusted for slow WiFi (was 500ms)

// Update zone table every 5 seconds (reduced from 2s) with throttling
function updateZoneTable() {
    // Allow table updates even when camera is open
    if(tableUpdateFetching) return;
    
    tableUpdateFetching = true;
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 3000);
    
    fetch('get_zones_json.php', { signal: controller.signal })
        .then(res => {
            console.log('Zone fetch response:', res.status, res.statusText);
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}: ${res.statusText}`);
            }
            return res.json();
        })
        .then(zones => {
            console.log('Zones received:', zones);
            if (!Array.isArray(zones) || zones.length === 0) {
                // No zones - show message
                const tableDiv = document.getElementById('liveNoiseTable');
                if (tableDiv) {
                    tableDiv.innerHTML = '<p style="text-align: center; color: #666; padding: 20px;">No zones found. <a href="manage_zones.php" style="color: #0fa47f; font-weight: bold;">Add a zone</a></p>';
                }
                return;
            }
            
            const tableDiv = document.getElementById('liveNoiseTable');
            if (!tableDiv) return;
            
            // Check if table exists
            let tbody = tableDiv.querySelector('tbody');
            if (!tbody) {
                // Create table if it doesn't exist
                tableDiv.innerHTML = '<table><thead><tr><th>Location</th><th>Status</th></tr></thead><tbody></tbody></table>';
                tbody = tableDiv.querySelector('tbody');
            }
            
            tbody.innerHTML = '';
            zones.forEach(zone => {
                const row = document.createElement('tr');
                const color = zone.color || (zone.status === 'Loud' ? 'red' : 'green');
                const isSelected = selectedZoneId && selectedZoneId == zone.id;
                const bgColor = isSelected ? 'rgba(0, 102, 204, 0.1)' : 'transparent';
                const fontWeight = isSelected ? 'bold' : 'normal';
                
                row.style.backgroundColor = bgColor;
                row.innerHTML = `
                    <td style="font-weight: ${fontWeight};">${zone.location} ${isSelected ? '▶' : ''}</td>
                    <td style="color: ${color}; font-weight: bold;">${zone.status}</td>
                `;
                tbody.appendChild(row);
            });
        })
        .catch(err => {
            console.error('Zone table fetch error:', err);
            const tableDiv = document.getElementById('liveNoiseTable');
            if (tableDiv) {
                tableDiv.innerHTML = '<p style="color: red; text-align: center; padding: 20px;">Error loading zones: ' + err.message + '</p>';
            }
        })
        .finally(() => {
            clearTimeout(timeoutId);
            tableUpdateFetching = false;
        });
}

// Faster periodic refresh to keep UI snappy
setInterval(updateZoneTable, 2000);

// Mobile menu toggle
function toggleMenu() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// Logout confirmation
function confirmLogout() {
    Swal.fire({
        title: 'Logout?',
        text: 'Are you sure you want to logout?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#0fa47f',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Logout',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'index.php?logout=true';
        }
    });
    return false;
}

document.querySelectorAll('.sidebar-link').forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.remove('active');
        }
    });
});

document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    if (window.innerWidth <= 768 && 
        !sidebar.contains(event.target) && 
        !menuToggle.contains(event.target)) {
        sidebar.classList.remove('active');
    }
});
    </script>
</body>
</html>
