#include "esp_camera.h"
#include <WiFi.h>
#include <WebServer.h>
#include <ESP32Servo.h>

// ---------- CONFIG ----------
#define SOUND_PIN 12         // KY-038 DO
#define LED_PIN 4            // Onboard LED
#define SERVO_PIN 13
#define BUZZER_PIN 14        // Buzzer pin

Servo myServo;
WebServer server(80);

bool manualCamera = false;
bool noiseCamera = false;
bool buzzerEnabled = true;  // Buzzer on/off state
unsigned long cameraStart = 0;
unsigned long manualCameraStart = 0;
unsigned long noiseStartTime = 0;
bool noiseAlertSent = false;

// ---------- CAMERA PINS (AI Thinker) ----------
#define PWDN_GPIO_NUM     32
#define RESET_GPIO_NUM    -1
#define XCLK_GPIO_NUM      0
#define SIOD_GPIO_NUM     26
#define SIOC_GPIO_NUM     27
#define Y9_GPIO_NUM       35
#define Y8_GPIO_NUM       34
#define Y7_GPIO_NUM       39
#define Y6_GPIO_NUM       36
#define Y5_GPIO_NUM       21
#define Y4_GPIO_NUM       19
#define Y3_GPIO_NUM       18
#define Y2_GPIO_NUM        5
#define VSYNC_GPIO_NUM    25
#define HREF_GPIO_NUM     23
#define PCLK_GPIO_NUM     22

// ---------- CAMERA STREAM (CONTINUOUS CCTV MODE) ----------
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

// ---------- SOUND SENSOR ----------
void handleSound() {
  int val = digitalRead(SOUND_PIN);
  digitalWrite(LED_PIN, val == LOW ? HIGH : LOW);
  
  // Trigger buzzer if enabled and noise detected
  if(val == LOW && buzzerEnabled) {
    digitalWrite(BUZZER_PIN, HIGH);
    delay(100);
    digitalWrite(BUZZER_PIN, LOW);
  }
  
  server.send(200, "text/plain", String(val == LOW ? 2000 : 0)); // simulated analog for UI bar
}

// ---------- SERVO ----------
void handleServo() {
  if(!server.hasArg("pos")) { 
    server.send(400, "text/plain", "Missing pos"); 
    return; 
  }
  int pos = constrain(server.arg("pos").toInt(), 0, 180);
  myServo.write(pos);
  server.send(200, "text/plain", "Servo moved to " + String(pos) + "°");
}

// ---------- MANUAL CAMERA ACTIVATION (kept for compatibility) ----------
void handleManualCamera() {
  if(!manualCamera) {
    manualCamera = true;
    manualCameraStart = millis();
    server.send(200, "text/plain", "Camera ON");
  } else {
    manualCamera = false;
    server.send(200, "text/plain", "Camera OFF");
  }
}

// ---------- BUZZER CONTROL ----------
void handleBuzzer() {
  if(!server.hasArg("state")) { 
    server.send(400, "text/plain", "Missing state"); 
    return; 
  }
  
  String state = server.arg("state");
  buzzerEnabled = (state == "on");
  
  server.send(200, "text/plain", buzzerEnabled ? "Buzzer ON" : "Buzzer OFF");
}

// ---------- NOISE ALERT STATUS ----------
void handleNoiseStatus() {
  // Returns whether 10+ seconds of noise detected
  if(noiseCamera && (millis() - noiseStartTime >= 10000)) {
    server.send(200, "text/plain", "alert");
  } else {
    server.send(200, "text/plain", "quiet");
  }
}

// ---------- ROOT ----------
void handleRoot() {
  server.send(200, "text/plain", "ESP32-CAM Ready");
}

// ---------- START SERVER ----------
void startServer() {
  server.on("/", handleRoot);
  server.on("/stream", handleStream);
  server.on("/sound", handleSound);
  server.on("/servo", handleServo);
  server.on("/manual", handleManualCamera);
  server.on("/buzzer", handleBuzzer);
  server.on("/noise_status", handleNoiseStatus);
  server.begin();
}

