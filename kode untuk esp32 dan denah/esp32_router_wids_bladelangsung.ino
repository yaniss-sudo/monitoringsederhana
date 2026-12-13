#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <Preferences.h>
#include <WebServer.h>
#include <WiFiUdp.h>
#include "esp_wifi.h"
#include "esp_netif.h"
#include "esp_idf_version.h"
#include "ping/ping_sock.h"
#include "lwip/inet.h"
#include "lwip/netif.h"
#include "lwip/pbuf.h"
#include "lwip/prot/ethernet.h"
#include "lwip/prot/ip.h"
#include "lwip/prot/ip4.h"
#include "lwip/prot/udp.h"
#include "lwip/prot/tcp.h"
#include "lwip/inet_chksum.h"

extern "C" {
    #include "lwip/etharp.h"
}

const char* UPLINK_SSID = "5G";
const char* UPLINK_PASS = "123456780";

const char* AP_SSID = "ESP-Router";
const char* AP_PASS = "";
const uint8_t AP_HW_MAX_CLIENTS = 8;
const bool AP_HIDDEN = false;

const char* API_BASE   = "https://now-seem-nurses-stories.trycloudflare.com/api";
const char* NODE_TOKEN = "wids_46cbad9aec0f41bb44657687f648ac49a6b9ceccc214e1dd";

const bool DENY_ALL_WITHOUT_POLICY = false;

SemaphoreHandle_t tlsMutex = NULL;

const int MAX_SUBCARRIERS = 192;
float baseline_amp[MAX_SUBCARRIERS] = {0};
bool baseline_ready = false;
uint8_t ap_bssid[6] = {0};
bool ap_bssid_locked = false;
uint8_t ap_mac[6] = {0};

volatile float motion_score = 0.0f;
volatile uint32_t packet_count = 0;
volatile uint32_t ping_sent = 0;
volatile uint32_t ping_recv = 0;
volatile float last_gw_rtt = 0.0f;
float last_upload_kbps = 0.0f;
volatile uint32_t deauth_count = 0;
volatile uint32_t beacon_count = 0;
volatile uint32_t probe_count  = 0;
volatile uint32_t rogue_ap_hits = 0;
volatile uint32_t auth_count   = 0;
volatile uint8_t last_attacker_mac[6] = {0};
volatile bool has_attacker = false;
volatile uint8_t rogue_mac[6] = {0};
volatile bool has_rogue = false;
volatile uint8_t auth_mac[6] = {0};
volatile bool has_auth_mac = false;

struct Talker { uint8_t mac[6]; volatile uint32_t cnt; };
const int MAX_TALKERS = 12;
Talker talkers[MAX_TALKERS];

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

enum { MODE_OPEN = 0, MODE_BLOCKLIST = 1, MODE_ALLOWLIST = 2 };
struct Mac { uint8_t b[6]; };
const int MAX_POLICY = 100;
Mac allow_list[MAX_POLICY]; int allow_n = 0;
Mac block_list[MAX_POLICY]; int block_n = 0;
int policy_mode = MODE_ALLOWLIST;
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

void grantTemporaryAllow(const uint8_t* mac) {
    portENTER_CRITICAL(&pol_mux);
    bool exists = false;
    for (int i = 0; i < allow_n; i++) {
        if (memcmp(allow_list[i].b, mac, 6) == 0) { exists = true; break; }
    }
    if (!exists && allow_n < MAX_POLICY) {
        memcpy(allow_list[allow_n].b, mac, 6);
        allow_n++;
    }
    portEXIT_CRITICAL(&pol_mux);
}

bool isBlocked(const uint8_t* mac) {
    bool blocked = false;
    portENTER_CRITICAL(&pol_mux);
    for (int i = 0; i < block_n; i++) {
        if (memcmp(block_list[i].b, mac, 6) == 0) { blocked = true; break; }
    }
    if (!blocked && !policy_loaded && DENY_ALL_WITHOUT_POLICY) blocked = true;
    portEXIT_CRITICAL(&pol_mux);
    return blocked;
}

bool isAuthorized(const uint8_t* mac) {
    bool ok = false;
    portENTER_CRITICAL(&pol_mux);
    bool blocked = false, allowed = false;
    for (int i = 0; i < block_n; i++) {
        if (memcmp(block_list[i].b, mac, 6) == 0) { blocked = true; break; }
    }
    if (!blocked) {
        if (policy_mode == MODE_ALLOWLIST) {
            for (int i = 0; i < allow_n; i++) {
                if (memcmp(allow_list[i].b, mac, 6) == 0) { allowed = true; break; }
            }
            ok = allowed;
        } else {
            ok = !(!policy_loaded && DENY_ALL_WITHOUT_POLICY);
        }
    }
    portEXIT_CRITICAL(&pol_mux);
    return ok;
}

