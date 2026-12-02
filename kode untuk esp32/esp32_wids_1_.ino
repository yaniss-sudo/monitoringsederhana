#include <WiFi.h>
#include <HTTPClient.h>
#include "esp_wifi.h"
#include "ping/ping_sock.h"
#include "lwip/inet.h"

const char* WIFI_SSID = "5G";
const char* WIFI_PASS = "ISI_PASSWORD_WIFI";   // jangan commit/bagikan password asli
const char* LARAVEL_API_URL = "http://10.20.136.146:8000/api/wifi-sensing";
// Token node dari dasbor (menu Nodes) atau: php artisan wids:node-create "Node Lab"
// Satu token per ESP32. Ganti token ini bila bocor (menu Nodes > Ganti token).
const char* NODE_TOKEN = "ISI_TOKEN_NODE";

// --- VARIABEL CSI ---
const int MAX_SUBCARRIERS = 192;
float baseline_amp[MAX_SUBCARRIERS] = {0};
bool baseline_ready = false;
uint8_t ap_bssid[6] = {0};
bool ap_bssid_locked = false;

volatile float motion_score = 0.0f;
volatile uint32_t packet_count = 0;

// --- VARIABEL SPEED & LINK QUALITY ---
volatile uint32_t ping_sent = 0;
volatile uint32_t ping_recv = 0;
volatile float last_gw_rtt = 0.0f;
float last_upload_kbps = 0.0f;

// --- VARIABEL WIDS SNIFFER ---
volatile uint32_t deauth_count = 0;
volatile uint32_t beacon_count = 0;
volatile uint32_t probe_count  = 0;
volatile uint32_t rogue_ap_hits = 0;

volatile uint8_t last_attacker_mac[6] = {0};
volatile bool has_attacker = false;

volatile uint8_t rogue_mac[6] = {0};
volatile bool has_rogue = false;

// Callback Ping Gateway (Mengukur RTT ms & Packet Loss %)
void on_ping_success(esp_ping_handle_t hdl, void *args) {
  uint32_t elapsed_ms = 0;
  esp_ping_get_profile(hdl, ESP_PING_PROF_TIMEGAP, &elapsed_ms, sizeof(elapsed_ms));
  ping_sent++;
  ping_recv++;
  last_gw_rtt = (float)elapsed_ms;
}

void on_ping_timeout(esp_ping_handle_t hdl, void *args) {
  ping_sent++;
}

// Callback Sniffer 802.11 Management Frames
void IRAM_ATTR wifi_sniffer_cb(void* buf, wifi_promiscuous_pkt_type_t type) {
  if (type != WIFI_PKT_MGMT || !buf) return;

  const wifi_promiscuous_pkt_t* ppkt = (wifi_promiscuous_pkt_t*)buf;
  const uint8_t* frame = ppkt->payload;
  int len = ppkt->rx_ctrl.sig_len;
  if (len < 24) return;

  uint8_t subtype = frame[0] & 0xFC;

  // 1. Deauthentication (0xC0) & Disassociation (0xA0)
  if (subtype == 0xC0 || subtype == 0xA0) {
    deauth_count++;
    for (int i = 0; i < 6; i++) last_attacker_mac[i] = frame[10 + i];
    has_attacker = true;
  }
  // 2. Probe Request (0x40) -> Recon / Network Scanning
  else if (subtype == 0x40) {
    probe_count++;
    for (int i = 0; i < 6; i++) last_attacker_mac[i] = frame[10 + i];
    has_attacker = true;
  }
  // 3. Beacon Frame (0x80) -> Beacon Flood & Evil Twin SSID Check
  else if (subtype == 0x80) {
    beacon_count++;

    // Cek Tagged Parameter SSID (mulai byte ke-36 setelah 24B MAC header + 12B fixed params)
    if (ap_bssid_locked && len > 38 && frame[36] == 0) {
      uint8_t ssid_len = frame[37];
      if (ssid_len > 0 && ssid_len <= 32 && (38 + ssid_len) <= len) {
        char rx_ssid[33];
        memcpy(rx_ssid, &frame[38], ssid_len);
        rx_ssid[ssid_len] = '\0';

        // Jika SSID sama dengan target ("5G"), tetapi BSSID pemancar berbeda -> Evil Twin!
        if (strcmp(rx_ssid, WIFI_SSID) == 0 && memcmp(&frame[10], ap_bssid, 6) != 0) {
          rogue_ap_hits++;
          for (int i = 0; i < 6; i++) rogue_mac[i] = frame[10 + i];
          has_rogue = true;
        }
      }
    }
  }
}

