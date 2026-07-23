use flate2::read::GzDecoder;
use futures_util::{stream, StreamExt};
use reqwest::{header::RANGE, Client};
use serde::{Deserialize, Serialize};
use serde_json::Value;
use sha2::{Digest, Sha256};
use std::{
    collections::{BTreeMap, HashMap},
    env,
    fs,
    io::{Read, Write},
    path::{Component, Path, PathBuf},
    process::{Command, Stdio},
    sync::{
        atomic::{AtomicBool, AtomicU64, AtomicUsize, Ordering},
        Arc, Mutex,
    },
    time::{Duration, Instant, SystemTime, UNIX_EPOCH},
};
use sysinfo::System;
use tauri::{AppHandle, Emitter, Manager, State};
use tokio::io::AsyncWriteExt;
use uuid::Uuid;

const KEYRING_SERVICE: &str = "DeepWorld Launcher";
const MAX_ACCOUNTS: usize = 5;
const MAX_API_RESPONSE: u64 = 12 * 1024 * 1024;
const MAX_MANIFEST_FILES: usize = 150_000;
const MAX_LOG_BYTES: usize = 2_000_000;

#[derive(Default)]
struct LauncherState {
    cancellations: Mutex<HashMap<String, Arc<AtomicBool>>>,
    running_games: Mutex<HashMap<String, u32>>,
}