bool apply_policy(const String& body) {
    static Mac a[MAX_POLICY], b[MAX_POLICY];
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
    if (!tlsMutex || xSemaphoreTake(tlsMutex, pdMS_TO_TICKS(2000)) != pdTRUE) return;
    {
        WiFiClientSecure client;
        client.setInsecure();
        HTTPClient http;
        http.begin(client, apiUrl("/node/policy"));
        http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
        http.addHeader("Connection", "close");
        http.setTimeout(4000);
        int code = http.GET();
        if (code == 200) {
            String body = http.getString();
            if (body != last_policy_body && apply_policy(body)) {
                last_policy_body = body;
                prefs.putString("pol", body);
                Serial.printf("[POLICY] Diperbarui: mode=%d (%s) max=%d izin=%d blokir=%d\n",
                              policy_mode,
                              policy_mode == MODE_ALLOWLIST ? "ALLOWLIST" : (policy_mode == MODE_BLOCKLIST ? "BLOCKLIST" : "OPEN"),
                              policy_max, allow_n, block_n);
            }
        } else {
            Serial.printf("[POLICY] GAGAL ambil kebijakan, kode=%d (401=token salah, <0=tunnel/internet mati)\n", code);
        }
        http.end();
    }
    xSemaphoreGive(tlsMutex);
}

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

void enforce_task(void*) {
    for (;;) {
        ulTaskNotifyTake(pdTRUE, pdMS_TO_TICKS(250));
        wifi_sta_list_t list;
        if (esp_wifi_ap_get_sta_list(&list) != ESP_OK) continue;
        int kept = 0, maxc;
        portENTER_CRITICAL(&pol_mux); maxc = policy_max; portEXIT_CRITICAL(&pol_mux);
        for (int i = 0; i < list.num; i++) {
            const uint8_t* m = list.sta[i].mac;
            if (isBlocked(m)) { kick(m); continue; }
            if (++kept > maxc) kick(m);
        }
    }
}

volatile bool uplink_got_ip = false;

void onWifiEvent(arduino_event_id_t event, arduino_event_info_t info) {
    switch (event) {
        case ARDUINO_EVENT_WIFI_AP_STACONNECTED:
            aid_set(info.wifi_ap_staconnected.mac, info.wifi_ap_staconnected.aid);
            Serial.println("[AP] Klien terhubung: " + macStr(info.wifi_ap_staconnected.mac));
            Serial.println(isAuthorized(info.wifi_ap_staconnected.mac)
            ? "[AKSES] DIIZINKAN -> portal TIDAK akan muncul"
            : "[AKSES] DITAHAN -> portal harus muncul");
            if (enforce_handle) xTaskNotifyGive(enforce_handle);
            break;
        case ARDUINO_EVENT_WIFI_AP_STADISCONNECTED:
            aid_del(info.wifi_ap_stadisconnected.mac);
            Serial.println("[AP] Klien terputus: " + macStr(info.wifi_ap_stadisconnected.mac));
            break;
        case ARDUINO_EVENT_WIFI_STA_GOT_IP:
            uplink_got_ip = true;
            break;
        default: break;
    }
}

netif_input_fn orig_ap_input = nullptr;
bool ap_filter_installed = false;

err_t captive_ap_input(struct pbuf *p, struct netif *inp) {
    if (!p || p->len < sizeof(struct eth_hdr)) {
        return orig_ap_input(p, inp);
    }

    struct eth_hdr *ethhdr = (struct eth_hdr *)p->payload;

    if (ethhdr->type == lwip_htons(ETHTYPE_ARP)) {
        return orig_ap_input(p, inp);
    }

    if (isAuthorized(ethhdr->src.addr)) {
        return orig_ap_input(p, inp);
    }

    if (ethhdr->type != lwip_htons(ETHTYPE_IP) || p->len < sizeof(struct eth_hdr) + sizeof(struct ip_hdr)) {
        return ERR_ABRT;
    }

    struct ip_hdr *iphdr = (struct ip_hdr *)((uint8_t *)p->payload + sizeof(struct eth_hdr));
    uint16_t ip_hlen = IPH_HL_BYTES(iphdr);
    uint8_t proto = IPH_PROTO(iphdr);
    uint32_t dst_ip = iphdr->dest.addr;
    uint32_t ap_ip = (uint32_t)IPAddress(192, 168, 50, 1);

    if (dst_ip == ap_ip) {
        return orig_ap_input(p, inp);
    }

    if (dst_ip == 0xFFFFFFFF && proto == IP_PROTO_UDP && p->len >= sizeof(struct eth_hdr) + ip_hlen + sizeof(struct udp_hdr)) {
        struct udp_hdr *udphdr = (struct udp_hdr *)((uint8_t *)iphdr + ip_hlen);
        if (lwip_ntohs(udphdr->dest) == 67) {
            return orig_ap_input(p, inp);
        }
    }

    if (proto == IP_PROTO_UDP && p->len >= sizeof(struct eth_hdr) + ip_hlen + sizeof(struct udp_hdr)) {
        struct udp_hdr *udphdr = (struct udp_hdr *)((uint8_t *)iphdr + ip_hlen);
        if (lwip_ntohs(udphdr->dest) == 53) {
            iphdr->dest.addr = ap_ip;
            IPH_CHKSUM_SET(iphdr, 0);
            IPH_CHKSUM_SET(iphdr, inet_chksum(iphdr, ip_hlen));
            udphdr->chksum = 0;
            return orig_ap_input(p, inp);
        }
    }

    return ERR_ABRT;
}