void wifi_csi_cb(void *ctx, wifi_csi_info_t *info) {
  if (!info || !info->buf || info->len <= 0) return;

  int total_subcarriers = info->len / 2;
  if (total_subcarriers > MAX_SUBCARRIERS) total_subcarriers = MAX_SUBCARRIERS;

  int start_idx = 6;
  int end_idx = total_subcarriers - 6;
  if (end_idx <= start_idx) return;

  float total_diff = 0.0f;
  int valid_count = 0;

  for (int k = start_idx; k < end_idx; k++) {
    float imag = (float)info->buf[2 * k];
    float real = (float)info->buf[2 * k + 1];
    float amp = sqrtf(real * real + imag * imag);

    if (!baseline_ready) {
      baseline_amp[k] = amp;
    } else {
      total_diff += fabsf(amp - baseline_amp[k]);
      baseline_amp[k] = 0.995f * baseline_amp[k] + 0.005f * amp;
    }
    valid_count++;
  }

  if (!baseline_ready) {
    baseline_ready = true;
    return;
  }

  if (valid_count > 0) {
    float mean_diff = total_diff / valid_count;
    motion_score = 0.65f * motion_score + 0.35f * mean_diff;
    packet_count++;
  }
}

void setup_radio_monitors() {
  esp_wifi_set_promiscuous(true);

  wifi_promiscuous_filter_t filt = {};
  filt.filter_mask = WIFI_PROMIS_FILTER_MASK_MGMT;
  esp_wifi_set_promiscuous_filter(&filt);
  esp_wifi_set_promiscuous_rx_cb(&wifi_sniffer_cb);

  wifi_csi_config_t csi_config = {};
  csi_config.lltf_en = true;
  csi_config.htltf_en = true;
  csi_config.stbc_htltf2_en = true;
  csi_config.ltf_merge_en = true;
  csi_config.channel_filter_en = true;
  csi_config.manu_scale = false;
  csi_config.shift = false;

  ESP_ERROR_CHECK(esp_wifi_set_csi_config(&csi_config));
  ESP_ERROR_CHECK(esp_wifi_set_csi_rx_cb(&wifi_csi_cb, NULL));
  ESP_ERROR_CHECK(esp_wifi_set_csi(true));
}

void setup_ping_gateway() {
  IPAddress gw = WiFi.gatewayIP();
  ip_addr_t target_addr;
  IP_ADDR4(&target_addr, gw[0], gw[1], gw[2], gw[3]);

  esp_ping_config_t ping_config = ESP_PING_DEFAULT_CONFIG();
  ping_config.target_addr = target_addr;
  ping_config.count = ESP_PING_COUNT_INFINITE;
  ping_config.interval_ms = 25;
  ping_config.timeout_ms = 200;
  ping_config.task_stack_size = 4096;

  esp_ping_callbacks_t cbs = {};
  cbs.on_ping_success = on_ping_success;
  cbs.on_ping_timeout = on_ping_timeout;

  esp_ping_handle_t ping;
  esp_ping_new_session(&ping_config, &cbs, &ping);
  esp_ping_start(ping);
}

String formatMac(volatile uint8_t* mac, bool valid) {
  if (!valid) return "NONE";
  char buf[18];
  snprintf(buf, sizeof(buf), "%02X:%02X:%02X:%02X:%02X:%02X",
           mac[0], mac[1], mac[2], mac[3], mac[4], mac[5]);
  return String(buf);
}