#[derive(Debug, Serialize, Deserialize)]
struct ApiResponse {
    status: u16,
    body: Value,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct User {
    id: u64,
    username: String,
    email: String,
    role: String,
    avatar_url: String,
    balance: i64,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct TokenPair {
    access_token: String,
    refresh_token: String,
    expires_in: u64,
    access_expires_at: String,
    refresh_expires_at: String,
    device_id: String,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct StoredAccount {
    user: User,
    tokens: TokenPair,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct AccountSummary {
    user_id: u64,
    username: String,
    avatar_url: String,
}

#[derive(Debug, Serialize, Deserialize)]
struct LauncherIdentity {
    device_id: String,
    device_name: String,
    platform: String,
    app_version: String,
    app_data_dir: String,
}

#[derive(Debug, Serialize, Deserialize)]
struct SystemInfoPayload {
    platform: String,
    os_name: String,
    os_version: String,
    architecture: String,
    total_memory_mb: u64,
    available_memory_mb: u64,
    app_data_dir: String,
    game_root: String,
    log_dir: String,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
#[serde(default)]
struct LauncherSettings {
    memory_mb: u32,
    channel: String,
    java_path: String,
    game_root: String,
    close_on_launch: bool,
    minimize_on_launch: bool,
    auto_repair: bool,
    auto_update: bool,
    show_game_console: bool,
    download_threads: usize,
    download_limit_mbps: u64,
}

impl Default for LauncherSettings {
    fn default() -> Self {
        Self {
            memory_mb: 8192,
            channel: "stable".into(),
            java_path: String::new(),
            game_root: String::new(),
            close_on_launch: false,
            minimize_on_launch: true,
            auto_repair: true,
            auto_update: true,
            show_game_console: false,
            download_threads: 4,
            download_limit_mbps: 0,
        }
    }
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct ManifestFile {
    path: String,
    url: String,
    #[serde(default)]
    mirrors: Vec<String>,
    size: u64,
    sha256: String,
    #[serde(default)]
    executable: bool,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct RuntimePackage {
    url: String,
    #[serde(default)]
    mirrors: Vec<String>,
    sha256: String,
    size: u64,
    archive: String,
    executable: String,
}

#[derive(Debug, Serialize, Deserialize, Clone, Default)]
struct JavaDefinition {
    #[serde(default = "default_java_major")]
    major: u32,
    #[serde(default)]
    vendor: String,
    #[serde(default)]
    packages: BTreeMap<String, RuntimePackage>,
}

fn default_java_major() -> u32 { 21 }

#[derive(Debug, Serialize, Deserialize, Clone, Default)]
struct LaunchDefinition {
    #[serde(default)]
    main_class: String,
    #[serde(default)]
    classpath: Vec<String>,
    #[serde(default)]
    jvm_args: Vec<String>,
    #[serde(default)]
    game_args: Vec<String>,
    #[serde(default = "default_working_directory")]
    working_directory: String,
    #[serde(default)]
    natives_directory: String,
    #[serde(default)]
    environment: BTreeMap<String, String>,
}

fn default_working_directory() -> String { ".".into() }

#[derive(Debug, Serialize, Deserialize, Clone)]
struct ModpackManifest {
    schema: u8,
    slug: String,
    version: String,
    channel: String,
    #[serde(default)]
    java: JavaDefinition,
    files: Vec<ManifestFile>,
    #[serde(default)]
    delete: Vec<String>,
    #[serde(default)]
    launch: LaunchDefinition,
    #[serde(default)]
    total_files: usize,
    #[serde(default)]
    total_size: u64,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct InstallProgress {
    slug: String,
    phase: String,
    current_file: String,
    completed_files: usize,
    total_files: usize,
    processed_bytes: u64,
    total_bytes: u64,
    speed_bytes_per_second: u64,
    eta_seconds: Option<u64>,
    percent: f64,
    message: String,
}

#[derive(Debug, Serialize, Deserialize)]
struct VerifyResult {
    valid: bool,
    changed_files: usize,
    missing_files: usize,
    corrupted_files: usize,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct InstalledEntry {
    version: String,
    channel: String,
    installed_at: String,
    #[serde(default)]
    last_played_at: String,
    #[serde(default)]
    manifest_sha256: String,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct JavaStatus {
    available: bool,
    path: String,
    source: String,
    version: String,
    major: u32,
    required_major: u32,
    compatible: bool,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct RuntimeMetadata {
    executable: String,
    version: String,
    major: u32,
    installed_at: String,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct GameStatusEvent {
    slug: String,
    state: String,
    pid: Option<u32>,
    exit_code: Option<i32>,
    log_path: Option<String>,
    message: Option<String>,
}

#[derive(Debug, Serialize, Deserialize, Clone)]
struct LauncherRelease {
    version: String,
    channel: String,
    platform: String,
    title: String,
    changelog: String,
    download_url: String,
    sha256: String,
    size: u64,
    mandatory: bool,
    minimum_supported_version: String,
    published_at: String,
}

fn site_origin() -> &'static str {
    option_env!("DEEPWORLD_SITE_ORIGIN").unwrap_or("https://deepworld.site")
}

fn api_base() -> String {
    format!("{}/api/launcher/v1", site_origin().trim_end_matches('/'))
}

fn now_timestamp() -> u64 {
    SystemTime::now().duration_since(UNIX_EPOCH).unwrap_or_default().as_secs()
}

fn launcher_platform() -> String {
    match (env::consts::OS, env::consts::ARCH) {
        ("windows", "x86_64") => "windows-x64".into(),
        ("windows", "aarch64") => "windows-arm64".into(),
        ("linux", "x86_64") => "linux-x64".into(),
        ("linux", "aarch64") => "linux-arm64".into(),
        ("macos", "x86_64") => "macos-x64".into(),
        ("macos", "aarch64") => "macos-arm64".into(),
        (os, arch) => format!("{os}-{arch}"),
    }
}

fn app_data_dir(app: &AppHandle) -> Result<PathBuf, String> {
    let path = app.path().app_data_dir().map_err(|e| e.to_string())?;
    fs::create_dir_all(&path).map_err(|e| e.to_string())?;
    Ok(path)
}

fn config_dir(app: &AppHandle) -> Result<PathBuf, String> {
    let path = app.path().app_config_dir().map_err(|e| e.to_string())?;
    fs::create_dir_all(&path).map_err(|e| e.to_string())?;
    Ok(path)
}

fn logs_dir(app: &AppHandle) -> Result<PathBuf, String> {
    let path = app.path().app_log_dir().map_err(|e| e.to_string())?;
    fs::create_dir_all(&path).map_err(|e| e.to_string())?;
    Ok(path)
}

fn runtimes_root(app: &AppHandle) -> Result<PathBuf, String> {
    let path = app_data_dir(app)?.join("runtimes");
    fs::create_dir_all(&path).map_err(|e| e.to_string())?;
    Ok(path)
}

fn settings_path(app: &AppHandle) -> Result<PathBuf, String> {
    Ok(config_dir(app)?.join("settings.json"))
}

fn read_json<T: serde::de::DeserializeOwned>(path: &Path) -> Result<T, String> {
    let content = fs::read_to_string(path).map_err(|e| e.to_string())?;
    serde_json::from_str(&content).map_err(|e| e.to_string())
}

fn write_json<T: Serialize>(path: &Path, value: &T) -> Result<(), String> {
    if let Some(parent) = path.parent() {
        fs::create_dir_all(parent).map_err(|e| e.to_string())?;
    }
    let temporary = path.with_extension(format!("{}.tmp", path.extension().and_then(|v| v.to_str()).unwrap_or("json")));
    let data = serde_json::to_vec_pretty(value).map_err(|e| e.to_string())?;
    fs::write(&temporary, data).map_err(|e| e.to_string())?;
    if path.exists() { fs::remove_file(path).map_err(|e| e.to_string())?; }
    fs::rename(temporary, path).map_err(|e| e.to_string())
}

fn safe_join(base: &Path, relative: &str) -> Result<PathBuf, String> {
    let normalized = relative.replace('\\', "/");
    let path = Path::new(&normalized);
    if normalized.is_empty() || path.is_absolute() {
        return Err("Некорректный путь файла.".into());
    }
    for component in path.components() {
        if matches!(component, Component::ParentDir | Component::RootDir | Component::Prefix(_)) {
            return Err("Путь выходит за пределы каталога сборки.".into());
        }
    }
    Ok(base.join(path))
}

fn hash_file(path: &Path) -> Result<String, String> {
    let mut file = fs::File::open(path).map_err(|e| e.to_string())?;
    let mut hasher = Sha256::new();
    let mut buffer = [0_u8; 1024 * 256];
    loop {
        let count = file.read(&mut buffer).map_err(|e| e.to_string())?;
        if count == 0 { break; }
        hasher.update(&buffer[..count]);
    }
    Ok(hex::encode(hasher.finalize()))
}

fn validate_hash(value: &str) -> bool {
    value.len() == 64 && value.chars().all(|c| c.is_ascii_hexdigit())
}

fn validate_url(value: &str) -> Result<String, String> {
    if value.starts_with('/') {
        return Ok(format!("{}{}", site_origin().trim_end_matches('/'), value));
    }
    if value.starts_with("https://") {
        return Ok(value.to_string());
    }
    Err("Разрешены только HTTPS-ссылки.".into())
}

fn api_url(path: &str) -> Result<String, String> {
    if !path.starts_with('/') || path.contains('\\') || path.contains("://") || path.contains("..") {
        return Err("Некорректный путь API.".into());
    }
    Ok(format!("{}{}", api_base(), path))
}

fn load_settings_internal(app: &AppHandle) -> LauncherSettings {
    let path = settings_path(app).ok();
    if let Some(path) = path {
        if path.exists() {
            if let Ok(value) = read_json::<LauncherSettings>(&path) { return value; }
        }
    }
    LauncherSettings::default()
}

fn normalize_settings(app: &AppHandle, mut settings: LauncherSettings) -> Result<LauncherSettings, String> {
    if !["stable", "beta", "alpha"].contains(&settings.channel.as_str()) {
        settings.channel = "stable".into();
    }
    let mut system = System::new_all();
    system.refresh_memory();
    let total_mb = (system.total_memory() / 1024 / 1024).max(4096);
    let max_memory = ((total_mb as f64 * 0.8) as u32).clamp(4096, 65536);
    settings.memory_mb = settings.memory_mb.clamp(2048, max_memory);
    settings.download_threads = settings.download_threads.clamp(1, 8);
    settings.download_limit_mbps = settings.download_limit_mbps.min(1000);
    settings.java_path = settings.java_path.trim().to_string();
    settings.game_root = settings.game_root.trim().to_string();
    if !settings.game_root.is_empty() {
        let path = PathBuf::from(&settings.game_root);
        if !path.is_absolute() { return Err("Каталог модпаков должен быть абсолютным путём.".into()); }
        fs::create_dir_all(&path).map_err(|e| format!("Не удалось открыть каталог модпаков: {e}"))?;
        settings.game_root = path.to_string_lossy().into_owned();
    } else {
        settings.game_root = app_data_dir(app)?.join("modpacks").to_string_lossy().into_owned();
    }
    Ok(settings)
}

fn modpacks_root(app: &AppHandle) -> Result<PathBuf, String> {
    let settings = normalize_settings(app, load_settings_internal(app))?;
    let path = PathBuf::from(settings.game_root);
    fs::create_dir_all(&path).map_err(|e| e.to_string())?;
    Ok(path)
}

fn accounts_index_path(app: &AppHandle) -> Result<PathBuf, String> {
    Ok(config_dir(app)?.join("accounts.json"))
}

fn read_account_index(app: &AppHandle) -> Result<Vec<AccountSummary>, String> {
    let path = accounts_index_path(app)?;
    if !path.exists() { return Ok(vec![]); }
    read_json(&path)
}

fn validate_manifest(manifest: &ModpackManifest) -> Result<(), String> {
    if manifest.schema != 2 || manifest.slug.is_empty() || manifest.version.is_empty() {
        return Err("Лаунчер поддерживает только manifest schema=2.".into());
    }
    if !manifest.slug.chars().all(|c| c.is_ascii_lowercase() || c.is_ascii_digit() || c == '-') {
        return Err("Некорректный slug сборки.".into());
    }
    if manifest.files.len() > MAX_MANIFEST_FILES { return Err("Слишком много файлов в манифесте.".into()); }
    if manifest.java.major < 8 || manifest.java.major > 30 { return Err("Некорректная версия Java.".into()); }
    if manifest.launch.main_class.trim().is_empty() { return Err("В манифесте отсутствует launch.main_class.".into()); }
    safe_join(Path::new("."), &manifest.launch.working_directory)?;
    if !manifest.launch.natives_directory.is_empty() { safe_join(Path::new("."), &manifest.launch.natives_directory)?; }
    for item in &manifest.launch.classpath { safe_join(Path::new("."), item)?; }
    for file in &manifest.files {
        safe_join(Path::new("."), &file.path)?;
        if !validate_hash(&file.sha256) { return Err(format!("Некорректная контрольная сумма: {}", file.path)); }
        validate_url(&file.url)?;
        for mirror in &file.mirrors { validate_url(mirror)?; }
    }
    for relative in &manifest.delete { safe_join(Path::new("."), relative)?; }
    for package in manifest.java.packages.values() {
        if !validate_hash(&package.sha256) { return Err("Некорректная контрольная сумма Java.".into()); }
        if !["zip", "tar.gz"].contains(&package.archive.as_str()) { return Err("Поддерживаются Java-архивы zip и tar.gz.".into()); }
        validate_url(&package.url)?;
        for mirror in &package.mirrors { validate_url(mirror)?; }
        safe_join(Path::new("."), &package.executable)?;
    }
    Ok(())
}

fn emit_progress(app: &AppHandle, progress: InstallProgress) {
    let _ = app.emit("launcher-progress", progress);
}

fn progress_payload(
    slug: &str,
    phase: &str,
    current_file: &str,
    completed_files: usize,
    total_files: usize,
    processed_bytes: u64,
    total_bytes: u64,
    started: Instant,
    message: &str,
) -> InstallProgress {
    let elapsed = started.elapsed().as_secs_f64().max(0.001);
    let speed = (processed_bytes as f64 / elapsed) as u64;
    let remaining = total_bytes.saturating_sub(processed_bytes);
    let eta = if speed > 0 { Some(remaining / speed) } else { None };
    let percent = if total_bytes > 0 { (processed_bytes.min(total_bytes) as f64 / total_bytes as f64) * 100.0 } else if total_files > 0 { (completed_files as f64 / total_files as f64) * 100.0 } else { 0.0 };
    InstallProgress {
        slug: slug.into(), phase: phase.into(), current_file: current_file.into(), completed_files, total_files,
        processed_bytes: processed_bytes.min(total_bytes.max(processed_bytes)), total_bytes, speed_bytes_per_second: speed,
        eta_seconds: eta, percent: percent.clamp(0.0, 100.0), message: message.into(),
    }
}

fn cancellation_token(state: &LauncherState, slug: &str) -> Result<Arc<AtomicBool>, String> {
    let mut operations = state.cancellations.lock().map_err(|_| "Не удалось открыть состояние операций.")?;
    if operations.contains_key(slug) { return Err("Операция для этой сборки уже выполняется.".into()); }
    let token = Arc::new(AtomicBool::new(false));
    operations.insert(slug.to_string(), token.clone());
    Ok(token)
}

fn clear_cancellation(state: &LauncherState, slug: &str) {
    if let Ok(mut operations) = state.cancellations.lock() { operations.remove(slug); }
}

async fn download_verified<F>(
    client: &Client,
    urls: Vec<String>,
    target: &Path,
    expected_sha256: &str,
    expected_size: u64,
    limit_mbps: u64,
    cancel: Arc<AtomicBool>,
    on_chunk: F,
) -> Result<(), String>
where
    F: Fn(u64) + Send + Sync,
{
    if let Some(parent) = target.parent() { tokio::fs::create_dir_all(parent).await.map_err(|e| e.to_string())?; }
    let suffix = target.extension().and_then(|value| value.to_str()).unwrap_or("file");
    let temporary = target.with_extension(format!("{suffix}.dwpart"));
    let mut last_error = "Не удалось скачать файл.".to_string();

    for raw_url in urls {
        let url = validate_url(&raw_url)?;
        for attempt in 0..3 {
            if cancel.load(Ordering::Relaxed) { return Err("Операция отменена пользователем.".into()); }
            let mut existing = tokio::fs::metadata(&temporary).await.map(|meta| meta.len()).unwrap_or(0);
            if expected_size > 0 && existing > expected_size { let _ = tokio::fs::remove_file(&temporary).await; existing = 0; }
            let mut request = client.get(&url);
            if existing > 0 { request = request.header(RANGE, format!("bytes={existing}-")); }
            let response = match request.send().await {
                Ok(response) => response,
                Err(error) => {
                    last_error = format!("{url}: {error}");
                    tokio::time::sleep(Duration::from_millis(350 * (attempt + 1) as u64)).await;
                    continue;
                }
            };
            let partial = response.status() == reqwest::StatusCode::PARTIAL_CONTENT && existing > 0;
            if !response.status().is_success() && !partial {
                last_error = format!("{url}: HTTP {}", response.status());
                if response.status().is_client_error() { break; }
                tokio::time::sleep(Duration::from_millis(350 * (attempt + 1) as u64)).await;
                continue;
            }
            if !partial { existing = 0; }
            let mut output = if partial {
                tokio::fs::OpenOptions::new().create(true).append(true).open(&temporary).await.map_err(|e| e.to_string())?
            } else {
                tokio::fs::File::create(&temporary).await.map_err(|e| e.to_string())?
            };
            let mut stream = response.bytes_stream();
            let started = Instant::now();
            let mut session_bytes = 0_u64;
            let mut failed = None;
            while let Some(chunk) = stream.next().await {
                if cancel.load(Ordering::Relaxed) { return Err("Операция отменена пользователем.".into()); }
                match chunk {
                    Ok(bytes) => {
                        if let Err(error) = output.write_all(&bytes).await { failed = Some(error.to_string()); break; }
                        session_bytes += bytes.len() as u64;
                        on_chunk(bytes.len() as u64);
                        if limit_mbps > 0 {
                            let limit_bps = limit_mbps.saturating_mul(125_000).max(1);
                            let expected = Duration::from_secs_f64(session_bytes as f64 / limit_bps as f64);
                            if expected > started.elapsed() { tokio::time::sleep(expected - started.elapsed()).await; }
                        }
                    }
                    Err(error) => { failed = Some(error.to_string()); break; }
                }
            }
            if let Some(error) = failed {
                last_error = format!("{url}: {error}");
                tokio::time::sleep(Duration::from_millis(350 * (attempt + 1) as u64)).await;
                continue;
            }
            output.flush().await.map_err(|e| e.to_string())?;
            drop(output);
            let final_size = tokio::fs::metadata(&temporary).await.map_err(|e| e.to_string())?.len();
            if expected_size > 0 && final_size != expected_size {
                last_error = format!("Размер файла не совпал: ожидалось {expected_size}, получено {final_size}.");
                let _ = tokio::fs::remove_file(&temporary).await;
                continue;
            }
            let actual = hash_file(&temporary)?;
            if !actual.eq_ignore_ascii_case(expected_sha256) {
                last_error = "Контрольная сумма загруженного файла не совпала.".into();
                let _ = tokio::fs::remove_file(&temporary).await;
                continue;
            }
            if target.exists() { tokio::fs::remove_file(target).await.map_err(|e| e.to_string())?; }
            tokio::fs::rename(&temporary, target).await.map_err(|e| e.to_string())?;
            return Ok(());
        }
    }
    Err(last_error)
}

fn recursive_find_suffix(root: &Path, suffix: &str) -> Option<PathBuf> {
    let suffix = suffix.replace('\\', "/").to_lowercase();
    let entries = fs::read_dir(root).ok()?;
    for entry in entries.flatten() {
        let path = entry.path();
        if path.is_dir() {
            if let Some(found) = recursive_find_suffix(&path, &suffix) { return Some(found); }
        } else {
            let relative = path.strip_prefix(root).ok().map(|p| p.to_string_lossy().replace('\\', "/").to_lowercase()).unwrap_or_default();
            let full = path.to_string_lossy().replace('\\', "/").to_lowercase();
            if relative.ends_with(&suffix) || full.ends_with(&suffix) { return Some(path); }
        }
    }
    None
}

fn extract_archive(archive_path: &Path, destination: &Path, archive_type: &str) -> Result<(), String> {
    fs::create_dir_all(destination).map_err(|e| e.to_string())?;
    match archive_type {
        "zip" => {
            let file = fs::File::open(archive_path).map_err(|e| e.to_string())?;
            let mut archive = zip::ZipArchive::new(file).map_err(|e| e.to_string())?;
            for index in 0..archive.len() {
                let mut item = archive.by_index(index).map_err(|e| e.to_string())?;
                let Some(relative) = item.enclosed_name().map(|path| path.to_owned()) else { continue; };
                let output = destination.join(relative);
                if item.is_dir() {
                    fs::create_dir_all(&output).map_err(|e| e.to_string())?;
                } else {
                    if let Some(parent) = output.parent() { fs::create_dir_all(parent).map_err(|e| e.to_string())?; }
                    let mut file = fs::File::create(&output).map_err(|e| e.to_string())?;
                    std::io::copy(&mut item, &mut file).map_err(|e| e.to_string())?;
                }
                #[cfg(unix)]
                if let Some(mode) = item.unix_mode() {
                    use std::os::unix::fs::PermissionsExt;
                    let _ = fs::set_permissions(&output, fs::Permissions::from_mode(mode));
                }
            }
        }
        "tar.gz" => {
            let file = fs::File::open(archive_path).map_err(|e| e.to_string())?;
            let decoder = GzDecoder::new(file);
            let mut archive = tar::Archive::new(decoder);
            for entry in archive.entries().map_err(|e| e.to_string())? {
                let mut entry = entry.map_err(|e| e.to_string())?;
                entry.unpack_in(destination).map_err(|e| e.to_string())?;
            }
        }
        _ => return Err("Неподдерживаемый формат Java-архива.".into()),
    }
    Ok(())
}

fn normalize_java_executable(value: &str) -> PathBuf {
    let path = PathBuf::from(value);
    if path.is_dir() {
        #[cfg(target_os = "windows")]
        return path.join("bin").join("javaw.exe");
        #[cfg(not(target_os = "windows"))]
        return path.join("bin").join("java");
    }
    path
}

fn inspect_java(path: &Path, required_major: u32, source: &str) -> JavaStatus {
    let mut result = JavaStatus {
        available: false, path: path.to_string_lossy().into_owned(), source: source.into(), version: String::new(),
        major: 0, required_major, compatible: false,
    };
    let output = Command::new(path).arg("-version").output();
    let Ok(output) = output else { return result; };
    let text = String::from_utf8_lossy(if output.stderr.is_empty() { &output.stdout } else { &output.stderr }).to_string();
    let first = text.lines().next().unwrap_or("Java").trim().to_string();
    let version_token = first.split('"').nth(1).unwrap_or("");
    let major = if version_token.starts_with("1.") {
        version_token.split('.').nth(1).and_then(|v| v.parse().ok()).unwrap_or(0)
    } else {
        version_token.split(['.', '-']).next().and_then(|v| v.parse().ok()).unwrap_or(0)
    };
    result.available = output.status.success() || !first.is_empty();
    result.version = first;
    result.major = major;
    result.compatible = result.available && major == required_major;
    result
}

fn runtime_metadata_path(app: &AppHandle, major: u32) -> Result<PathBuf, String> {
    Ok(runtimes_root(app)?.join(format!("java-{major}-{}", launcher_platform())).join("runtime.json"))
}

fn bundled_java_status(app: &AppHandle, required_major: u32) -> Option<JavaStatus> {
    let path = runtime_metadata_path(app, required_major).ok()?;
    if !path.exists() { return None; }
    let metadata = read_json::<RuntimeMetadata>(&path).ok()?;
    Some(inspect_java(Path::new(&metadata.executable), required_major, "bundled"))
}

async fn ensure_java(
    app: &AppHandle,
    manifest: &ModpackManifest,
    custom_path: Option<String>,
    cancel: Arc<AtomicBool>,
    progress_started: Instant,
) -> Result<JavaStatus, String> {
    let required = manifest.java.major;
    if let Some(value) = custom_path.filter(|value| !value.trim().is_empty()) {
        let status = inspect_java(&normalize_java_executable(&value), required, "custom");
        if status.compatible { return Ok(status); }
        return Err(format!("Указанная Java несовместима: требуется Java {required}."));
    }
    if let Some(status) = bundled_java_status(app, required) {
        if status.compatible { return Ok(status); }
    }
    let system_path = normalize_java_executable("java");
    let system_status = inspect_java(&system_path, required, "system");
    if system_status.compatible { return Ok(system_status); }

    let package = manifest.java.packages.get(&launcher_platform())
        .ok_or_else(|| format!("Для платформы {} не опубликован пакет Java {required}.", launcher_platform()))?
        .clone();
    let runtime_dir = runtimes_root(app)?.join(format!("java-{required}-{}", launcher_platform()));
    let archive_path = runtimes_root(app)?.join(format!("java-{required}-{}.{}", launcher_platform(), package.archive.replace('.', "_")));
    emit_progress(app, progress_payload(&manifest.slug, "runtime", &package.executable, 0, 1, 0, package.size, progress_started, &format!("Устанавливаем Java {required}…")));
    let client = Client::builder().connect_timeout(Duration::from_secs(12)).timeout(Duration::from_secs(900))
        .user_agent(format!("DeepWorld-Launcher/{}", env!("CARGO_PKG_VERSION"))).build().map_err(|e| e.to_string())?;
    let processed = Arc::new(AtomicU64::new(0));
    let processed_clone = processed.clone();
    let app_clone = app.clone();
    let slug = manifest.slug.clone();
    let executable_name = package.executable.clone();
    let total = package.size;
    let cancel_clone = cancel.clone();
    let mut urls = vec![package.url.clone()];
    urls.extend(package.mirrors.clone());
    download_verified(&client, urls, &archive_path, &package.sha256, package.size, 0, cancel_clone, move |bytes| {
        let current = processed_clone.fetch_add(bytes, Ordering::Relaxed) + bytes;
        emit_progress(&app_clone, progress_payload(&slug, "runtime", &executable_name, 0, 1, current, total, progress_started, "Загружаем Java…"));
    }).await?;
    if runtime_dir.exists() { fs::remove_dir_all(&runtime_dir).map_err(|e| e.to_string())?; }
    let temporary = runtime_dir.with_extension("extracting");
    if temporary.exists() { let _ = fs::remove_dir_all(&temporary); }
    let archive_clone = archive_path.clone();
    let temporary_clone = temporary.clone();
    let archive_type = package.archive.clone();
    tokio::task::spawn_blocking(move || extract_archive(&archive_clone, &temporary_clone, &archive_type)).await.map_err(|e| e.to_string())??;
    let executable = recursive_find_suffix(&temporary, &package.executable)
        .ok_or_else(|| format!("В архиве Java не найден файл {}.", package.executable))?;
    fs::rename(&temporary, &runtime_dir).map_err(|e| e.to_string())?;
    let final_executable = runtime_dir.join(executable.strip_prefix(&temporary).map_err(|e| e.to_string())?);
    #[cfg(unix)]
    {
        use std::os::unix::fs::PermissionsExt;
        let mut permissions = fs::metadata(&final_executable).map_err(|e| e.to_string())?.permissions();
        permissions.set_mode(0o755);
        fs::set_permissions(&final_executable, permissions).map_err(|e| e.to_string())?;
    }
    let status = inspect_java(&final_executable, required, "bundled");
    if !status.compatible { return Err(format!("Установленная Java не соответствует версии {required}.")); }
    write_json(&runtime_dir.join("runtime.json"), &RuntimeMetadata {
        executable: final_executable.to_string_lossy().into_owned(), version: status.version.clone(), major: required, installed_at: now_timestamp().to_string(),
    })?;
    let _ = fs::remove_file(&archive_path);
    Ok(status)
}

fn replace_placeholders(value: &str, replacements: &BTreeMap<&str, String>) -> String {
    replacements.iter().fold(value.to_string(), |text, (key, replacement)| text.replace(*key, replacement))
}

fn installed_info_path(app: &AppHandle, slug: &str) -> Result<PathBuf, String> {
    Ok(safe_join(&modpacks_root(app)?, slug)?.join("installed.json"))
}

fn latest_log_path(app: &AppHandle, slug: &str) -> Result<PathBuf, String> {
    Ok(logs_dir(app)?.join(format!("minecraft-{slug}-latest.log")))
}

#[tauri::command]
async fn api_request(method: String, path: String, token: Option<String>, body: Option<Value>) -> Result<ApiResponse, String> {
    let url = api_url(&path)?;
    let client = Client::builder().connect_timeout(Duration::from_secs(10)).timeout(Duration::from_secs(45))
        .user_agent(format!("DeepWorld-Launcher/{} ({})", env!("CARGO_PKG_VERSION"), launcher_platform()))
        .build().map_err(|e| e.to_string())?;
    let mut request = match method.to_uppercase().as_str() {
        "GET" => client.get(url),
        "POST" => client.post(url),
        _ => return Err("Метод API не разрешён.".into()),
    };
    if let Some(value) = token.filter(|value| !value.is_empty()) { request = request.bearer_auth(value); }
    if let Some(value) = body { request = request.json(&value); }
    let response = request.send().await.map_err(|e| format!("Не удалось подключиться к DeepWorld: {e}"))?;
    if response.content_length().unwrap_or(0) > MAX_API_RESPONSE { return Err("Ответ API слишком большой.".into()); }
    let status = response.status().as_u16();
    let bytes = response.bytes().await.map_err(|e| e.to_string())?;
    if bytes.len() as u64 > MAX_API_RESPONSE { return Err("Ответ API слишком большой.".into()); }
    let parsed = serde_json::from_slice::<Value>(&bytes).unwrap_or_else(|_| serde_json::json!({
        "success": false, "message": String::from_utf8_lossy(&bytes).chars().take(1000).collect::<String>()
    }));
    Ok(ApiResponse { status, body: parsed })
}

#[tauri::command]
fn launcher_identity(app: AppHandle) -> Result<LauncherIdentity, String> {
    let identity_path = config_dir(&app)?.join("identity.json");
    #[derive(Serialize, Deserialize)] struct IdentityFile { device_id: String }
    let device_id = if identity_path.exists() {
        read_json::<IdentityFile>(&identity_path)?.device_id
    } else {
        let value = Uuid::new_v4().to_string();
        write_json(&identity_path, &IdentityFile { device_id: value.clone() })?;
        value
    };
    let device_name = env::var("COMPUTERNAME").or_else(|_| env::var("HOSTNAME")).unwrap_or_else(|_| "Компьютер".into());
    Ok(LauncherIdentity {
        device_id, device_name, platform: launcher_platform(), app_version: env!("CARGO_PKG_VERSION").into(),
        app_data_dir: app_data_dir(&app)?.to_string_lossy().into_owned(),
    })
}

#[tauri::command]
fn system_info(app: AppHandle) -> Result<SystemInfoPayload, String> {
    let mut system = System::new_all();
    system.refresh_all();
    Ok(SystemInfoPayload {
        platform: launcher_platform(),
        os_name: System::name().unwrap_or_else(|| env::consts::OS.into()),
        os_version: System::os_version().unwrap_or_default(),
        architecture: env::consts::ARCH.into(),
        total_memory_mb: system.total_memory() / 1024 / 1024,
        available_memory_mb: system.available_memory() / 1024 / 1024,
        app_data_dir: app_data_dir(&app)?.to_string_lossy().into_owned(),
        game_root: modpacks_root(&app)?.to_string_lossy().into_owned(),
        log_dir: logs_dir(&app)?.to_string_lossy().into_owned(),
    })
}

#[tauri::command]
fn list_accounts(app: AppHandle) -> Result<Vec<AccountSummary>, String> { read_account_index(&app) }

#[tauri::command]
fn save_account(app: AppHandle, account: StoredAccount) -> Result<(), String> {
    let key = format!("account:{}", account.user.id);
    let entry = keyring::Entry::new(KEYRING_SERVICE, &key).map_err(|e| format!("Защищённое хранилище недоступно: {e}"))?;
    entry.set_password(&serde_json::to_string(&account).map_err(|e| e.to_string())?).map_err(|e| e.to_string())?;
    let mut index = read_account_index(&app)?;
    index.retain(|item| item.user_id != account.user.id);
    index.insert(0, AccountSummary { user_id: account.user.id, username: account.user.username.clone(), avatar_url: account.user.avatar_url.clone() });
    if index.len() > MAX_ACCOUNTS {
        for removed in index.drain(MAX_ACCOUNTS..) {
            if let Ok(old_entry) = keyring::Entry::new(KEYRING_SERVICE, &format!("account:{}", removed.user_id)) { let _ = old_entry.delete_credential(); }
        }
    }
    write_json(&accounts_index_path(&app)?, &index)
}

#[tauri::command]
fn load_account(user_id: u64) -> Result<StoredAccount, String> {
    let entry = keyring::Entry::new(KEYRING_SERVICE, &format!("account:{user_id}")).map_err(|e| e.to_string())?;
    let secret = entry.get_password().map_err(|_| "Сессия аккаунта не найдена.".to_string())?;
    serde_json::from_str(&secret).map_err(|e| e.to_string())
}

#[tauri::command]
fn remove_account(app: AppHandle, user_id: u64) -> Result<(), String> {
    if let Ok(entry) = keyring::Entry::new(KEYRING_SERVICE, &format!("account:{user_id}")) { let _ = entry.delete_credential(); }
    let mut index = read_account_index(&app)?;
    index.retain(|item| item.user_id != user_id);
    write_json(&accounts_index_path(&app)?, &index)
}

#[tauri::command]
fn load_settings(app: AppHandle) -> Result<LauncherSettings, String> {
    normalize_settings(&app, load_settings_internal(&app))
}

#[tauri::command]
fn save_settings(app: AppHandle, settings: LauncherSettings) -> Result<LauncherSettings, String> {
    let normalized = normalize_settings(&app, settings)?;
    write_json(&settings_path(&app)?, &normalized)?;
    Ok(normalized)
}

#[tauri::command]
fn java_status(app: AppHandle, required_major: u32, custom_path: Option<String>, slug: String) -> Result<JavaStatus, String> {
    let _ = slug;
    if let Some(value) = custom_path.filter(|value| !value.trim().is_empty()) {
        return Ok(inspect_java(&normalize_java_executable(&value), required_major, "custom"));
    }
    if let Some(status) = bundled_java_status(&app, required_major) { if status.compatible { return Ok(status); } }
    Ok(inspect_java(&normalize_java_executable("java"), required_major, "system"))
}

#[tauri::command]
async fn install_modpack(app: AppHandle, state: State<'_, LauncherState>, manifest: ModpackManifest) -> Result<(), String> {
    validate_manifest(&manifest)?;
    let cancel = cancellation_token(&state, &manifest.slug)?;
    let result = install_modpack_inner(&app, &manifest, cancel.clone()).await;
    clear_cancellation(&state, &manifest.slug);
    if let Err(error) = &result {
        let phase = if error.contains("отменена") { "cancelled" } else { "error" };
        emit_progress(&app, InstallProgress {
            slug: manifest.slug.clone(), phase: phase.into(), current_file: String::new(), completed_files: 0,
            total_files: manifest.files.len(), processed_bytes: 0, total_bytes: manifest.total_size, speed_bytes_per_second: 0,
            eta_seconds: None, percent: 0.0, message: error.clone(),
        });
    }
    result
}

async fn install_modpack_inner(app: &AppHandle, manifest: &ModpackManifest, cancel: Arc<AtomicBool>) -> Result<(), String> {
    let started = Instant::now();
    let settings = normalize_settings(app, load_settings_internal(app))?;
    let pack_dir = safe_join(&modpacks_root(app)?, &manifest.slug)?;
    fs::create_dir_all(&pack_dir).map_err(|e| e.to_string())?;
    let total_files = manifest.files.len();
    let total_bytes = manifest.files.iter().map(|item| item.size).sum::<u64>().max(manifest.total_size);
    let client = Client::builder().connect_timeout(Duration::from_secs(12)).timeout(Duration::from_secs(900))
        .user_agent(format!("DeepWorld-Launcher/{}", env!("CARGO_PKG_VERSION"))).build().map_err(|e| e.to_string())?;
    let mut to_download = Vec::new();
    let verified_bytes = Arc::new(AtomicU64::new(0));
    let verified_files = Arc::new(AtomicUsize::new(0));
    for item in &manifest.files {
        if cancel.load(Ordering::Relaxed) { return Err("Операция отменена пользователем.".into()); }
        let target = safe_join(&pack_dir, &item.path)?;
        emit_progress(app, progress_payload(&manifest.slug, "checking", &item.path, verified_files.load(Ordering::Relaxed), total_files, verified_bytes.load(Ordering::Relaxed), total_bytes, started, "Проверяем файлы сборки…"));
        if target.exists() && hash_file(&target)?.eq_ignore_ascii_case(&item.sha256) {
            verified_files.fetch_add(1, Ordering::Relaxed);
            verified_bytes.fetch_add(item.size, Ordering::Relaxed);
        } else {
            to_download.push(item.clone());
        }
    }

    let download_bytes = verified_bytes.clone();
    let completed = verified_files.clone();
    let threads = settings.download_threads;
    let results = stream::iter(to_download.into_iter().map(|item| {
        let app = app.clone();
        let client = client.clone();
        let pack_dir = pack_dir.clone();
        let cancel = cancel.clone();
        let processed = download_bytes.clone();
        let completed = completed.clone();
        let slug = manifest.slug.clone();
        let limit = settings.download_limit_mbps;
        async move {
            let target = safe_join(&pack_dir, &item.path)?;
            let mut urls = vec![item.url.clone()];
            urls.extend(item.mirrors.clone());
            let before = processed.load(Ordering::Relaxed);
            let processed_for_callback = processed.clone();
            let completed_for_callback = completed.clone();
            let app_for_callback = app.clone();
            let slug_for_callback = slug.clone();
            let path_for_callback = item.path.clone();
            download_verified(&client, urls, &target, &item.sha256, item.size, limit, cancel.clone(), move |bytes| {
                let current = processed_for_callback.fetch_add(bytes, Ordering::Relaxed) + bytes;
                emit_progress(&app_for_callback, progress_payload(&slug_for_callback, "downloading", &path_for_callback, completed_for_callback.load(Ordering::Relaxed), total_files, current, total_bytes, started, "Загружаем файлы сборки…"));
            }).await?;
            #[cfg(unix)]
            if item.executable {
                use std::os::unix::fs::PermissionsExt;
                let mut permissions = fs::metadata(&target).map_err(|e| e.to_string())?.permissions();
                permissions.set_mode(0o755);
                fs::set_permissions(&target, permissions).map_err(|e| e.to_string())?;
            }
            let added = processed.load(Ordering::Relaxed).saturating_sub(before);
            if added < item.size { processed.fetch_add(item.size - added, Ordering::Relaxed); }
            completed.fetch_add(1, Ordering::Relaxed);
            Ok::<(), String>(())
        }
    })).buffer_unordered(threads).collect::<Vec<_>>().await;
    for result in results { result?; }

    if cancel.load(Ordering::Relaxed) { return Err("Операция отменена пользователем.".into()); }
    emit_progress(app, progress_payload(&manifest.slug, "verifying", "", total_files, total_files, total_bytes, total_bytes, started, "Проверяем контрольные суммы…"));
    for item in &manifest.files {
        let target = safe_join(&pack_dir, &item.path)?;
        if !target.exists() || !hash_file(&target)?.eq_ignore_ascii_case(&item.sha256) {
            return Err(format!("Не удалось проверить файл {}.", item.path));
        }
    }

    emit_progress(app, progress_payload(&manifest.slug, "cleaning", "", total_files, total_files, total_bytes, total_bytes, started, "Удаляем устаревшие файлы…"));
    for relative in &manifest.delete {
        if let Ok(path) = safe_join(&pack_dir, relative) {
            if path.is_file() { let _ = fs::remove_file(path); }
            else if path.is_dir() { let _ = fs::remove_dir_all(path); }
        }
    }

    ensure_java(app, manifest, if settings.java_path.is_empty() { None } else { Some(settings.java_path.clone()) }, cancel, started).await?;
    write_json(&pack_dir.join("manifest.json"), manifest)?;
    let manifest_hash = hash_file(&pack_dir.join("manifest.json"))?;
    write_json(&pack_dir.join("installed.json"), &InstalledEntry {
        version: manifest.version.clone(), channel: manifest.channel.clone(), installed_at: now_timestamp().to_string(),
        last_played_at: String::new(), manifest_sha256: manifest_hash,
    })?;
    emit_progress(app, InstallProgress {
        slug: manifest.slug.clone(), phase: "complete".into(), current_file: String::new(), completed_files: total_files,
        total_files, processed_bytes: total_bytes, total_bytes, speed_bytes_per_second: 0, eta_seconds: Some(0), percent: 100.0,
        message: "Сборка готова к запуску.".into(),
    });
    Ok(())
}

#[tauri::command]
fn cancel_modpack_operation(state: State<'_, LauncherState>, slug: String) -> Result<(), String> {
    let operations = state.cancellations.lock().map_err(|_| "Не удалось открыть состояние операций.")?;
    if let Some(token) = operations.get(&slug) { token.store(true, Ordering::Relaxed); return Ok(()); }
    Err("Активная операция не найдена.".into())
}

#[tauri::command]
fn verify_modpack(app: AppHandle, manifest: ModpackManifest) -> Result<VerifyResult, String> {
    validate_manifest(&manifest)?;
    let pack_dir = safe_join(&modpacks_root(&app)?, &manifest.slug)?;
    let mut missing = 0;
    let mut corrupted = 0;
    for item in &manifest.files {
        let target = safe_join(&pack_dir, &item.path)?;
        if !target.exists() { missing += 1; }
        else if !hash_file(&target)?.eq_ignore_ascii_case(&item.sha256) { corrupted += 1; }
    }
    Ok(VerifyResult { valid: missing + corrupted == 0, changed_files: missing + corrupted, missing_files: missing, corrupted_files: corrupted })
}

#[tauri::command]
fn installed_modpacks(app: AppHandle) -> Result<BTreeMap<String, InstalledEntry>, String> {
    let root = modpacks_root(&app)?;
    let mut result = BTreeMap::new();
    for entry in fs::read_dir(root).map_err(|e| e.to_string())? {
        let entry = entry.map_err(|e| e.to_string())?;
        if !entry.file_type().map_err(|e| e.to_string())?.is_dir() { continue; }
        let info = entry.path().join("installed.json");
        if info.exists() {
            if let Ok(value) = read_json::<InstalledEntry>(&info) { result.insert(entry.file_name().to_string_lossy().into_owned(), value); }
        }
    }
    Ok(result)
}

#[tauri::command]
fn remove_modpack(app: AppHandle, state: State<'_, LauncherState>, slug: String) -> Result<(), String> {
    if state.running_games.lock().map_err(|_| "Ошибка состояния игры.")?.contains_key(&slug) {
        return Err("Сначала закройте Minecraft.".into());
    }
    let path = safe_join(&modpacks_root(&app)?, &slug)?;
    if path.exists() { fs::remove_dir_all(path).map_err(|e| e.to_string())?; }
    Ok(())
}

#[tauri::command]
async fn launch_modpack(
    app: AppHandle,
    state: State<'_, LauncherState>,
    slug: String,
    username: String,
    uuid: String,
    session_token: String,
    memory_mb: u32,
    java_path: Option<String>,
    server_host: String,
    server_port: u16,
    minimize_on_launch: bool,
    show_console: bool,
) -> Result<GameStatusEvent, String> {
    {
        let games = state.running_games.lock().map_err(|_| "Ошибка состояния игры.")?;
        if games.contains_key(&slug) { return Err("Эта сборка уже запущена.".into()); }
    }
    if !(40..=200).contains(&session_token.len())
        || !session_token.bytes().all(|byte| byte.is_ascii_alphanumeric() || byte == b'_' || byte == b'-')
    {
        return Err("Лаунчер не получил корректную игровую сессию.".into());
    }
    if username.len() < 2
        || username.len() > 32
        || !username.bytes().all(|byte| byte.is_ascii_alphanumeric() || byte == b'_')
    {
        return Err("Некорректное имя игрового аккаунта.".into());
    }
    if server_port == 0 { return Err("Некорректный порт игрового сервера.".into()); }
    let pack_dir = safe_join(&modpacks_root(&app)?, &slug)?;
    let manifest: ModpackManifest = read_json(&pack_dir.join("manifest.json"))?;
    validate_manifest(&manifest)?;
    let cancel = Arc::new(AtomicBool::new(false));
    let java = ensure_java(&app, &manifest, java_path, cancel, Instant::now()).await?;
    if !java.compatible { return Err(format!("Требуется Java {}.", manifest.java.major)); }
    let natives = if manifest.launch.natives_directory.is_empty() { pack_dir.join("natives") } else { safe_join(&pack_dir, &manifest.launch.natives_directory)? };
    fs::create_dir_all(&natives).map_err(|e| e.to_string())?;
    let classpath_paths: Result<Vec<PathBuf>, String> = manifest.launch.classpath.iter().map(|item| safe_join(&pack_dir, item)).collect();
    let classpath = env::join_paths(classpath_paths?).map_err(|e| e.to_string())?;
    let work_dir = safe_join(&pack_dir, &manifest.launch.working_directory)?;
    fs::create_dir_all(&work_dir).map_err(|e| e.to_string())?;
    let log_path = latest_log_path(&app, &slug)?;
    let stdout_file = fs::File::create(&log_path).map_err(|e| e.to_string())?;
    let stderr_file = stdout_file.try_clone().map_err(|e| e.to_string())?;
    let mut replacements = BTreeMap::new();
    replacements.insert("${username}", username.clone());
    replacements.insert("${uuid}", uuid);
    // The DeepWorld game-process session must not appear in the Java command line.
    // DeepWorld Core reads it from the child process environment and sends it
    // to the server over the mandatory Forge channel.
    replacements.insert("${session_token}", "0".into());
    replacements.insert("${access_token}", "0".into());
    replacements.insert("${game_directory}", pack_dir.to_string_lossy().into_owned());
    replacements.insert("${assets_root}", pack_dir.join("assets").to_string_lossy().into_owned());
    replacements.insert("${natives_directory}", natives.to_string_lossy().into_owned());
    replacements.insert("${server_host}", server_host);
    replacements.insert("${server_port}", server_port.to_string());
    replacements.insert("${version_name}", manifest.version.clone());
    replacements.insert("${launcher_name}", "DeepWorld Launcher".into());
    replacements.insert("${launcher_version}", env!("CARGO_PKG_VERSION").into());

    let mut command = Command::new(&java.path);
    command.current_dir(work_dir).arg("-Xms512m").arg(format!("-Xmx{}m", memory_mb.clamp(2048, 65536)));
    let mut has_natives = false;
    for arg in &manifest.launch.jvm_args {
        let value = replace_placeholders(arg, &replacements);
        if value.contains("java.library.path") { has_natives = true; }
        command.arg(value);
    }
    if !has_natives { command.arg(format!("-Djava.library.path={}", natives.to_string_lossy())); }
    if !manifest.launch.classpath.is_empty() { command.arg("-cp").arg(classpath); }
    command.arg(&manifest.launch.main_class);
    for arg in &manifest.launch.game_args { command.arg(replace_placeholders(arg, &replacements)); }
    for (key, value) in &manifest.launch.environment { command.env(key, replace_placeholders(value, &replacements)); }
    command.env("DEEPWORLD_SESSION_TOKEN", session_token);
    command.env("DEEPWORLD_SERVER_SLUG", &slug);
    command.env("DEEPWORLD_LAUNCHER_VERSION", env!("CARGO_PKG_VERSION"));
    command.stdout(Stdio::from(stdout_file)).stderr(Stdio::from(stderr_file));
    #[cfg(target_os = "windows")]
    if !show_console {
        use std::os::windows::process::CommandExt;
        command.creation_flags(0x08000000);
    }
    let mut child = command.spawn().map_err(|e| format!("Не удалось запустить Java: {e}"))?;
    let pid = child.id();
    state.running_games.lock().map_err(|_| "Ошибка состояния игры.")?.insert(slug.clone(), pid);
    let event = GameStatusEvent { slug: slug.clone(), state: "running".into(), pid: Some(pid), exit_code: None, log_path: Some(log_path.to_string_lossy().into_owned()), message: Some("Minecraft запущен".into()) };
    let _ = app.emit("game-status", event.clone());
    if minimize_on_launch { if let Some(window) = app.get_webview_window("main") { let _ = window.hide(); } }

    let app_clone = app.clone();
    let slug_clone = slug.clone();
    let log_string = log_path.to_string_lossy().into_owned();
    std::thread::spawn(move || {
        let status = child.wait();
        if let Ok(mut games) = app_clone.state::<LauncherState>().running_games.lock() { games.remove(&slug_clone); }
        let (state_name, exit_code, message) = match status {
            Ok(status) if status.success() => ("stopped", status.code(), "Minecraft завершён".to_string()),
            Ok(status) => ("crashed", status.code(), format!("Minecraft завершился с кодом {:?}", status.code())),
            Err(error) => ("crashed", None, error.to_string()),
        };
        if let Ok(path) = installed_info_path(&app_clone, &slug_clone) {
            if let Ok(mut installed) = read_json::<InstalledEntry>(&path) {
                installed.last_played_at = now_timestamp().to_string();
                let _ = write_json(&path, &installed);
            }
        }
        let _ = app_clone.emit("game-status", GameStatusEvent {
            slug: slug_clone, state: state_name.into(), pid: Some(pid), exit_code,
            log_path: Some(log_string), message: Some(message),
        });
        if let Some(window) = app_clone.get_webview_window("main") { let _ = window.show(); let _ = window.set_focus(); }
    });
    Ok(event)
}

#[tauri::command]
fn running_games(state: State<'_, LauncherState>) -> Result<BTreeMap<String, u32>, String> {
    let games = state.running_games.lock().map_err(|_| "Ошибка состояния игры.")?;
    Ok(games.iter().map(|(slug, pid)| (slug.clone(), *pid)).collect())
}

#[tauri::command]
fn stop_game(state: State<'_, LauncherState>, slug: String) -> Result<(), String> {
    let pid = *state.running_games.lock().map_err(|_| "Ошибка состояния игры.")?.get(&slug).ok_or("Игра не запущена.")?;
    #[cfg(target_os = "windows")]
    let status = Command::new("taskkill").args(["/PID", &pid.to_string(), "/T", "/F"]).status();
    #[cfg(not(target_os = "windows"))]
    let status = Command::new("kill").args(["-TERM", &pid.to_string()]).status();
    status.map_err(|e| e.to_string())?;
    Ok(())
}

fn open_path_native(path: &Path) -> Result<(), String> {
    #[cfg(target_os = "windows")]
    let mut command = { let mut command = Command::new("explorer"); command.arg(path); command };
    #[cfg(target_os = "macos")]
    let mut command = { let mut command = Command::new("open"); command.arg(path); command };
    #[cfg(all(unix, not(target_os = "macos")))]
    let mut command = { let mut command = Command::new("xdg-open"); command.arg(path); command };
    command.spawn().map_err(|e| e.to_string())?;
    Ok(())
}

#[tauri::command]
fn open_modpack_directory(app: AppHandle, slug: String) -> Result<(), String> { open_path_native(&safe_join(&modpacks_root(&app)?, &slug)?) }

#[tauri::command]
fn open_game_root(app: AppHandle) -> Result<(), String> { open_path_native(&modpacks_root(&app)?) }

#[tauri::command]
fn open_logs_directory(app: AppHandle) -> Result<(), String> { open_path_native(&logs_dir(&app)?) }

#[tauri::command]
fn read_log_tail(app: AppHandle, slug: String, max_bytes: usize) -> Result<String, String> {
    let path = latest_log_path(&app, &slug)?;
    if !path.exists() { return Ok(String::new()); }
    let mut file = fs::File::open(path).map_err(|e| e.to_string())?;
    let length = file.metadata().map_err(|e| e.to_string())?.len() as usize;
    let limit = max_bytes.clamp(1024, MAX_LOG_BYTES);
    if length > limit {
        use std::io::{Seek, SeekFrom};
        file.seek(SeekFrom::Start((length - limit) as u64)).map_err(|e| e.to_string())?;
    }
    let mut bytes = Vec::new();
    file.read_to_end(&mut bytes).map_err(|e| e.to_string())?;
    Ok(String::from_utf8_lossy(&bytes).into_owned())
}

#[tauri::command]
fn show_main_window(app: AppHandle) -> Result<(), String> {
    let window = app.get_webview_window("main").ok_or("Главное окно не найдено.")?;
    window.show().map_err(|e| e.to_string())?;
    window.set_focus().map_err(|e| e.to_string())
}

#[tauri::command]
async fn download_launcher_update(app: AppHandle, release: LauncherRelease) -> Result<String, String> {
    if !validate_hash(&release.sha256) { return Err("Некорректная контрольная сумма обновления.".into()); }
    let url = validate_url(&release.download_url)?;
    let filename = url.split('/').last().filter(|value| !value.is_empty()).unwrap_or("DeepWorld-Launcher-Setup.exe");
    let directory = app.path().download_dir().unwrap_or_else(|_| env::temp_dir());
    fs::create_dir_all(&directory).map_err(|e| e.to_string())?;
    let target = directory.join(filename);
    let client = Client::builder().connect_timeout(Duration::from_secs(12)).timeout(Duration::from_secs(1800))
        .user_agent(format!("DeepWorld-Launcher/{}", env!("CARGO_PKG_VERSION"))).build().map_err(|e| e.to_string())?;
    let app_clone = app.clone();
    let total = release.size;
    let progress = Arc::new(AtomicU64::new(0));
    let progress_clone = progress.clone();
    download_verified(&client, vec![url], &target, &release.sha256, release.size, 0, Arc::new(AtomicBool::new(false)), move |bytes| {
        let current = progress_clone.fetch_add(bytes, Ordering::Relaxed) + bytes;
        let percent = if total > 0 { ((current.min(total) as f64 / total as f64) * 100.0) as u32 } else { 0 };
        let _ = app_clone.emit("launcher-update-progress", percent.min(100));
    }).await?;
    open_path_native(&target)?;
    Ok(target.to_string_lossy().into_owned())
}

#[cfg_attr(mobile, tauri::mobile_entry_point)]
pub fn run() {
    tauri::Builder::default()
        .manage(LauncherState::default())
        .plugin(tauri_plugin_opener::init())
        .invoke_handler(tauri::generate_handler![
            api_request,
            launcher_identity,
            system_info,
            list_accounts,
            save_account,
            load_account,
            remove_account,
            load_settings,
            save_settings,
            java_status,
            install_modpack,
            cancel_modpack_operation,
            verify_modpack,
            installed_modpacks,
            remove_modpack,
            launch_modpack,
            running_games,
            stop_game,
            open_modpack_directory,
            open_game_root,
            open_logs_directory,
            read_log_tail,
            show_main_window,
            download_launcher_update,
        ])
        .run(tauri::generate_context!())
        .expect("error while running DeepWorld Launcher");
}
