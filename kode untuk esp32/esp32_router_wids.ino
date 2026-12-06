/*
 * ESP32 Router + WIDS
 *
 *   HP (hotspot) --Wi-Fi--> [ESP32: STA + SoftAP + NAT] --Wi-Fi--> perangkat klien
 *                                      |
 *                                      +--HTTP--> Laravel (kebijakan akses, laporan, deteksi serangan)
 *
 * Syarat:
 *  - Arduino-ESP32 core 3.x (IDF 5.x). Board: ESP32 (bukan S2/C3: CSI dan sniffer berbeda).
 *  - Hotspot HP harus 2.4 GHz (ESP32 tidak mendukung 5 GHz).
 *  - NAPT harus aktif di library prebuilt (CONFIG_LWIP_IPV4_NAPT). Bila saat boot muncul
 *    "NAPT TIDAK AKTIF", lihat catatan di README-ROUTER.md.
 */
#include <WiFi.h>
#include <HTTPClient.h>
#include <Preferences.h>
#include "esp_wifi.h"
#include "esp_netif.h"
#include "esp_idf_version.h"
#include "ping/ping_sock.h"
#include "lwip/inet.h"

// ===================== KONFIGURASI =====================
// Uplink: hotspot HP
const char* UPLINK_SSID = "NAMA_HOTSPOT_HP";
const char* UPLINK_PASS = "ISI_PASSWORD_HOTSPOT";

// AP milik ESP32 (yang disambungi perangkat klien). SSID harus UNIK per node.
const char* AP_SSID = "ESP-Router";
const char* AP_PASS = "ganti-sandi-ini";        // minimal 8 karakter (WPA2). Jangan kosong.
const uint8_t AP_HW_MAX_CLIENTS = 8;            // batas keras radio; batas aktif diatur dari dasbor
const bool AP_HIDDEN = false;

// Laravel: TANPA slash di akhir. Server harus terjangkau dari ESP32 (lihat README-ROUTER.md).
const char* API_BASE = "http://192.168.43.10:8000/api";
const char* NODE_TOKEN = "ISI_TOKEN_NODE";

// Bila belum pernah mendapat kebijakan dari server (dan tak ada salinan di flash):
// false = semua boleh (agar bisa setup awal), true = semua ditolak.
const bool DENY_ALL_WITHOUT_POLICY = false;
// ========================================================

// --- Variabel CSI ---
const int MAX_SUBCARRIERS = 192;
float baseline_amp[MAX_SUBCARRIERS] = {0};
bool baseline_ready = false;
uint8_t ap_bssid[6] = {0};        // BSSID hotspot HP (uplink)
bool ap_bssid_locked = false;
uint8_t ap_mac[6] = {0};          // BSSID AP milik ESP32 sendiri

volatile float motion_score = 0.0f;
volatile uint32_t packet_count = 0;

// --- Kualitas link ---
volatile uint32_t ping_sent = 0;
volatile uint32_t ping_recv = 0;
volatile float last_gw_rtt = 0.0f;
float last_upload_kbps = 0.0f;

// --- WIDS sniffer ---
volatile uint32_t deauth_count = 0;   // hanya yang menyasar jaringan kita (uplink atau AP)
volatile uint32_t beacon_count = 0;
volatile uint32_t probe_count  = 0;
volatile uint32_t rogue_ap_hits = 0;
volatile uint32_t auth_count   = 0;   // auth/assoc/reassoc request ke AP kita

volatile uint8_t last_attacker_mac[6] = {0};
volatile bool has_attacker = false;
volatile uint8_t rogue_mac[6] = {0};
volatile bool has_rogue = false;
volatile uint8_t auth_mac[6] = {0};
volatile bool has_auth_mac = false;

// --- Penghitung trafik per klien (dari header frame data To-DS; isi frame terenkripsi tidak dibaca) ---
struct Talker { uint8_t mac[6]; volatile uint32_t cnt; };
const int MAX_TALKERS = 12;
Talker talkers[MAX_TALKERS];