// --- CEK SERVER TARGET (diatur dari dasbor: menu Servers) ---
// Berjalan di task terpisah agar loop CSI tidak terblokir. Daftar target diambil dari server
// tiap TARGET_REFRESH_MS; hasil cek dikirim bersama payload berikutnya.
const unsigned long TARGET_REFRESH_MS = 30000;
const unsigned long CHECK_INTERVAL_MS = 5000;
const int MAX_TARGETS = 8;
const int MAX_RESULTS = 16;

struct Target { int id; bool isPing; String host; int port; };
struct CheckResult { int id; bool ok; int ms; };

Target targets[MAX_TARGETS];
int target_count = 0;
CheckResult results[MAX_RESULTS];
int result_count = 0;
portMUX_TYPE check_mux = portMUX_INITIALIZER_UNLOCKED;
volatile bool ping1_done = false;
volatile bool ping1_ok = false;
volatile uint32_t ping1_ms = 0;

void on_ping1_success(esp_ping_handle_t hdl, void *args) {
  uint32_t ms = 0;
  esp_ping_get_profile(hdl, ESP_PING_PROF_TIMEGAP, &ms, sizeof(ms));
  ping1_ms = ms; ping1_ok = true;
}
void on_ping1_end(esp_ping_handle_t hdl, void *args) { ping1_done = true; }

bool check_ping_once(const String& host, int& ms) {
  IPAddress ip;
  if (!ip.fromString(host) && !WiFi.hostByName(host.c_str(), ip)) return false;
  ip_addr_t addr;
  IP_ADDR4(&addr, ip[0], ip[1], ip[2], ip[3]);
  esp_ping_config_t cfg = ESP_PING_DEFAULT_CONFIG();
  cfg.target_addr = addr;
  cfg.count = 1;
  cfg.timeout_ms = 1000;
  cfg.task_stack_size = 3072;
  esp_ping_callbacks_t cbs = {};
  cbs.on_ping_success = on_ping1_success;
  cbs.on_ping_end = on_ping1_end;
  ping1_done = false; ping1_ok = false; ping1_ms = 0;
  esp_ping_handle_t h;
  if (esp_ping_new_session(&cfg, &cbs, &h) != ESP_OK) return false;
  esp_ping_start(h);
  unsigned long t0 = millis();
  while (!ping1_done && millis() - t0 < 2000) vTaskDelay(pdMS_TO_TICKS(20));
  esp_ping_stop(h);
  esp_ping_delete_session(h);
  ms = (int)ping1_ms;
  return ping1_ok;
}

bool check_tcp_once(const String& host, int port, int& ms) {
  WiFiClient c;
  unsigned long t0 = millis();
  bool ok = c.connect(host.c_str(), port, 1500);
  ms = (int)(millis() - t0);
  c.stop();
  return ok;
}

void fetch_targets() {
  String url = String(LARAVEL_API_URL);
  url.replace("/wifi-sensing", "/node/targets");
  HTTPClient http;
  http.begin(url);
  http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
  http.setTimeout(3000);
  if (http.GET() != 200) { http.end(); return; }   // gagal: pakai daftar lama
  String body = http.getString();
  http.end();

  Target tmp[MAX_TARGETS];
  int n = 0, pos = 0;
  while (pos < (int)body.length() && n < MAX_TARGETS) {
    int eol = body.indexOf('\n', pos);
    if (eol < 0) eol = body.length();
    String line = body.substring(pos, eol);
    pos = eol + 1;
    int a = line.indexOf('|'), b = line.indexOf('|', a + 1), c = line.indexOf('|', b + 1);
    if (a < 1 || b < 0 || c < 0) continue;
    tmp[n].id = line.substring(0, a).toInt();
    tmp[n].isPing = (line.substring(a + 1, b) == "ping");
    tmp[n].host = line.substring(b + 1, c);
    tmp[n].port = line.substring(c + 1).toInt();
    n++;
  }
  portENTER_CRITICAL(&check_mux);
  for (int i = 0; i < n; i++) targets[i] = tmp[i];
  target_count = n;
  portEXIT_CRITICAL(&check_mux);
}