void install_ap_filter() {
    uint32_t ap_ip = (uint32_t)IPAddress(192, 168, 50, 1);
    for (struct netif *netif = netif_list; netif != nullptr; netif = netif->next) {
        if (ip4_addr_get_u32(netif_ip4_addr(netif)) == ap_ip && netif->input != nullptr) {
            if (netif->input != captive_ap_input) {
                orig_ap_input = netif->input;
                netif->input = captive_ap_input;
                Serial.println("[LWIP] Walled Garden & Private DNS Filter aktif pada SoftAP");
            }
            break;
        }
    }
}

bool napt_enabled = false;
uint32_t last_dns_applied = 0;

void apply_dns_and_nat() {
    esp_netif_t* ap = esp_netif_get_handle_from_ifkey("WIFI_AP_DEF");
    if (!ap) { Serial.println("[NAT] Netif AP tidak ditemukan"); return; }

    IPAddress d(192, 168, 50, 1);
    uint32_t dns_raw = (uint32_t)d;
    if (dns_raw != last_dns_applied) {
        esp_netif_dns_info_t dns = {};
        dns.ip.type = ESP_IPADDR_TYPE_V4;
        dns.ip.u_addr.ip4.addr = dns_raw;
        uint8_t offer = 0x02;
        esp_netif_dhcps_stop(ap);
        esp_netif_set_dns_info(ap, ESP_NETIF_DNS_MAIN, &dns);
        esp_netif_dhcps_option(ap, ESP_NETIF_OP_SET, ESP_NETIF_DOMAIN_NAME_SERVER, &offer, sizeof(offer));
        esp_netif_dhcps_start(ap);
        last_dns_applied = dns_raw;
        Serial.println("[DHCP] DNS Captive Portal untuk klien: " + d.toString());
    }

    install_ap_filter();

    #if defined(CONFIG_LWIP_IPV4_NAPT)
    if (!napt_enabled && WiFi.status() == WL_CONNECTED) {
        napt_enabled = (esp_netif_napt_enable(ap) == ESP_OK);
        Serial.println(napt_enabled ? "[NAT] NAPT aktif" : "[NAT] NAPT GAGAL diaktifkan");
    }
    #else
    Serial.println("[NAT] NAPT TIDAK AKTIF di build ini.");
    #endif
}

WiFiUDP dnsUdp;
WiFiUDP upstreamDnsUdp;
WebServer portalServer(80);

struct DnsSlot {
    bool used;
    uint16_t txId;
    IPAddress clientIp;
    uint16_t clientPort;
    unsigned long ts;
};
DnsSlot dnsSlots[8];

bool getMacByIp(IPAddress clientIp, uint8_t outMac[6]) {
    ip4_addr_t target_ip;
    target_ip.addr = (uint32_t)clientIp;
    struct eth_addr* eth_ret = nullptr;
    const ip4_addr_t* ip_ret = nullptr;
    if (etharp_find_addr(nullptr, &target_ip, &eth_ret, &ip_ret) >= 0 && eth_ret != nullptr) {
        memcpy(outMac, eth_ret->addr, 6);
        return true;
    }
    wifi_sta_list_t list;
    if (esp_wifi_ap_get_sta_list(&list) == ESP_OK && list.num == 1) {
        memcpy(outMac, list.sta[0].mac, 6);
        return true;
    }
    return false;
}

void sendCaptiveDnsReply(uint8_t* req, int reqLen, IPAddress ip, uint16_t port) {
    if (reqLen < 12) return;
    int idx = 12;
    while (idx < reqLen && req[idx] != 0) {
        idx += req[idx] + 1;
    }
    if (idx + 5 > reqLen) return;
    uint16_t qtype = (req[idx + 1] << 8) | req[idx + 2];
    idx += 5;
    if (idx + 16 > 512) return;

    uint8_t resp[512];
    memcpy(resp, req, idx);
    resp[2] = 0x81; resp[3] = 0x80;
    resp[8] = 0x00; resp[9] = 0x00;
    resp[10] = 0x00; resp[11] = 0x00;

    int outLen = idx;
    if (qtype == 1) {
        resp[6] = 0x00; resp[7] = 0x01;
        uint8_t ans[16] = {
            0xC0, 0x0C, 0x00, 0x01, 0x00, 0x01,
            0x00, 0x00, 0x00, 0x05, 0x00, 0x04,
            192, 168, 50, 1
        };
        memcpy(resp + idx, ans, 16);
        outLen += 16;
    } else {
        resp[6] = 0x00; resp[7] = 0x00;
    }

    dnsUdp.beginPacket(ip, port);
    dnsUdp.write(resp, outLen);
    dnsUdp.endPacket();
}