// Dipanggil dari callback sniffer. Race dengan loop() bersifat tidak berbahaya (hanya hitungan statistik).
void talker_hit(const uint8_t* m) {
  int freeIdx = -1;
  for (int i = 0; i < MAX_TALKERS; i++) {
    if (talkers[i].cnt > 0) {
      if (memcmp(talkers[i].mac, m, 6) == 0) { talkers[i].cnt = talkers[i].cnt + 1; return; }
    } else if (freeIdx < 0) {
      freeIdx = i;
    }
  }
  if (freeIdx >= 0) { memcpy(talkers[freeIdx].mac, m, 6); talkers[freeIdx].cnt = 1; }
}

// ===================== KEBIJAKAN AKSES =====================
enum { MODE_OPEN = 0, MODE_BLOCKLIST = 1, MODE_ALLOWLIST = 2 };
struct Mac { uint8_t b[6]; };
const int MAX_POLICY = 100;
Mac allow_list[MAX_POLICY]; int allow_n = 0;
Mac block_list[MAX_POLICY]; int block_n = 0;
int policy_mode = MODE_OPEN;
int policy_max = 4;
bool policy_loaded = false;
String last_policy_body = "";
portMUX_TYPE pol_mux = portMUX_INITIALIZER_UNLOCKED;
Preferences prefs;

bool parseMac(const String& s, uint8_t out[6]) {
  unsigned int v[6];
  if (sscanf(s.c_str(), "%2x:%2x:%2x:%2x:%2x:%2x", &v[0], &v[1], &v[2], &v[3], &v[4], &v[5]) != 6) return false;
  for (int i = 0; i < 6; i++) out[i] = (uint8_t)v[i];
  return true;
}

String macStr(const uint8_t* m) {
  char buf[18];
  snprintf(buf, sizeof(buf), "%02X:%02X:%02X:%02X:%02X:%02X", m[0], m[1], m[2], m[3], m[4], m[5]);
  return String(buf);
}

String macStrV(volatile uint8_t* m, bool valid) {
  if (!valid) return "NONE";
  uint8_t t[6];
  for (int i = 0; i < 6; i++) t[i] = m[i];
  return macStr(t);
}

bool isDenied(const uint8_t* mac) {
  bool denied = false;
  portENTER_CRITICAL(&pol_mux);
  bool blocked = false, allowed = false;
  for (int i = 0; i < block_n; i++) if (memcmp(block_list[i].b, mac, 6) == 0) { blocked = true; break; }
  if (!blocked && policy_mode == MODE_ALLOWLIST) {
    for (int i = 0; i < allow_n; i++) if (memcmp(allow_list[i].b, mac, 6) == 0) { allowed = true; break; }
  }
  if (blocked) denied = true;
  else if (policy_mode == MODE_ALLOWLIST) denied = !allowed;
  else denied = (!policy_loaded && DENY_ALL_WITHOUT_POLICY);
  portEXIT_CRITICAL(&pol_mux);
  return denied;
}

// Format dari Laravel: "M|mode|max", lalu "A|MAC" (izin) dan "B|MAC" (blokir).
bool apply_policy(const String& body) {
  static Mac a[MAX_POLICY], b[MAX_POLICY];   // static: hemat stack task
  int an = 0, bn = 0, mode = MODE_OPEN, mx = 4;
  bool gotM = false;
  int pos = 0;
  while (pos < (int)body.length()) {
    int eol = body.indexOf('\n', pos);
    if (eol < 0) eol = body.length();
    String line = body.substring(pos, eol);
    pos = eol + 1;
    line.trim();
    if (line.startsWith("M|")) {
      int p = line.indexOf('|', 2);
      if (p < 0) continue;
      String m = line.substring(2, p);
      mx = line.substring(p + 1).toInt();
      mode = (m == "allowlist") ? MODE_ALLOWLIST : (m == "blocklist" ? MODE_BLOCKLIST : MODE_OPEN);
      gotM = true;
    } else if (line.startsWith("A|") && an < MAX_POLICY) {
      if (parseMac(line.substring(2), a[an].b)) an++;
    } else if (line.startsWith("B|") && bn < MAX_POLICY) {
      if (parseMac(line.substring(2), b[bn].b)) bn++;
    }
  }
  if (!gotM) return false;
  if (mx < 1) mx = 1;
  if (mx > AP_HW_MAX_CLIENTS) mx = AP_HW_MAX_CLIENTS;

  portENTER_CRITICAL(&pol_mux);
  memcpy(allow_list, a, sizeof(Mac) * an); allow_n = an;
  memcpy(block_list, b, sizeof(Mac) * bn); block_n = bn;
  policy_mode = mode; policy_max = mx; policy_loaded = true;
  portEXIT_CRITICAL(&pol_mux);
  return true;
}

