/**
 * Consolidated JavaScript for User and Admin Dashboards
 * Contains all functionality for servo control, camera, buzzer, sound monitoring, etc.
 */

// ============================================
// COMMON FUNCTIONS (Used by both dashboards)
// ============================================

// Mobile menu toggle
function toggleMenu() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.classList.toggle('active');
    }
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

// Close menu when clicking on a link
document.querySelectorAll('.sidebar-link').forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.remove('active');
            }
        }
    });
});

// Close menu when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    if (window.innerWidth <= 768 && sidebar && menuToggle &&
        !sidebar.contains(event.target) && 
        !menuToggle.contains(event.target)) {
        sidebar.classList.remove('active');
    }
});

// ============================================
// USER DASHBOARD SPECIFIC FUNCTIONS
// ============================================

// Zone-specific variables and UI setup
let servoSlider = document.getElementById("servoSlider");
let servoVal = document.getElementById("servoVal");
let statusEl = document.getElementById("status");
let cameraContainer = document.getElementById("cameraContainer");
let decibelBar = document.getElementById("decibelBar");
let dBText = document.getElementById("dBText");

// Only initialize if these elements exist (user dashboard)
if (servoSlider && servoVal && statusEl && cameraContainer && decibelBar && dBText) {
    let cameraTimer = null;
    let alertTimer = null;
    let loudStart = 0;
    let alertShown = false;
    let selectedZoneId = null;
    let manualOpen = false;
    let soundFetching = false;
    let tableUpdateFetching = false;
    let soundReadings = [];
    const SOUND_SAMPLE_SIZE = 5;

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

    // Zone selection change event
    if (zoneSelect) {
        zoneSelect.addEventListener('change', function() {
            selectedZoneId = this.value;
            console.log('Zone selected:', selectedZoneId);
            if (selectedZoneId) {
                const selectedOption = this.options[this.selectedIndex];
                const zoneName = selectedOption.getAttribute('data-location');
                if (currentZoneName) currentZoneName.innerText = zoneName;
                if (selectedZoneInfo) selectedZoneInfo.style.display = 'block';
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
                if (selectedZoneInfo) selectedZoneInfo.style.display = 'none';
                loudStart = 0;
                alertShown = false;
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

        updateControlsState();
        window.addEventListener('load', function() {
            if (zoneSelect.value) {
                selectedZoneId = zoneSelect.value;
                const selectedOption = zoneSelect.options[zoneSelect.selectedIndex];
                const zoneName = selectedOption.getAttribute('data-location');
                if (currentZoneName) currentZoneName.innerText = zoneName;
                if (selectedZoneInfo) selectedZoneInfo.style.display = 'block';
                updateControlsState();
            }
        });
    }

    // Servo slider control
    if (servoSlider) {
        servoSlider.addEventListener("input", () => {
            const val = servoSlider.value;
            if (servoVal) servoVal.innerText = val + "°";
            
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 10000);
            
            fetch(`command.php?servo=${val}`, { signal: controller.signal })
                .then(res => res.text())
                .then(data => {
                    if (statusEl) statusEl.innerText = "Status: " + data;
                })
                .catch(err => {
                    if (statusEl) {
                        if (err.name === 'AbortError') {
                            statusEl.innerText = "Status: Timeout (weak WiFi)";
                        } else {
                            statusEl.innerText = "Status: Error";
                        }
                    }
                })
                .finally(() => clearTimeout(timeoutId));
        });
    }

    // Show camera stream (auto-triggered + manual)
    window.showCamera = function(isAutomatic = false) {
        console.log('showCamera called, isAutomatic:', isAutomatic);
        if (!isAutomatic) manualOpen = true;
        
        // Clear any pending auto-close timers when camera is opened
        if (alertTimer) clearTimeout(alertTimer);
        alertTimer = null;
        
        cameraContainer.innerHTML = "";
        cameraContainer.style.display = "block";
        
        // Use PHP proxy to avoid CORS issues
        const iframe = document.createElement("iframe");
        iframe.src = "camera_stream.php?t=" + Date.now();  // Add timestamp to prevent caching
        iframe.style.width = "320px";
        iframe.style.height = "240px";
        iframe.style.border = "none";
        iframe.style.backgroundColor = "#000";
        iframe.style.display = "block";
        iframe.setAttribute('sandbox', '');
        iframe.onerror = function(err) {
            console.error('Camera stream error:', err);
            cameraContainer.innerHTML = '<div style="color: #ff6b6b; padding: 20px; text-align: center; font-weight: bold; height: 100%; display: flex; align-items: center; justify-content: center;">❌ Stream unavailable</div>';
        };
        
        cameraContainer.appendChild(iframe);
        console.log('Camera stream iframe created with proxy');

        if (cameraTimer) clearTimeout(cameraTimer);
        if (isAutomatic) {
            console.log('Auto camera - will close in 10 seconds');
            alertTimer = setTimeout(() => {
                if (manualOpen) {
                    console.log('Manual open, not closing');
                    return;
                }
                console.log('Auto closing camera after 10 seconds');
                window.closeCamera();
            }, 10000);
        }
    };

    // Close camera
    window.closeCamera = function() {
        console.log('closeCamera called');
        manualOpen = false;
        if (cameraTimer) clearTimeout(cameraTimer);
        cameraTimer = null;
        if (alertTimer) clearTimeout(alertTimer);
        alertTimer = null;
        cameraContainer.style.display = "none";
        cameraContainer.innerHTML = "";
    };

    // Buzzer control
    window.toggleBuzzer = function(state) {
        const onBtn = document.getElementById('buzzerOnBtn');
        const offBtn = document.getElementById('buzzerOffBtn');
        const buzzerStatus = document.getElementById('buzzerStatus');

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 10000);

        fetch(`buzzer_control.php?action=${state}`, { signal: controller.signal })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (state === 'on') {
                        if (onBtn) onBtn.style.background = '#0fa47f';
                        if (onBtn) onBtn.style.color = 'white';
                        if (offBtn) offBtn.style.background = '#ccc';
                        if (offBtn) offBtn.style.color = '#333';
                        if (buzzerStatus) buzzerStatus.innerText = 'Status: ON';
                    } else {
                        if (offBtn) offBtn.style.background = '#d9534f';
                        if (offBtn) offBtn.style.color = 'white';
                        if (onBtn) onBtn.style.background = '#ccc';
                        if (onBtn) onBtn.style.color = '#333';
                        if (buzzerStatus) buzzerStatus.innerText = 'Status: OFF';
                    }
                }
            })
            .catch(err => console.log('Buzzer control error:', err.message))
            .finally(() => clearTimeout(timeoutId));
    };

    // Sound monitoring (handles 10+ second detection)
    window.updateSound = function() {
        if (soundFetching) return;
        
        soundFetching = true;
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 3000);
        
        // Fetch from server-side sound detection (command.php)
        // Works even without zone selected for real-time monitoring
        fetch("command.php?sound_check=1", { signal: controller.signal })
            .then(res => res.json())
            .then(data => {
                console.log('Sound data from server:', data);
                const soundLevel = data.sound || 0;
                
                // Update decibel bar (always show, even without zone selected)
                if (decibelBar) {
                    decibelBar.style.width = Math.min(soundLevel / 20, 100) + "%";
                }

                if (soundLevel > 75) {
                    if (dBText) dBText.innerText = "LOUD (" + soundLevel + "dB) " + (data.duration || 0) + "s";
                    
                    // Check if server detected 10+ seconds
                    if (data.alert && !alertShown) {
                        console.log('Server detected 10+ seconds loud noise - triggering alert');
                        alertShown = true;
                        
                        let zoneName = 'Unknown Zone';
                        if (selectedZoneId) {
                            const zoneNameEl = document.querySelector('option[value="' + selectedZoneId + '"]');
                            if (zoneNameEl) zoneName = zoneNameEl.textContent;
                        }
                        
                        // OPEN CAMERA IMMEDIATELY
                        if (selectedZoneId) window.showCamera(true);
                        
                        // Show alert popup
                        Swal.fire({
                            title: '⚠️ Loud Noise Detected!',
                            text: `Zone: ${zoneName}\nDuration: ${data.duration}s\nLevel: ${soundLevel}dB`,
                            icon: 'warning',
                            allowOutsideClick: false,
                            confirmButtonText: 'OK'
                        });
                        
                        // Only log and send alerts if zone is selected
                        if (selectedZoneId) {
                            // Log the alert
                            fetch('log_zone_alert.php', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/json'},
                                body: JSON.stringify({
                                    zone_id: selectedZoneId,
                                    noise_level: soundLevel
                                })
                            }).catch(() => {});
                            
                            // Send SMS alert
                            fetch('send_sms_alert_new.php', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/json'},
                                body: JSON.stringify({
                                    message: 'Loud noise detected',
                                    noise_level: soundLevel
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
                    }
                } else {
                    if (dBText) dBText.innerText = "Quiet (" + soundLevel + "dB)";
                    alertShown = false;
                    
                    // Auto-close camera if not manually opened
                    if (!manualOpen) window.closeCamera();
                }
            })
            .catch(err => {
                console.error("Sound fetch error:", err.message);
                if (dBText) {
                    if (err.name === 'AbortError') {
                        dBText.innerText = "⚠️ Timeout";
                    } else {
                        dBText.innerText = "Error";
                    }
                }
                if (decibelBar) decibelBar.style.width = "0%";
            })
            .finally(() => {
                clearTimeout(timeoutId);
                soundFetching = false;
            });
    };

    // Update zone table
    window.updateZoneTable = function() {
        if (manualOpen || tableUpdateFetching) return;
        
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
                    const tableDiv = document.getElementById('liveNoiseTable');
                    if (tableDiv) {
                        tableDiv.innerHTML = '<p style="text-align: center; color: #666; padding: 20px;">No zones found. <a href="manage_zones.php" style="color: #0fa47f; font-weight: bold;">Add a zone</a></p>';
                    }
                    return;
                }
                
                const tableDiv = document.getElementById('liveNoiseTable');
                if (!tableDiv) return;
                
                let tbody = tableDiv.querySelector('tbody');
                if (!tbody) {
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
    };

    // Check ESP32 noise status for 10+ second alert
    // Start intervals for user dashboard
    // Reduced polling: 5s for sound, 15s for zones to reduce server load and lag
    setInterval(window.updateSound, 5000);
    setInterval(window.updateZoneTable, 15000);
}