// ---------- SETUP ----------
void setup() {
  Serial.begin(115200);
  delay(1000);

  pinMode(SOUND_PIN, INPUT);
  pinMode(LED_PIN, OUTPUT);
  pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(LED_PIN, LOW);
  digitalWrite(BUZZER_PIN, LOW);

  myServo.attach(SERVO_PIN);
  myServo.write(90);

  // Camera configuration
  camera_config_t config;
  config.ledc_channel = LEDC_CHANNEL_0;
  config.ledc_timer = LEDC_TIMER_0;
  config.pin_d0 = Y2_GPIO_NUM;
  config.pin_d1 = Y3_GPIO_NUM;
  config.pin_d2 = Y4_GPIO_NUM;
  config.pin_d3 = Y5_GPIO_NUM;
  config.pin_d4 = Y6_GPIO_NUM;
  config.pin_d5 = Y7_GPIO_NUM;
  config.pin_d6 = Y8_GPIO_NUM;
  config.pin_d7 = Y9_GPIO_NUM;
  config.pin_xclk = XCLK_GPIO_NUM;
  config.pin_pclk = PCLK_GPIO_NUM;
  config.pin_vsync = VSYNC_GPIO_NUM;
  config.pin_href = HREF_GPIO_NUM;
  config.pin_sscb_sda = SIOD_GPIO_NUM;
  config.pin_sscb_scl = SIOC_GPIO_NUM;
  config.pin_pwdn = PWDN_GPIO_NUM;
  config.pin_reset = RESET_GPIO_NUM;
  config.xclk_freq_hz = 20000000;
  config.pixel_format = PIXFORMAT_JPEG;
  config.frame_size = FRAMESIZE_QVGA;
  config.jpeg_quality = 12;
  config.fb_count = 1;
  config.fb_location = CAMERA_FB_IN_PSRAM;
  config.grab_mode = CAMERA_GRAB_WHEN_EMPTY;

  if(esp_camera_init(&config) != ESP_OK) { 
    Serial.println("Camera init failed"); 
    return; 
  }

  // Mirror camera horizontally
  sensor_t * s = esp_camera_sensor_get();
  if(s) {
    s->set_hmirror(s, 1);  // 1 = horizontal mirror enabled
    s->set_vflip(s, 1);    // 0 = no vertical flip
    s->set_brightness(s, 1);
    s->set_contrast(s, 0);
    s->set_saturation(s, 0);
  }

  WiFi.begin("PLDTHOMEFIBRuqsPi", "PLDTWIFIhbL7D");
  Serial.print("Connecting to WiFi");
  int attempts = 0;
  while(WiFi.status() != WL_CONNECTED && attempts < 20) { 
    delay(500); 
    Serial.print(".");
    attempts++;
  }
  
  if(WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi connected!");
    Serial.print("IP: "); 
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("\nWiFi connection failed!");
  }

  startServer();
  Serial.println("Web server started");
}

// ---------- LOOP ----------
void loop() {
  server.handleClient();

  // Check for sustained noise (10+ seconds)
  int val = digitalRead(SOUND_PIN);
  
  if(val == LOW) {
    // Noise detected
    if(noiseStartTime == 0) {
      noiseStartTime = millis();
      noiseAlertSent = false;
    }
    
    unsigned long noiseDuration = millis() - noiseStartTime;
    
    // If 10+ seconds of noise, trigger alert state
    if(noiseDuration >= 10000 && !noiseAlertSent) {
      noiseCamera = true;
      noiseAlertSent = true;
      Serial.println("10+ seconds noise - Alert triggered!");
    }
  } else {
    // No noise - reset
    noiseStartTime = 0;
    noiseAlertSent = false;
    if(noiseCamera && !manualCamera) {
      noiseCamera = false;
    }
  }
}
