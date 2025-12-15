// ========== REPLACE YOUR handleStream() WITH THIS ==========

void handleStream() {
  // Always allow streaming - continuous CCTV mode
  camera_fb_t * fb = NULL;
  char buf[64];
  const char* stream_boundary = "\r\n--frame\r\n";
  const char* stream_part = "Content-Type: image/jpeg\r\nContent-Length: %u\r\n\r\n";

  server.sendContent("HTTP/1.1 200 OK\r\nContent-Type: multipart/x-mixed-replace; boundary=frame\r\n\r\n");

  while(server.client().connected()) {
    fb = esp_camera_fb_get();
    if(!fb) {
      delay(10);
      continue;
    }

    server.sendContent(stream_boundary);
    snprintf(buf, sizeof(buf), stream_part, fb->len);
    server.sendContent(buf);
    server.client().write(fb->buf, fb->len);
    esp_camera_fb_return(fb);
    
    delay(10);
  }
}

// ========== OPTIONAL: ADD THIS FOR FUTURE CAMERA CONTROL ==========
// If you want to keep manual on/off in the future, add this endpoint:

void handleCameraControl() {
  if(!server.hasArg("action")) { 
    server.send(400, "text/plain", "Missing action"); 
    return; 
  }
  
  String action = server.arg("action");
  if(action == "on") {
    manualCamera = true;
    server.send(200, "text/plain", "Camera activated");
  } else if(action == "off") {
    manualCamera = false;
    server.send(200, "text/plain", "Camera deactivated");
  } else {
    server.send(400, "text/plain", "Invalid action");
  }
}

// Add this line in startServer():
// server.on("/camera", handleCameraControl);