void check_task(void*) {
  unsigned long last_fetch = 0;
  bool fetched = false;
  for (;;) {
    if (WiFi.status() == WL_CONNECTED) {
      if (!fetched || millis() - last_fetch > TARGET_REFRESH_MS) {
        fetch_targets(); last_fetch = millis(); fetched = true;
      }
      for (int i = 0; i < target_count; i++) {
        Target t = targets[i];
        int ms = 0;
        bool ok = t.isPing ? check_ping_once(t.host, ms) : check_tcp_once(t.host, t.port, ms);
        portENTER_CRITICAL(&check_mux);
        if (result_count < MAX_RESULTS) results[result_count++] = {t.id, ok, ms};
        portEXIT_CRITICAL(&check_mux);
      }
    }
    vTaskDelay(pdMS_TO_TICKS(CHECK_INTERVAL_MS));
  }
}

// Ambil hasil cek yang tertunda sebagai potongan JSON: ,"checks":[{...}]  (kosong bila tidak ada)
String drain_checks_json() {
  CheckResult tmp[MAX_RESULTS];
  int n;
  portENTER_CRITICAL(&check_mux);
  n = result_count;
  for (int i = 0; i < n; i++) tmp[i] = results[i];
  result_count = 0;
  portEXIT_CRITICAL(&check_mux);
  if (n == 0) return "";
  String j = ",\"checks\":[";
  for (int i = 0; i < n; i++) {
    if (i) j += ",";
    j += "{\"id\":" + String(tmp[i].id) + ",\"ok\":" + (tmp[i].ok ? "true" : "false") + ",\"ms\":" + String(tmp[i].ms) + "}";
  }
  return j + "]";
}

void setup() {
  Serial.begin(115200);

  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.begin(WIFI_SSID, WIFI_PASS);

  Serial.print("Menghubungkan ke WiFi 5G");
  while (WiFi.status() != WL_CONNECTED) {
    delay(300);
    Serial.print(".");
  }

  if (WiFi.BSSID() != nullptr) {
    memcpy(ap_bssid, WiFi.BSSID(), 6);
    ap_bssid_locked = true;
  }

  Serial.println("\nTerhubung! IP ESP32: " + WiFi.localIP().toString());
  setup_radio_monitors();
  setup_ping_gateway();
  xTaskCreate(check_task, "check_task", 8192, NULL, 1, NULL);
}