String apiUrl(const char* path) { return String(API_BASE) + path; }

void fetch_policy() {
  HTTPClient http;
  http.begin(apiUrl("/node/policy"));
  http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
  http.setTimeout(3000);
  int code = http.GET();
  if (code != 200) {
    if (code == 401) Serial.println("Kebijakan: token ditolak (401)");
    http.end();
    return;   // gagal: tetap pakai kebijakan terakhir
  }
  String body = http.getString();
  http.end();
  if (body != last_policy_body && apply_policy(body)) {
    last_policy_body = body;
    prefs.putString("pol", body);   // simpan agar bertahan saat reboot / server tak terjangkau
    Serial.printf("Kebijakan diperbarui: mode=%d max=%d izin=%d blokir=%d\n", policy_mode, policy_max, allow_n, block_n);
  }
}

// ===================== PENEGAKAN (kick klien) =====================
struct AidEntry { uint8_t mac[6]; uint16_t aid; };
AidEntry aid_tab[10];
portMUX_TYPE aid_mux = portMUX_INITIALIZER_UNLOCKED;

void aid_set(const uint8_t* mac, uint16_t aid) {
  portENTER_CRITICAL(&aid_mux);
  int slot = -1;
  for (int i = 0; i < 10; i++) {
    if (aid_tab[i].aid != 0 && memcmp(aid_tab[i].mac, mac, 6) == 0) { slot = i; break; }
    if (aid_tab[i].aid == 0 && slot < 0) slot = i;
  }
  if (slot >= 0) { memcpy(aid_tab[slot].mac, mac, 6); aid_tab[slot].aid = aid; }
  portEXIT_CRITICAL(&aid_mux);
}

void aid_del(const uint8_t* mac) {
  portENTER_CRITICAL(&aid_mux);
  for (int i = 0; i < 10; i++) if (aid_tab[i].aid != 0 && memcmp(aid_tab[i].mac, mac, 6) == 0) aid_tab[i].aid = 0;
  portEXIT_CRITICAL(&aid_mux);
}

uint16_t aid_for(const uint8_t* mac) {
  uint16_t aid = 0;
  portENTER_CRITICAL(&aid_mux);
  for (int i = 0; i < 10; i++) if (aid_tab[i].aid != 0 && memcmp(aid_tab[i].mac, mac, 6) == 0) { aid = aid_tab[i].aid; break; }
  portEXIT_CRITICAL(&aid_mux);
#if ESP_IDF_VERSION >= ESP_IDF_VERSION_VAL(5, 0, 0)
  if (aid == 0) esp_wifi_ap_get_sta_aid(mac, &aid);
#endif
  return aid;
}

struct Denied { uint8_t mac[6]; uint32_t n; };
Denied denied_tab[16];
int denied_cnt = 0;
portMUX_TYPE den_mux = portMUX_INITIALIZER_UNLOCKED;

void note_denied(const uint8_t* m) {
  portENTER_CRITICAL(&den_mux);
  int i = 0;
  for (; i < denied_cnt; i++) if (memcmp(denied_tab[i].mac, m, 6) == 0) break;
  if (i < denied_cnt) denied_tab[i].n++;
  else if (denied_cnt < 16) { memcpy(denied_tab[denied_cnt].mac, m, 6); denied_tab[denied_cnt].n = 1; denied_cnt++; }
  portEXIT_CRITICAL(&den_mux);
}

String drain_denied_json() {
  Denied tmp[16];
  int n;
  portENTER_CRITICAL(&den_mux);
  n = denied_cnt;
  for (int i = 0; i < n; i++) tmp[i] = denied_tab[i];
  denied_cnt = 0;
  portEXIT_CRITICAL(&den_mux);
  String j = "[";
  for (int i = 0; i < n; i++) {
    if (i) j += ",";
    j += "{\"m\":\"" + macStr(tmp[i].mac) + "\",\"n\":" + String(tmp[i].n) + "}";
  }
  return j + "]";
}