void handle_dns() {
    int rlen = upstreamDnsUdp.parsePacket();
    if (rlen >= 12 && rlen <= 512) {
        uint8_t rbuf[512];
        upstreamDnsUdp.read(rbuf, rlen);
        uint16_t txId = (rbuf[0] << 8) | rbuf[1];
        for (int i = 0; i < 8; i++) {
            if (dnsSlots[i].used && dnsSlots[i].txId == txId) {
                dnsUdp.beginPacket(dnsSlots[i].clientIp, dnsSlots[i].clientPort);
                dnsUdp.write(rbuf, rlen);
                dnsUdp.endPacket();
                dnsSlots[i].used = false;
                break;
            }
        }
    }

    int len = dnsUdp.parsePacket();
    if (len < 12 || len > 512) return;
    uint8_t buf[512];
    dnsUdp.read(buf, len);
    IPAddress cIp = dnsUdp.remoteIP();
    uint16_t cPort = dnsUdp.remotePort();

    uint8_t cMac[6];
    bool foundMac = getMacByIp(cIp, cMac);
    bool allowed = foundMac && isAuthorized(cMac);

    if (allowed && WiFi.status() == WL_CONNECTED) {
        unsigned long now = millis();
        int slot = -1;
        for (int i = 0; i < 8; i++) {
            if (!dnsSlots[i].used || now - dnsSlots[i].ts > 2000) { slot = i; break; }
        }
        if (slot >= 0) {
            dnsSlots[slot].used = true;
            dnsSlots[slot].txId = (buf[0] << 8) | buf[1];
            dnsSlots[slot].clientIp = cIp;
            dnsSlots[slot].clientPort = cPort;
            dnsSlots[slot].ts = now;

            IPAddress upDns = WiFi.dnsIP(0);
            if (upDns == IPAddress(0, 0, 0, 0) || upDns == IPAddress(192, 168, 50, 1)) {
                upDns = IPAddress(8, 8, 8, 8);
            }
            upstreamDnsUdp.beginPacket(upDns, 53);
            upstreamDnsUdp.write(buf, len);
            upstreamDnsUdp.endPacket();
        }
    } else {
        sendCaptiveDnsReply(buf, len, cIp, cPort);
    }
}