void loop() {
  static bool calibrated = false;
  static unsigned long cal_start = millis();
  static float cal_sum = 0.0f;
  static int cal_samples = 0;
  static float threshold = 3.87f;

  static unsigned long last_send = 0;
  static uint32_t last_packets = 0;
  static uint32_t last_deauth  = 0;
  static uint32_t last_beacon  = 0;
  static uint32_t last_probe   = 0;
  static uint32_t last_rogue   = 0;
  static uint32_t last_p_sent  = 0;
  static uint32_t last_p_recv  = 0;

  if (!calibrated) {
    unsigned long elapsed = millis() - cal_start;
    if (elapsed < 5000) {
      if (elapsed > 1500 && packet_count > 10) {
        cal_sum += motion_score;
        cal_samples++;
      }
      delay(50);
      return;
    } else {
      float noise_floor = (cal_samples > 0) ? (cal_sum / cal_samples) : 1.5f;
      threshold = (noise_floor * 1.6f) + 1.2f;
      calibrated = true;
      Serial.println("Kalibrasi selesai! Threshold: " + String(threshold));
    }
  }

  if (millis() - last_send >= 500) {
    unsigned long dt = millis() - last_send;
    float sec = dt / 1000.0f;

    uint32_t cur_packets = packet_count;
    uint32_t cur_deauth  = deauth_count;
    uint32_t cur_beacon  = beacon_count;
    uint32_t cur_probe   = probe_count;
    uint32_t cur_rogue   = rogue_ap_hits;
    uint32_t cur_p_sent  = ping_sent;
    uint32_t cur_p_recv  = ping_recv;

    int pps        = (int)((cur_packets - last_packets) / sec);
    int deauth_pps = (int)((cur_deauth - last_deauth) / sec);
    int beacon_pps = (int)((cur_beacon - last_beacon) / sec);
    int probe_pps  = (int)((cur_probe - last_probe) / sec);
    int rogue_diff = (int)(cur_rogue - last_rogue);

    uint32_t d_sent = cur_p_sent - last_p_sent;
    uint32_t d_recv = cur_p_recv - last_p_recv;
    float loss_pct = (d_sent > 0) ? (((float)(d_sent - d_recv) / d_sent) * 100.0f) : 0.0f;
    if (loss_pct < 0) loss_pct = 0;

    last_packets = cur_packets;
    last_deauth  = cur_deauth;
    last_beacon  = cur_beacon;
    last_probe   = cur_probe;
    last_rogue   = cur_rogue;
    last_p_sent  = cur_p_sent;
    last_p_recv  = cur_p_recv;
    last_send    = millis();

    float current_motion = motion_score;
    bool detected = (current_motion > threshold);

    if (WiFi.status() == WL_CONNECTED) {
      HTTPClient http;
      http.begin(LARAVEL_API_URL);
      http.addHeader("Content-Type", "application/json");
      http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
      http.addHeader("Connection", "close");
      http.setTimeout(500);

      String payload = "{\"wave\":" + String(current_motion, 2) +
                       ",\"threshold\":" + String(threshold, 2) +
                       ",\"detected\":" + String(detected ? "true" : "false") +
                       ",\"pps\":" + String(pps) +
                       ",\"gateway_rtt\":" + String(last_gw_rtt, 1) +
                       ",\"packet_loss\":" + String(loss_pct, 1) +
                       ",\"upload_kbps\":" + String(last_upload_kbps, 1) +
                       ",\"deauth_pps\":" + String(deauth_pps) +
                       ",\"beacon_pps\":" + String(beacon_pps) +
                       ",\"probe_pps\":" + String(probe_pps) +
                       ",\"rogue_ap_count\":" + String(rogue_diff) +
                       ",\"rogue_bssid\":\"" + formatMac(rogue_mac, has_rogue) + "\"" +
                       ",\"attacker_mac\":\"" + formatMac(last_attacker_mac, has_attacker) + "\"" +
                       drain_checks_json() + "}";

      unsigned long txStart = micros();
      int httpCode = http.POST(payload);
      unsigned long txElapsedUs = micros() - txStart;

      if (httpCode > 0) {
        if (txElapsedUs > 0) {
          last_upload_kbps = (payload.length() * 8.0f * 1000.0f) / txElapsedUs;
        }
        String resp = http.getString();
        int idx = resp.indexOf("\"csi_threshold\":");
        if (idx != -1) {
          float remote_thr = resp.substring(idx + 16).toFloat();
          if (remote_thr > 0.1f) threshold = remote_thr;
        }
        Serial.printf("OK | GW:%.1fms Loss:%.0f%% UL:%.0fKbps | Deauth:%d Probe:%d Rogue:%d\n",
                      last_gw_rtt, loss_pct, last_upload_kbps, deauth_pps, probe_pps, rogue_diff);
      } else {
        Serial.println("Gagal kirim: " + http.errorToString(httpCode));
      }
      if (httpCode == 401) Serial.println("Token ditolak (401): cek NODE_TOKEN / status node di dasbor.");
      if (httpCode == 429) Serial.println("Terlalu cepat (429): server membatasi laju kiriman.");
      http.end();
    }
  }
}