TaskHandle_t enforce_handle = NULL;

bool kick(const uint8_t* mac) {
  uint16_t aid = aid_for(mac);
  note_denied(mac);
  if (aid == 0) return false;
  return esp_wifi_deauth_sta(aid) == ESP_OK;
}

// Menyapu daftar stasiun tiap 250 ms (atau segera saat ada yang baru terhubung) dan menendang
// yang tak diizinkan atau yang melebihi batas klien. Berjalan mandiri: tetap berfungsi bila Laravel mati.
void enforce_task(void*) {
  for (;;) {
    ulTaskNotifyTake(pdTRUE, pdMS_TO_TICKS(250));
    wifi_sta_list_t list;
    if (esp_wifi_ap_get_sta_list(&list) != ESP_OK) continue;
    int kept = 0, maxc;
    portENTER_CRITICAL(&pol_mux); maxc = policy_max; portEXIT_CRITICAL(&pol_mux);
    for (int i = 0; i < list.num; i++) {
      const uint8_t* m = list.sta[i].mac;
      if (isDenied(m)) { kick(m); continue; }
      if (++kept > maxc) kick(m);
    }
  }
}

// ===================== EVENT WIFI =====================
volatile bool uplink_got_ip = false;

void onWifiEvent(arduino_event_id_t event, arduino_event_info_t info) {
  switch (event) {
    case ARDUINO_EVENT_WIFI_AP_STACONNECTED:
      aid_set(info.wifi_ap_staconnected.mac, info.wifi_ap_staconnected.aid);
      if (enforce_handle) xTaskNotifyGive(enforce_handle);   // periksa segera, sebelum DHCP selesai
      break;
    case ARDUINO_EVENT_WIFI_AP_STADISCONNECTED:
      aid_del(info.wifi_ap_stadisconnected.mac);
      break;
    case ARDUINO_EVENT_WIFI_STA_GOT_IP:
      uplink_got_ip = true;
      break;
    default: break;
  }
}

// ===================== DNS + NAT =====================
bool napt_enabled = false;
uint32_t last_dns_applied = 0;

void apply_dns_and_nat() {
  esp_netif_t* ap = esp_netif_get_handle_from_ifkey("WIFI_AP_DEF");
  if (!ap) { Serial.println("Netif AP tidak ditemukan"); return; }

  // Klien harus diberi DNS asli (DNS hotspot), bukan IP ESP32, karena ESP32 tidak meneruskan DNS.
  IPAddress d = WiFi.dnsIP(0);
  if (d == IPAddress(0, 0, 0, 0)) d = IPAddress(8, 8, 8, 8);
  uint32_t dns_raw = (uint32_t)d;
  if (dns_raw != last_dns_applied) {
    esp_netif_dns_info_t dns = {};
    dns.ip.type = ESP_IPADDR_TYPE_V4;
    dns.ip.u_addr.ip4.addr = dns_raw;
    uint8_t offer = 0x02;   // OFFER_DNS
    esp_netif_dhcps_stop(ap);
    esp_netif_set_dns_info(ap, ESP_NETIF_DNS_MAIN, &dns);
    esp_netif_dhcps_option(ap, ESP_NETIF_OP_SET, ESP_NETIF_DOMAIN_NAME_SERVER, &offer, sizeof(offer));
    esp_netif_dhcps_start(ap);
    last_dns_applied = dns_raw;
    Serial.println("DNS untuk klien: " + d.toString());
  }

#if defined(CONFIG_LWIP_IPV4_NAPT)
  if (!napt_enabled) {
    napt_enabled = (esp_netif_napt_enable(ap) == ESP_OK);
    Serial.println(napt_enabled ? "NAPT aktif" : "NAPT GAGAL diaktifkan");
  }
#else
  Serial.println("NAPT TIDAK AKTIF di build ini: klien dapat IP tapi tak punya internet (lihat README-ROUTER.md).");
#endif
}

