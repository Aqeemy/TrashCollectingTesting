/* ============================================================
   Trash Point Reward System — ESP32 D1 R32 firmware
   Jabatan Kejuruteraan Elektrik, Politeknik Kota Kinabalu
   ============================================================

   What this does:
   1. Connects to WiFi.
   2. Waits for an RFID card tap (RC522 reader).
   3. Reads trash weight from a load cell via HX711.
      -> If you haven't soldered the HX711 yet, set USE_HX711 to 0
         below. It will send a fake test weight instead, so you can
         still test the full website flow right now.
   4. Sends {uid, weight_grams} to your PHP server (api/scan.php).
   5. Prints the server's response (name, points earned, total points)
      to the Serial Monitor.

   ---------------- WIRING (ESP32 D1 R32) ----------------
   RC522 RFID reader:
     SDA/SS  -> GPIO5
     SCK     -> GPIO18
     MOSI    -> GPIO23
     MISO    -> GPIO19
     RST     -> GPIO22
     3.3V    -> 3.3V   (RC522 is NOT 5V tolerant)
     GND     -> GND

   HX711 + load cell (when you solder it):
     DT (DOUT) -> GPIO16
     SCK       -> GPIO4
     VCC       -> 3.3V or 5V (check your HX711 board)
     GND       -> GND

   ---------------- LIBRARIES TO INSTALL (Arduino IDE Library Manager) ----------------
   - "MFRC522" by GithubCommunity
   - "HX711" by Bogdan Necula (only needed once USE_HX711 = 1)
   - ESP32 board support ("esp32" by Espressif) installed via Boards Manager
   ============================================================ */

#include <SPI.h>
#include <MFRC522.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>

#define USE_HX711 0   // set to 1 once your HX711 is soldered and wired

#if USE_HX711
  #include <HX711.h>
#endif

// ---------------- CONFIG: EDIT THESE ----------------
const char* WIFI_SSID     = "YOUR_WIFI_NAME";
const char* WIFI_PASSWORD = "YOUR_WIFI_PASSWORD";

// LOCAL (XAMPP on a laptop, same WiFi network):
//   "http://192.168.1.50/trash-reward-system/api/scan.php"
// ONLINE (hosted on the internet, e.g. Hostinger/InfinityFree/ngrok — usually HTTPS):
//   "https://yourdomain.com/trash-reward-system/api/scan.php"
// The code below auto-detects http:// vs https:// from this URL, so you
// only need to change this one line when you move from local to online.
const char* SERVER_URL = "http://192.168.1.50/trash-reward-system/api/scan.php";

// ---------------- RFID pins ----------------
#define RFID_SS_PIN  5
#define RFID_RST_PIN 22
MFRC522 rfid(RFID_SS_PIN, RFID_RST_PIN);

// ---------------- HX711 pins ----------------
#define HX711_DT_PIN  16
#define HX711_SCK_PIN 4

#if USE_HX711
HX711 scale;
// Calibrate this: put a known weight on the scale, read the raw value,
// then set CALIBRATION_FACTOR = raw_reading / known_weight_in_grams
float CALIBRATION_FACTOR = 195.33;
#endif

unsigned long lastScanTime = 0;
const unsigned long SCAN_COOLDOWN_MS = 3000; // avoid double-reads of same tap

void setup() {
  Serial.begin(115200);
  delay(300);

  SPI.begin();
  rfid.PCD_Init();
  Serial.println("RFID reader ready.");

#if USE_HX711
  scale.begin(HX711_DT_PIN, HX711_SCK_PIN);
  scale.set_scale(CALIBRATION_FACTOR);
  scale.tare(); // reset to 0 with no load
  Serial.println("HX711 load cell ready.");
#else
  Serial.println("HX711 disabled (USE_HX711=0) — using a simulated test weight.");
#endif

  connectWiFi();
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    connectWiFi();
  }

  if (!rfid.PICC_IsNewCardPresent() || !rfid.PICC_ReadCardSerial()) {
    return;
  }

  if (millis() - lastScanTime < SCAN_COOLDOWN_MS) {
    rfid.PICC_HaltA();
    return;
  }
  lastScanTime = millis();

  String uid = readUidAsHex();
  Serial.println("----------------------------------------");
  Serial.print("Card tapped. UID: ");
  Serial.println(uid);

  float weightGrams = readWeightGrams();
  Serial.print("Weight: ");
  Serial.print(weightGrams);
  Serial.println(" g");

  sendScanToServer(uid, weightGrams);

  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();
}

// Reads the RFID UID and formats it as an uppercase hex string, e.g. "A1B2C3D4"
String readUidAsHex() {
  String uid = "";
  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) uid += "0";
    uid += String(rfid.uid.uidByte[i], HEX);
  }
  uid.toUpperCase();
  return uid;
}

// Returns trash weight in grams. Uses HX711 if enabled, otherwise a
// simulated value so you can test the full system before soldering.
float readWeightGrams() {
#if USE_HX711
  if (scale.is_ready()) {
    float grams = scale.get_units(10); // average of 10 readings
    if (grams < 0) grams = 0;
    return grams;
  } else {
    Serial.println("HX711 not responding, sending 0g.");
    return 0;
  }
#else
  // Simulated weight for prototype testing (random-ish 50-300g each scan)
  float simulated = 50 + (millis() % 250);
  return simulated;
#endif
}

void connectWiFi() {
  Serial.print("Connecting to WiFi: ");
  Serial.println(WIFI_SSID);

  // Fully reset the WiFi radio state before reconnecting.
  // Without this, the ESP32 can throw "sta is connecting, cannot set config"
  // and get stuck if a previous connection attempt didn't clear properly.
  WiFi.disconnect(true, true);
  delay(200);
  WiFi.mode(WIFI_STA);
  delay(100);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 30) {
    delay(500);
    Serial.print(".");
    attempts++;
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println();
    Serial.print("WiFi connected. IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println();
    Serial.println("WiFi connection failed. Will retry in loop().");
  }
}

void sendScanToServer(String uid, float weightGrams) {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("No WiFi — cannot send scan to server.");
    return;
  }

  HTTPClient http;
  String url = String(SERVER_URL);
  String postData = "uid=" + uid + "&weight_grams=" + String(weightGrams, 1);
  int httpCode;

  WiFiClientSecure secureClient; // only used if url is https://
  secureClient.setInsecure();    // skip certificate validation (fine for a prototype)

  if (url.startsWith("https://")) {
    http.begin(secureClient, url);
  } else {
    http.begin(url);
  }
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");
  http.addHeader("ngrok-skip-browser-warning", "true"); // bypass ngrok free-tier interstitial
  httpCode = http.POST(postData);

  if (httpCode > 0) {
    String response = http.getString();
    Serial.print("Server response (");
    Serial.print(httpCode);
    Serial.print("): ");
    Serial.println(response);

    if (response.indexOf("\"status\":\"unregistered\"") >= 0) {
      Serial.println(">> Card not registered yet. Please register it on the website.");
    } else if (response.indexOf("\"status\":\"success\"") >= 0) {
      Serial.println(">> Points awarded! Check the response above for details.");
    }
  } else {
    Serial.print("HTTP request failed, error: ");
    Serial.println(http.errorToString(httpCode));
  }

  http.end();
}