void handlePortalPage(const String& errMsg = "") {
    uint8_t cMac[6];
    bool found = getMacByIp(portalServer.client().remoteIP(), cMac);
    String macText = found ? macStr(cMac) : "-";

    portalServer.sendHeader("Cache-Control", "no-cache, no-store, must-revalidate");
    portalServer.setContentLength(CONTENT_LENGTH_UNKNOWN);
    portalServer.send(200, "text/html", "");
    portalServer.sendContent_P(R"rawliteral(<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#b9501f">
<title>Login Voucher — AXEN</title>
<style>
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{min-height:100vh;margin:0;display:flex;flex-direction:column;position:relative;overflow-x:hidden;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#fff;background:radial-gradient(ellipse at 28% 22%,#dd7a3f,#bd5522 42%,#7d300f 78%,#3b1507)}
.orbs{position:fixed;top:0;left:0;right:0;bottom:0;overflow:hidden;pointer-events:none;z-index:0}
.o{position:absolute;border-radius:50%;box-shadow:0 22px 34px rgba(0,0,0,.38),inset -10px -12px 22px rgba(0,0,0,.3);animation:fl 7s ease-in-out infinite}
.wd{background:repeating-linear-gradient(115deg,rgba(95,42,10,.2) 0 3px,transparent 3px 10px),radial-gradient(circle at 32% 28%,#f8d4a0,#d4914f 42%,#8d4a1b 78%,#4f2309)}
.bk{background:radial-gradient(circle at 32% 26%,#6a6a6a,#1d1d1d 52%,#050505)}
.wh{background:radial-gradient(circle at 32% 26%,#fff,#f0e2d8 55%,#c9b2a2);display:grid;place-items:center;color:#c9561f;font-weight:900;font-size:28px}
.ring{position:absolute;border-radius:50%;border:16px solid #141414;box-shadow:0 20px 30px rgba(0,0,0,.35),inset 0 0 0 3px rgba(255,255,255,.06);transform:rotate(-24deg) scaleY(.55)}
.a{width:clamp(80px,14vw,170px);height:clamp(80px,14vw,170px);top:9%;left:-26px}
.b{width:clamp(70px,11vw,130px);height:clamp(70px,11vw,130px);top:58%;right:-22px;animation-delay:-2s}
.c{width:clamp(54px,8vw,92px);height:clamp(54px,8vw,92px);bottom:7%;left:14%;animation-delay:-4s}
.d{width:clamp(44px,6vw,70px);height:clamp(44px,6vw,70px);top:20%;right:12%;animation-delay:-1s}
.e{width:clamp(120px,20vw,260px);height:clamp(120px,20vw,260px);bottom:-70px;left:-50px;animation-delay:-3s}
.ring{width:clamp(120px,18vw,230px);height:clamp(120px,18vw,230px);top:40%;left:3%}
@keyframes fl{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
.top{position:relative;z-index:1;padding:20px 22px 0}
.brand{display:inline-flex;align-items:center;gap:9px}
.brand svg{width:30px;height:30px;color:#fff}
.brand-name{font-size:19px;font-weight:800;letter-spacing:.14em}
main{position:relative;z-index:1;flex:1;display:flex;align-items:center;justify-content:center;padding:18px 16px}
.card{width:100%;max-width:420px;padding:28px 22px 22px;background:rgba(43,14,4,.46);border:1px solid rgba(255,255,255,.2);border-radius:28px;box-shadow:0 26px 60px rgba(0,0,0,.4);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
h1{margin:0;font-size:clamp(34px,9vw,46px);line-height:1.02;font-weight:900;letter-spacing:-.02em;text-transform:uppercase}
.sub{margin:12px 0 20px;color:#ffe6d6;font-size:14px;line-height:1.55}
.sub strong{color:#fff}
.err{display:flex;align-items:flex-start;gap:9px;margin:0 0 16px;padding:11px 14px;border-radius:16px;background:rgba(20,6,2,.6);border:1px solid rgba(255,190,160,.5);color:#ffd7c4;font-size:13px;line-height:1.45}
.err svg{width:17px;height:17px;flex:0 0 17px;margin-top:1px}
.lbl{display:block;margin:0 0 8px 4px;color:#fff;font-size:14px;font-weight:700}
.wrap{min-height:56px;display:flex;align-items:center;background:#fff6ee;border:2px solid transparent;border-radius:999px}
.wrap:focus-within{border-color:#141414;box-shadow:0 0 0 4px rgba(255,255,255,.28)}
.ico{width:52px;min-width:52px;display:grid;place-items:center;color:#b9501f}
.ico svg{width:21px;height:21px}
input{width:100%;min-width:0;height:52px;padding:0 4px 0 0;border:0;outline:0;background:transparent;color:#2b1206;font:inherit;font-size:18px;font-weight:800;letter-spacing:2px;text-transform:uppercase}
input::placeholder{color:#a98a78;font-weight:500;letter-spacing:0;font-size:15px}
.clr{width:40px;height:40px;flex:0 0 40px;margin-right:8px;display:grid;place-items:center;border:0;border-radius:50%;color:#8a5a40;background:transparent;cursor:pointer;opacity:0;pointer-events:none}
.clr.vis{opacity:1;pointer-events:auto}
.meta{display:flex;justify-content:space-between;margin:7px 6px 0;color:#ffd9c4;font-size:12px}
.btn{width:100%;min-height:56px;margin-top:18px;padding:12px 18px;display:flex;align-items:center;justify-content:center;gap:10px;border:0;border-radius:999px;color:#fff;background:#141110;box-shadow:0 12px 26px rgba(0,0,0,.35);font:inherit;font-size:16px;font-weight:800;cursor:pointer}
.btn:disabled{opacity:.85;cursor:wait}
.btn:focus-visible,.clr:focus-visible{outline:3px solid #fff;outline-offset:2px}
.spin{width:18px;height:18px;border:2.5px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:sp .7s linear infinite}
@keyframes sp{to{transform:rotate(360deg)}}
.notice{margin-top:18px;padding:12px 14px;border-radius:18px;border:1px solid rgba(255,255,255,.22);color:#ffe6d6;font-size:12.5px;line-height:1.6}
.notice strong{color:#fff}
footer{position:relative;z-index:1;padding:6px 16px 18px;text-align:center;color:#ffd2b8;font-size:11px;letter-spacing:.1em}
@media(min-width:860px){main{justify-content:flex-end;padding-right:9vw}.card{max-width:440px}}
@media(prefers-reduced-motion:reduce){.o{animation:none}}
</style>
</head>
<body>
<div class="orbs" aria-hidden="true">
<div class="o wd a"></div>
<div class="ring"></div>
<div class="o bk b"></div>
<div class="o wh c">%</div>
<div class="o wd d"></div>
<div class="o bk e"></div>
</div>
<header class="top">
<div class="brand">
<svg viewBox="0 0 48 48" fill="none"><path d="M5 17.5C15.8 7.9 32.2 7.9 43 17.5M11.5 24C18.6 17.7 29.4 17.7 36.5 24M18 30.5C21.5 27.4 26.5 27.4 30 30.5" stroke="currentColor" stroke-width="4.2" stroke-linecap="round"/><circle cx="24" cy="37" r="3.5" fill="currentColor"/></svg>
<div class="brand-name">AXEN</div>
</div>
</header>
<main>
<section class="card">
<h1>Selamat<br>datang</h1>
<p class="sub">Masukkan kode voucher untuk mengakses internet melalui <strong>)rawliteral");

    portalServer.sendContent(String(AP_SSID));
    portalServer.sendContent_P(R"rawliteral(</strong>.</p>)rawliteral");

    if (errMsg.length()) {
        portalServer.sendContent_P("<div class='err'><svg viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'><circle cx='12' cy='12' r='9'/><path d='M12 8v5m0 3h.01'/></svg><span>");
        portalServer.sendContent(errMsg);
        portalServer.sendContent_P("</span></div>");
    }

    portalServer.sendContent_P(R"rawliteral(
    <form id="vf" method="POST" action="/login">
      <label class="lbl" for="vc">Kode voucher</label>
      <div class="wrap">
        <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 8.5 15 3.8l5.5 13.7-11.5 4.7L3.5 8.5Z"/><path d="m7 7.1 1.3 3.2m2.3-4.4 1.3 3.2m2.3-4.4 1.3 3.2M6.4 14.2l8.8-3.6"/></svg></span>
        <input id="vc" type="text" name="code" placeholder="Contoh: ABC12345" maxlength="16" required autocomplete="off" autocapitalize="characters" spellcheck="false">
        <button class="clr" id="clr" type="button" aria-label="Hapus"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="m18 6-12 12M6 6l12 12"/></svg></button>
      </div>
      <div class="meta"><span>Masukkan kode voucher yang valid.</span><span id="cnt">0/16</span></div>
      <button class="btn" id="btn" type="submit"><span id="bt">Hubungkan Internet</span></button>
    </form>
    <div class="notice">
      MAC Perangkat: <strong>)rawliteral");

    portalServer.sendContent(macText);
    portalServer.sendContent_P(R"rawliteral(</strong><br>
      Belum punya voucher? Hubungi Admin WA <strong>0812-6398-2237</strong>
    </div>
  </section>
</main>
<footer>Powered by AXEN &bull; Secure network access</footer>
<script>
const i=document.getElementById('vc'),c=document.getElementById('clr'),n=document.getElementById('cnt'),f=document.getElementById('vf'),b=document.getElementById('btn'),t=document.getElementById('bt');
function u(){n.textContent=i.value.length+'/16';c.classList.toggle('vis',i.value.length>0)}
i.addEventListener('input',()=>{i.value=i.value.toUpperCase().replace(/\s+/g,'');u()});
c.addEventListener('click',()=>{i.value='';u();i.focus()});
f.addEventListener('submit',()=>{b.disabled=true;t.innerHTML='<span class="spin"></span> Memeriksa voucher...'});
u();
</script>
</body>
</html>)rawliteral");

    portalServer.sendContent("");
}

void handleCaptiveRedirect() {
    uint8_t cMac[6];
    bool found = getMacByIp(portalServer.client().remoteIP(), cMac);

    if (found && isAuthorized(cMac)) {
        String uri = portalServer.uri();
        if (uri == "/generate_204" || uri == "/gen_204") {
            portalServer.send(204, "text/plain", "");
            return;
        }
        if (uri == "/hotspot-detect.html") {
            portalServer.send(200, "text/html", "<HTML><HEAD><TITLE>Success</TITLE></HEAD><BODY>Success</BODY></HTML>");
            return;
        }
    }

    portalServer.sendHeader("Location", "http://192.168.50.1/login", true);
    portalServer.sendHeader("Cache-Control", "no-store");
    portalServer.send(302, "text/plain", "");
}

void handlePortalSubmit() {
    uint8_t cMac[6];
    if (!getMacByIp(portalServer.client().remoteIP(), cMac)) {
        handlePortalPage("MAC perangkat tidak terdeteksi.");
        return;
    }
    String macText = macStr(cMac);
    String rawCode = portalServer.arg("code");
    rawCode.trim();
    rawCode.toUpperCase();

    String code = "";
    for (unsigned int i = 0; i < rawCode.length(); i++) {
        char c = rawCode.charAt(i);
        if ((c >= 'A' && c <= 'Z') || (c >= '0' && c <= '9')) {
            code += c;
        }
    }

    if (code.length() == 0) {
        handlePortalPage("Masukkan kode voucher terlebih dahulu.");
        return;
    }

    if (!tlsMutex || xSemaphoreTake(tlsMutex, pdMS_TO_TICKS(5000)) != pdTRUE) {
        handlePortalPage("Server sedang sibuk, silakan klik Hubungkan lagi.");
        return;
    }

    int httpCode = -1;
    String resp = "";
    {
        WiFiClientSecure client;
        client.setInsecure();
        HTTPClient http;
        http.begin(client, apiUrl("/portal/verify"));
        http.addHeader("Content-Type", "application/json");
        http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
        http.addHeader("Connection", "close");
        http.setTimeout(5000);

        String payload = "{\"code\":\"" + code + "\",\"mac_address\":\"" + macText + "\"}";
        httpCode = http.POST(payload);
        if (httpCode > 0) resp = http.getString();
        http.end();
    }
    xSemaphoreGive(tlsMutex);

    if (httpCode == 200 && resp.indexOf("\"authorized\":true") >= 0) {
        grantTemporaryAllow(cMac);
        Serial.println("[PORTAL] Voucher " + code + " aktif untuk " + macText);
        String okHtml = "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'><meta name='theme-color' content='#b9501f'>"
        "<title>Akses Dibuka — AXEN</title><style>*{box-sizing:border-box}body{min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;padding:16px;font-family:system-ui,-apple-system,sans-serif;color:#fff;background:radial-gradient(ellipse at 28% 22%,#dd7a3f,#bd5522 42%,#7d300f 78%,#3b1507)}"
        ".card{width:100%;max-width:400px;padding:32px 24px;border-radius:28px;background:rgba(43,14,4,.5);border:1px solid rgba(255,255,255,.22);box-shadow:0 26px 60px rgba(0,0,0,.4);text-align:center}"
        ".badge{width:64px;height:64px;margin:0 auto 16px;border-radius:50%;background:#141110;color:#fff;display:grid;place-items:center;box-shadow:0 12px 24px rgba(0,0,0,.35)}"
        "h2{margin:0 0 10px;font-size:28px;line-height:1.05;font-weight:900;text-transform:uppercase}p{color:#ffe6d6;font-size:14px;line-height:1.6;margin:0}strong{color:#fff}</style></head><body>"
        "<div class='card'><div class='badge'><svg width='30' height='30' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'><path d='m5 13 4 4L19 7'/></svg></div>"
        "<h2>Akses internet aktif</h2>"
        "<p>Voucher <strong>" + code + "</strong> berhasil diaktifkan untuk perangkat <strong>" + macText + "</strong>.<br><br>Silakan tutup halaman ini dan mulai berselancar.</p></div></body></html>";
        portalServer.send(200, "text/html", okHtml);
    } else if (httpCode <= 0) {
        handlePortalPage("Gagal terhubung ke server verifikasi. Coba beberapa detik lagi.");
    } else {
        String serverMsg = "Kode voucher tidak valid atau sudah kedaluwarsa.";
        int mIdx = resp.indexOf("\"message\":\"");
        if (mIdx >= 0) {
            int start = mIdx + 11;
            int end = resp.indexOf("\"", start);
            if (end > start) {
                serverMsg = resp.substring(start, end);
            }
        }
        handlePortalPage(serverMsg);
    }
}

void portal_task(void*) {
    for (;;) {
        handle_dns();
        portalServer.handleClient();
        vTaskDelay(pdMS_TO_TICKS(5));
    }
}

void setup_captive_portal() {
    dnsUdp.begin(53);
    upstreamDnsUdp.begin(0);

    portalServer.on("/", HTTP_GET, handleCaptiveRedirect);
    portalServer.on("/generate_204", HTTP_GET, handleCaptiveRedirect);
    portalServer.on("/gen_204", HTTP_GET, handleCaptiveRedirect);
    portalServer.on("/hotspot-detect.html", HTTP_GET, handleCaptiveRedirect);
    portalServer.on("/connecttest.txt", HTTP_GET, handleCaptiveRedirect);
    portalServer.on("/ncsi.txt", HTTP_GET, handleCaptiveRedirect);
    portalServer.on("/login", HTTP_GET, []() { handlePortalPage(); });
    portalServer.on("/login", HTTP_POST, handlePortalSubmit);
    portalServer.on("/portal-fallback", HTTP_GET, []() { handlePortalPage(); });
    portalServer.on("/portal-fallback", HTTP_POST, handlePortalSubmit);
    portalServer.onNotFound(handleCaptiveRedirect);
    portalServer.begin();

    xTaskCreate(portal_task, "portal", 12288, NULL, 1, NULL);
    Serial.println("[PORTAL] Captive Portal Voucher HTTP (80) & DNS (53) aktif");
}

// ===================== SNIFFER 802.11 =====================
void wifi_sniffer_cb(void* buf, wifi_promiscuous_pkt_type_t type) {
    if (!buf) return;
    const wifi_promiscuous_pkt_t* ppkt = (const wifi_promiscuous_pkt_t*)buf;
    const uint8_t* f = ppkt->payload;
    int len = ppkt->rx_ctrl.sig_len;
    if (len < 24) return;

    if (type == WIFI_PKT_DATA) {
        if ((f[0] & 0x0C) != 0x08) return;
        if ((f[1] & 0x03) != 0x01) return;
        if (memcmp(&f[4], ap_mac, 6) != 0) return;
        talker_hit(&f[10]);
        return;
    }
    if (type != WIFI_PKT_MGMT) return;

    uint8_t subtype = f[0] & 0xFC;
    const uint8_t* a1 = &f[4];
    const uint8_t* a2 = &f[10];
    const uint8_t* a3 = &f[16];
    bool toOurAp = memcmp(a1, ap_mac, 6) == 0;
    bool ourNet = toOurAp || memcmp(a3, ap_mac, 6) == 0 || (ap_bssid_locked && memcmp(a3, ap_bssid, 6) == 0);

    if (subtype == 0xC0 || subtype == 0xA0) {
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
    ping_config.interval_ms = 200;
    ping_config.timeout_ms = 200;
    ping_config.task_stack_size = 4096;
    esp_ping_callbacks_t cbs = {};
    cbs.on_ping_success = on_ping_success;
    cbs.on_ping_timeout = on_ping_timeout;
    esp_ping_handle_t ping;
    esp_ping_new_session(&ping_config, &cbs, &ping);
    esp_ping_start(ping);
}

// ===================== CEK SERVER TARGET & KEBIJAKAN =====================
const unsigned long TARGET_REFRESH_MS = 30000;
const unsigned long POLICY_REFRESH_MS = 5000;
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
    if (!tlsMutex || xSemaphoreTake(tlsMutex, pdMS_TO_TICKS(2000)) != pdTRUE) return;
    String body = "";
    {
        WiFiClientSecure client;
        client.setInsecure();
        HTTPClient http;
        http.begin(client, apiUrl("/node/targets"));
        http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
        http.addHeader("Connection", "close");
        http.setTimeout(4000);
        if (http.GET() == 200) body = http.getString();
        http.end();
    }
    xSemaphoreGive(tlsMutex);

    if (body.isEmpty()) return;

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
            if (isBlocked(list.sta[i].mac)) continue;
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
        if (pps < 100) continue;
        if (!ff) flood += ",";
        ff = false;
        flood += "{\"m\":\"" + macStr(talkers[i].mac) + "\",\"p\":" + String(pps) + "}";
    }
    flood += "]";

    String payload = "{\"clients\":" + clients + ",\"denied\":" + drain_denied_json() +
    ",\"auth_pps\":" + String(auth_pps) + ",\"flood\":" + flood;
    if (has_auth_mac && auth_pps > 0) payload += ",\"auth_mac\":\"" + macStrV(auth_mac, true) + "\"";
    payload += "}";

    if (!tlsMutex || xSemaphoreTake(tlsMutex, pdMS_TO_TICKS(1000)) != pdTRUE) return;
    {
        WiFiClientSecure client;
        client.setInsecure();
        HTTPClient http;
        http.begin(client, apiUrl("/node/clients"));
        http.addHeader("Content-Type", "application/json");
        http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
        http.addHeader("Connection", "close");
        http.setTimeout(3500);
        int code = http.POST(payload);
        if (code == 401) Serial.println("[CLIENTS] Token ditolak (401)");
        else if (code == 422) Serial.println("[CLIENTS] Validasi ditolak (422)");
        http.end();
    }
    xSemaphoreGive(tlsMutex);
}

// ===================== SETUP =====================
void setup() {
    Serial.begin(115200);
    tlsMutex = xSemaphoreCreateMutex();
    prefs.begin("router", false);

    String saved = prefs.getString("pol", "");
    if (saved.length() && apply_policy(saved)) {
        last_policy_body = saved;
        Serial.printf("[POLICY] Dimuat dari flash: mode=%d max=%d\n", policy_mode, policy_max);
    }

    WiFi.onEvent(onWifiEvent);
    WiFi.mode(WIFI_AP_STA);
    WiFi.setTxPower(WIFI_POWER_15dBm); // Tahan lonjakan arus agar bebas brownout di USB laptop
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

    WiFi.softAPConfig(IPAddress(192, 168, 50, 1), IPAddress(192, 168, 50, 1), IPAddress(255, 255, 255, 0));
    int ch = WiFi.status() == WL_CONNECTED ? WiFi.channel() : 1;
    if (!WiFi.softAP(AP_SSID, AP_PASS, ch, AP_HIDDEN, AP_HW_MAX_CLIENTS)) Serial.println("softAP GAGAL");
    WiFi.softAPmacAddress(ap_mac);
    Serial.println("AP: " + String(AP_SSID) + "  BSSID " + macStr(ap_mac) + "  IP 192.168.50.1");

    apply_dns_and_nat();
    setup_captive_portal();
    setup_radio_monitors();
    if (WiFi.status() == WL_CONNECTED) setup_ping_gateway();

    xTaskCreate(enforce_task, "enforce", 4096, NULL, 2, &enforce_handle);
    xTaskCreate(check_task, "check", 8192, NULL, 1, NULL);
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

    if (millis() - last_uplink_check > 5000) {
        last_uplink_check = millis();
        if (WiFi.status() != WL_CONNECTED) WiFi.reconnect();
        install_ap_filter();
        Serial.printf("[STATUS] uplink=%d mode=%d izin=%d klien=%d heap=%u\n",
                      WiFi.status() == WL_CONNECTED, policy_mode, allow_n,
                      WiFi.softAPgetStationNum(), (unsigned)ESP.getFreeHeap());
    }
    if (uplink_got_ip) {
        uplink_got_ip = false;
        if (WiFi.BSSID() != nullptr) { memcpy(ap_bssid, WiFi.BSSID(), 6); ap_bssid_locked = true; }
        apply_dns_and_nat();
    }
    if (WiFi.status() == WL_CONNECTED && millis() - last_report >= 3500) {
        last_report = millis();
        report_clients();
    }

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

    if (millis() - last_send >= 1800) {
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

        if (WiFi.status() == WL_CONNECTED && tlsMutex && xSemaphoreTake(tlsMutex, pdMS_TO_TICKS(1000)) == pdTRUE) {
            WiFiClientSecure client;
            client.setInsecure();
            HTTPClient http;
            http.begin(client, apiUrl("/wifi-sensing"));
            http.addHeader("Content-Type", "application/json");
            http.addHeader("Authorization", String("Bearer ") + NODE_TOKEN);
            http.addHeader("Connection", "close");
            http.setTimeout(3000);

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
                Serial.printf("OK | GW:%.1fms Loss:%.0f%% | Mode:%s | Izin:%d | Klien:%d\n",
                              last_gw_rtt, loss_pct,
                              policy_mode == MODE_ALLOWLIST ? "ALLOWLIST" : (policy_mode == MODE_BLOCKLIST ? "BLOCKLIST" : "OPEN"),
                              allow_n, WiFi.softAPgetStationNum());
            } else {
                Serial.println("Gagal kirim: " + http.errorToString(httpCode));
            }
            if (httpCode == 401) Serial.println("Token ditolak (401): cek NODE_TOKEN / status node di dasbor.");
            if (httpCode == 429) Serial.println("Terlalu cepat (429): server membatasi laju kiriman.");
            http.end();
            xSemaphoreGive(tlsMutex);
        }
    }
}