// ===================== SNIFFER 802.11 =====================
void wifi_sniffer_cb(void* buf, wifi_promiscuous_pkt_type_t type) {
  if (!buf) return;
  const wifi_promiscuous_pkt_t* ppkt = (const wifi_promiscuous_pkt_t*)buf;
  const uint8_t* f = ppkt->payload;
  int len = ppkt->rx_ctrl.sig_len;
  if (len < 24) return;

  // Frame data: hanya hitung kecepatan per klien (To-DS, ditujukan ke AP kita).
  if (type == WIFI_PKT_DATA) {
    if ((f[0] & 0x0C) != 0x08) return;           // bukan tipe data
    if ((f[1] & 0x03) != 0x01) return;           // hanya To-DS
    if (memcmp(&f[4], ap_mac, 6) != 0) return;   // addr1 = BSSID kita
    talker_hit(&f[10]);                          // addr2 = pengirim
    return;
  }
  if (type != WIFI_PKT_MGMT) return;

  uint8_t subtype = f[0] & 0xFC;
  const uint8_t* a1 = &f[4];    // penerima
  const uint8_t* a2 = &f[10];   // pengirim
  const uint8_t* a3 = &f[16];   // BSSID
  bool toOurAp = memcmp(a1, ap_mac, 6) == 0;
  bool ourNet = toOurAp || memcmp(a3, ap_mac, 6) == 0 || (ap_bssid_locked && memcmp(a3, ap_bssid, 6) == 0);

  if (subtype == 0xC0 || subtype == 0xA0) {
    // Deauth / disassoc: hanya yang menyasar jaringan kita, supaya tetangga tidak memicu alarm.
    if (ourNet) {
      deauth_count++;
      for (int i = 0; i < 6; i++) last_attacker_mac[i] = a2[i];
      has_attacker = true;
    }
  } else if (subtype == 0x40) {
    probe_count++;
    for (int i = 0; i < 6; i++) last_attacker_mac[i] = a2[i];
    has_attacker = true;
  } else if (subtype == 0xB0 || subtype == 0x00 || subtype == 0x20) {
    // Authentication / Association Req / Reassociation Req ke AP kita
    if (toOurAp) {
      auth_count++;
      for (int i = 0; i < 6; i++) auth_mac[i] = a2[i];
      has_auth_mac = true;
    }
  } else if (subtype == 0x80) {
    beacon_count++;
    if (len > 38 && f[36] == 0) {
      uint8_t ssid_len = f[37];
      if (ssid_len > 0 && ssid_len <= 32 && (38 + ssid_len) <= len) {
        char rx_ssid[33];
        memcpy(rx_ssid, &f[38], ssid_len);
        rx_ssid[ssid_len] = '\0';
        bool twin = false;
        // SSID AP kita dipakai pemancar lain, atau SSID hotspot dipakai BSSID lain -> evil twin
        if (strcmp(rx_ssid, AP_SSID) == 0 && memcmp(a2, ap_mac, 6) != 0) twin = true;
        else if (ap_bssid_locked && strcmp(rx_ssid, UPLINK_SSID) == 0 && memcmp(a2, ap_bssid, 6) != 0) twin = true;
        if (twin) {
          rogue_ap_hits++;
          for (int i = 0; i < 6; i++) rogue_mac[i] = a2[i];
          has_rogue = true;
        }
      }
    }
  }
}

// ===================== CSI =====================
void wifi_csi_cb(void* ctx, wifi_csi_info_t* info) {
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
    if (!baseline_ready) baseline_amp[k] = amp;
    else {
      total_diff += fabsf(amp - baseline_amp[k]);
      baseline_amp[k] = 0.995f * baseline_amp[k] + 0.005f * amp;
    }
    valid_count++;
  }
  if (!baseline_ready) { baseline_ready = true; return; }
  if (valid_count > 0) {
    float mean_diff = total_diff / valid_count;
    motion_score = 0.65f * motion_score + 0.35f * mean_diff;
    packet_count++;
  }
}

