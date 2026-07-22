export type Channel = 'stable' | 'beta' | 'alpha';
export type InstallPhase =
  | 'idle'
  | 'checking'
  | 'runtime'
  | 'downloading'
  | 'verifying'
  | 'cleaning'
  | 'complete'
  | 'cancelled'
  | 'error';

export type User = {
  id: number;
  username: string;
  email: string;
  role: string;
  avatar_url: string;
  balance: number;
};

export type TokenPair = {
  access_token: string;
  refresh_token: string;
  expires_in: number;
  access_expires_at: string;
  refresh_expires_at: string;
  device_id: string;
};

export type StoredAccount = {
  user: User;
  tokens: TokenPair;
};

export type AccountSummary = {
  user_id: number;
  username: string;
  avatar_url: string;
};

export type LauncherIdentity = {
  device_id: string;
  device_name: string;
  platform: string;
  app_version: string;
  app_data_dir: string;
};

export type SystemInfo = {
  platform: string;
  os_name: string;
  os_version: string;
  architecture: string;
  total_memory_mb: number;
  available_memory_mb: number;
  app_data_dir: string;
  game_root: string;
  log_dir: string;
};

export type LauncherSettings = {
  memory_mb: number;
  channel: Channel;
  java_path: string;
  game_root: string;
  close_on_launch: boolean;
  minimize_on_launch: boolean;
  auto_repair: boolean;
  auto_update: boolean;
  show_game_console: boolean;
  download_threads: number;
  download_limit_mbps: number;
};

export type ServerState = {
  host: string;
  port: number;
  status: string;
  players: number;
  max_players: number;
  message: string;
  latency_ms?: number;
};

export type ModpackRelease = {
  id: number;
  version: string;
  channel: Channel;
  java_major: number;
  manifest_sha256: string;
  total_files: number;
  total_size: number;
  changelog: string;
  published_at: string;
  mandatory: boolean;
};

export type Modpack = {
  id: number;
  slug: string;
  name: string;
  tagline: string;
  description: string;
  category: string;
  icon: string;
  image_url: string;
  minecraft: string;
  loader: string;
  loader_version: string;
  mod_count: number;
  ram_min: number;
  ram_recommended: number;
  server: ServerState;
  release: ModpackRelease | null;
};

export type ManifestFile = {
  path: string;
  url: string;
  mirrors?: string[];
  size: number;
  sha256: string;
  executable?: boolean;
};

export type RuntimePackage = {
  url: string;
  mirrors?: string[];
  sha256: string;
  size: number;
  archive: 'zip' | 'tar.gz';
  executable: string;
};

export type JavaDefinition = {
  major: number;
  vendor?: string;
  packages?: Record<string, RuntimePackage>;
};

export type LaunchDefinition = {
  main_class: string;
  classpath: string[];
  jvm_args: string[];
  game_args: string[];
  working_directory: string;
  natives_directory?: string;
  environment?: Record<string, string>;
};

export type ModpackManifest = {
  schema: 2;
  slug: string;
  version: string;
  channel: Channel;
  java: JavaDefinition;
  files: ManifestFile[];
  delete: string[];
  launch: LaunchDefinition;
  total_files: number;
  total_size: number;
};

export type InstallProgress = {
  slug: string;
  phase: InstallPhase;
  current_file: string;
  completed_files: number;
  total_files: number;
  processed_bytes: number;
  total_bytes: number;
  speed_bytes_per_second: number;
  eta_seconds: number | null;
  percent: number;
  message: string;
};

export type VerifyResult = {
  valid: boolean;
  changed_files: number;
  missing_files: number;
  corrupted_files: number;
};

export type InstalledEntry = {
  version: string;
  channel: Channel;
  installed_at: string;
  last_played_at?: string;
  manifest_sha256?: string;
};

export type InstalledState = Record<string, InstalledEntry>;

export type GameSession = {
  session_token: string;
  expires_in: number;
  expires_at: string;
  username: string;
  uuid: string;
};

export type GameStatusEvent = {
  slug: string;
  state: 'starting' | 'running' | 'stopped' | 'crashed';
  pid?: number;
  exit_code?: number | null;
  log_path?: string;
  message?: string;
};

export type JavaStatus = {
  available: boolean;
  path: string;
  source: 'custom' | 'bundled' | 'system' | 'missing';
  version: string;
  major: number;
  required_major: number;
  compatible: boolean;
};

export type LauncherRelease = {
  version: string;
  channel: Channel;
  platform: string;
  title: string;
  changelog: string;
  download_url: string;
  sha256: string;
  size: number;
  mandatory: boolean;
  minimum_supported_version: string;
  published_at: string;
};

export type AppReleaseResponse = {
  update_available: boolean;
  release: LauncherRelease | null;
};

export type NewsItem = {
  id: number;
  title: string;
  excerpt: string;
  image_url: string;
  published_at: string;
};

export type ApiResult<T> = {
  status: number;
  body: T & { success?: boolean; message?: string; code?: string };
};