void setup_radio_monitors() {
  esp_wifi_set_promiscuous(true);
  wifi_promiscuous_filter_t filt = {};
  filt.filter_mask = WIFI_PROMIS_FILTER_MASK_MGMT | WIFI_PROMIS_FILTER_MASK_DATA;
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

// ===================== PING GATEWAY (hotspot) =====================
void on_ping_success(esp_ping_handle_t hdl, void* args) {
  uint32_t elapsed_ms = 0;
  esp_ping_get_profile(hdl, ESP_PING_PROF_TIMEGAP, &elapsed_ms, sizeof(elapsed_ms));
  ping_sent++; ping_recv++;
  last_gw_rtt = (float)elapsed_ms;
}
void on_ping_timeout(esp_ping_handle_t hdl, void* args) { ping_sent++; }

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

// ===================== CEK SERVER TARGET (menu Servers) =====================
const unsigned long TARGET_REFRESH_MS = 30000;
const unsigned long POLICY_REFRESH_MS = 8000;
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

void on_ping1_success(esp_ping_handle_t hdl, void* args) {
  uint32_t ms = 0;
  esp_ping_get_profile(hdl, ESP_PING_PROF_TIMEGAP, &ms, sizeof(ms));
  ping1_ms = ms; ping1_ok = true;
}
void on_ping1_end(esp_ping_handle_t hdl, void* args) { ping1_done = true; }

bool check_ping_once(const String& host, int& ms) {
  IPAddress ip;
  if (!ip.fromString(host) && !WiFi.hostByName(host.c_str(), ip)) return false;
  ip_addr_t addr;
  IP_ADDR4(&addr, ip[0], ip[1], ip[2], ip[3]);
  esp_ping_config_t cfg = ESP_PING_DEFAULT_CONFIG();
  cfg.target_addr = addr; cfg.count = 1; cfg.timeout_ms = 1000; cfg.task_stack_size = 3072;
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
  HTTPClient http;
  http.begin(apiUrl("/node/targets"));
  http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
  http.setTimeout(3000);
  if (http.GET() != 200) { http.end(); return; }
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

// Task latar belakang: ambil kebijakan akses (tiap 8 dtk), daftar target (tiap 30 dtk), dan cek server.
void check_task(void*) {
  unsigned long last_targets = 0, last_policy = 0, last_check = 0;
  bool fetched_targets = false, fetched_policy = false;
  for (;;) {
    if (WiFi.status() == WL_CONNECTED) {
      if (!fetched_policy || millis() - last_policy > POLICY_REFRESH_MS) {
        fetch_policy(); last_policy = millis(); fetched_policy = true;
      }
      if (!fetched_targets || millis() - last_targets > TARGET_REFRESH_MS) {
        fetch_targets(); last_targets = millis(); fetched_targets = true;
      }
      if (millis() - last_check > CHECK_INTERVAL_MS) {
        last_check = millis();
        for (int i = 0; i < target_count; i++) {
          Target t = targets[i];
          int ms = 0;
          bool ok = t.isPing ? check_ping_once(t.host, ms) : check_tcp_once(t.host, t.port, ms);
          portENTER_CRITICAL(&check_mux);
          if (result_count < MAX_RESULTS) results[result_count++] = {t.id, ok, ms};
          portEXIT_CRITICAL(&check_mux);
        }
      }
    }
    vTaskDelay(pdMS_TO_TICKS(500));
  }
}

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

// ===================== LAPORAN KLIEN + STATISTIK AP =====================
void report_clients() {
  static unsigned long last = 0;
  static uint32_t last_auth = 0;
  unsigned long now = millis();
  if (last == 0) { last = now; last_auth = auth_count; return; }
  float sec = (now - last) / 1000.0f;
  if (sec <= 0.1f) return;
  last = now;

  uint32_t cur_auth = auth_count;
  int auth_pps = (int)((cur_auth - last_auth) / sec);
  last_auth = cur_auth;

  String clients = "[";
  wifi_sta_list_t list;
  if (esp_wifi_ap_get_sta_list(&list) == ESP_OK) {
    bool first = true;
    for (int i = 0; i < list.num; i++) {
      if (isDenied(list.sta[i].mac)) continue;   // yang ditolak dilaporkan lewat "denied"
      if (!first) clients += ",";
      first = false;
      clients += "{\"m\":\"" + macStr(list.sta[i].mac) + "\",\"r\":" + String((int)list.sta[i].rssi) + "}";
    }
  }
  clients += "]";

  String flood = "[";
  bool ff = true;
  for (int i = 0; i < MAX_TALKERS; i++) {
    uint32_t c = talkers[i].cnt;
    if (c == 0) continue;
    talkers[i].cnt = 0;
    int pps = (int)(c / sec);
    if (pps < 100) continue;                     // hanya laporkan yang cukup ramai
    if (!ff) flood += ",";
    ff = false;
    flood += "{\"m\":\"" + macStr(talkers[i].mac) + "\",\"p\":" + String(pps) + "}";
  }
  flood += "]";

  String payload = "{\"clients\":" + clients + ",\"denied\":" + drain_denied_json() +
                   ",\"auth_pps\":" + String(auth_pps) + ",\"flood\":" + flood;
  if (has_auth_mac && auth_pps > 0) payload += ",\"auth_mac\":\"" + macStrV(auth_mac, true) + "\"";
  payload += "}";

  HTTPClient http;
  http.begin(apiUrl("/node/clients"));
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
  http.addHeader("Connection", "close");
  http.setTimeout(1500);
  int code = http.POST(payload);
  if (code == 401) Serial.println("Laporan klien: token ditolak (401)");
  else if (code == 422) Serial.println("Laporan klien: validasi ditolak (422)");
  http.end();
}

// ===================== SETUP =====================
void setup() {
  Serial.begin(115200);
  prefs.begin("router", false);

  // Muat kebijakan terakhir dari flash agar penegakan langsung jalan walau server belum terjangkau.
  String saved = prefs.getString("pol", "");
  if (saved.length() && apply_policy(saved)) {
    last_policy_body = saved;
    Serial.printf("Kebijakan dimuat dari flash: mode=%d max=%d\n", policy_mode, policy_max);
  }

  WiFi.onEvent(onWifiEvent);
  WiFi.mode(WIFI_AP_STA);
  WiFi.setSleep(false);
  WiFi.setAutoReconnect(true);

  Serial.print("Menghubungkan ke hotspot HP");
  WiFi.begin(UPLINK_SSID, UPLINK_PASS);
  unsigned long t0 = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - t0 < 30000) { delay(300); Serial.print("."); }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nUplink OK. IP: " + WiFi.localIP().toString() + " kanal " + String(WiFi.channel()));
    if (WiFi.BSSID() != nullptr) { memcpy(ap_bssid, WiFi.BSSID(), 6); ap_bssid_locked = true; }
  } else {
    Serial.println("\nHotspot belum tersambung; AP tetap dinyalakan, uplink akan dicoba ulang.");
  }

  // AP memakai kanal yang sama dengan uplink (batasan radio tunggal ESP32).
  WiFi.softAPConfig(IPAddress(192, 168, 50, 1), IPAddress(192, 168, 50, 1), IPAddress(255, 255, 255, 0));
  int ch = WiFi.status() == WL_CONNECTED ? WiFi.channel() : 1;
  if (!WiFi.softAP(AP_SSID, AP_PASS, ch, AP_HIDDEN, AP_HW_MAX_CLIENTS)) Serial.println("softAP GAGAL (sandi AP minimal 8 karakter)");
  WiFi.softAPmacAddress(ap_mac);
  Serial.println("AP: " + String(AP_SSID) + "  BSSID " + macStr(ap_mac) + "  IP 192.168.50.1");

  apply_dns_and_nat();
  setup_radio_monitors();
  if (WiFi.status() == WL_CONNECTED) setup_ping_gateway();

  xTaskCreate(enforce_task, "enforce", 4096, NULL, 2, &enforce_handle);
  xTaskCreate(check_task, "check", 10240, NULL, 1, NULL);
}

// ===================== LOOP =====================
void loop() {
  static bool calibrated = false;
  static unsigned long cal_start = millis();
  static float cal_sum = 0.0f;
  static int cal_samples = 0;
  static float threshold = 3.87f;

  static unsigned long last_send = 0, last_report = 0, last_uplink_check = 0;
  static uint32_t last_packets = 0, last_deauth = 0, last_beacon = 0, last_probe = 0, last_rogue = 0;
  static uint32_t last_p_sent = 0, last_p_recv = 0;

  // --- Rumah tangga router: jaga uplink, perbarui DNS/NAT, laporkan klien ---
  if (millis() - last_uplink_check > 5000) {
    last_uplink_check = millis();
    if (WiFi.status() != WL_CONNECTED) WiFi.reconnect();
  }
  if (uplink_got_ip) {
    uplink_got_ip = false;
    if (WiFi.BSSID() != nullptr) { memcpy(ap_bssid, WiFi.BSSID(), 6); ap_bssid_locked = true; }
    apply_dns_and_nat();
  }
  if (WiFi.status() == WL_CONNECTED && millis() - last_report >= 2000) {
    last_report = millis();
    report_clients();
  }

  // --- Kalibrasi CSI ---
  if (!calibrated) {
    unsigned long elapsed = millis() - cal_start;
    if (elapsed < 5000) {
      if (elapsed > 1500 && packet_count > 10) { cal_sum += motion_score; cal_samples++; }
      delay(50);
      return;
    } else {
      float noise_floor = (cal_samples > 0) ? (cal_sum / cal_samples) : 1.5f;
      threshold = (noise_floor * 1.6f) + 1.2f;
      calibrated = true;
      Serial.println("Kalibrasi selesai! Threshold: " + String(threshold));
    }
  }

  // --- Kirim metrik utama tiap 500 ms ---
  if (millis() - last_send >= 500) {
    unsigned long dt = millis() - last_send;
    float sec = dt / 1000.0f;

    uint32_t cur_packets = packet_count, cur_deauth = deauth_count, cur_beacon = beacon_count;
    uint32_t cur_probe = probe_count, cur_rogue = rogue_ap_hits, cur_p_sent = ping_sent, cur_p_recv = ping_recv;

    int pps        = (int)((cur_packets - last_packets) / sec);
    int deauth_pps = (int)((cur_deauth - last_deauth) / sec);
    int beacon_pps = (int)((cur_beacon - last_beacon) / sec);
    int probe_pps  = (int)((cur_probe - last_probe) / sec);
    int rogue_diff = (int)(cur_rogue - last_rogue);

    uint32_t d_sent = cur_p_sent - last_p_sent;
    uint32_t d_recv = cur_p_recv - last_p_recv;
    float loss_pct = (d_sent > 0) ? (((float)(d_sent - d_recv) / d_sent) * 100.0f) : 0.0f;
    if (loss_pct < 0) loss_pct = 0;

    last_packets = cur_packets; last_deauth = cur_deauth; last_beacon = cur_beacon;
    last_probe = cur_probe; last_rogue = cur_rogue; last_p_sent = cur_p_sent; last_p_recv = cur_p_recv;
    last_send = millis();

    float current_motion = motion_score;
    bool detected = (current_motion > threshold);

    if (WiFi.status() == WL_CONNECTED) {
      HTTPClient http;
      http.begin(apiUrl("/wifi-sensing"));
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
                       ",\"rogue_bssid\":\"" + macStrV(rogue_mac, has_rogue) + "\"" +
                       ",\"attacker_mac\":\"" + macStrV(last_attacker_mac, has_attacker) + "\"" +
                       drain_checks_json() + "}";

      unsigned long txStart = micros();
      int httpCode = http.POST(payload);
      unsigned long txElapsedUs = micros() - txStart;

      if (httpCode > 0) {
        if (txElapsedUs > 0) last_upload_kbps = (payload.length() * 8.0f * 1000.0f) / txElapsedUs;
        String resp = http.getString();
        int idx = resp.indexOf("\"csi_threshold\":");
        if (idx != -1) {
          float remote_thr = resp.substring(idx + 16).toFloat();
          if (remote_thr > 0.1f) threshold = remote_thr;
        }
        Serial.printf("OK | GW:%.1fms Loss:%.0f%% | Deauth:%d Probe:%d Rogue:%d | Klien:%d\n",
                      last_gw_rtt, loss_pct, deauth_pps, probe_pps, rogue_diff, WiFi.softAPgetStationNum());
      } else {
        Serial.println("Gagal kirim: " + http.errorToString(httpCode));
      }
      if (httpCode == 401) Serial.println("Token ditolak (401): cek NODE_TOKEN / status node di dasbor.");
      if (httpCode == 429) Serial.println("Terlalu cepat (429): server membatasi laju kiriman.");
      http.end();
    }
  }
}
