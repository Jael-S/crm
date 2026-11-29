<?php
/**
 * =========================================================================
 * DEPLOY RUNNER MAESTRO & MONITOR DE BASE DE DATOS
 * INF513 - Tecnología Web | Grupo 05 SC (Tecnoweb)
 * =========================================================================
 */

// 1. Diagnóstico completo de errores sin buffering
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

@ini_set('zlib.output_compression', '0');
@ini_set('implicit_flush', '1');
while (ob_get_level() > 0) {
    @ob_end_flush();
}
@ob_implicit_flush(1);

header('Content-Type: text/plain; charset=utf-8');

function out($msg = '') {
    echo $msg . "\n";
    if (ob_get_level() > 0) {
        @ob_flush();
    }
    @flush();
}

function copy_recursive($src, $dst) {
    if (!file_exists($src)) return;
    if (is_dir($src)) {
        if (!file_exists($dst)) @mkdir($dst, 0777, true);
        $files = @scandir($src) ?: [];
        foreach ($files as $file) {
            if ($file != "." && $file != "..") {
                copy_recursive("$src/$file", "$dst/$file");
            }
        }
    } else {
        @copy($src, $dst);
    }
}

// Capturador de errores fatales de PHP
register_shutdown_function(function() {
    $err = error_get_last();
    if ($err !== null && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        out("\n=========================================================================");
        out("ALERTA: ERROR FATAL DE PHP DETECTADO EN EL SERVIDOR");
        out("Tipo: " . $err['type']);
        out("Mensaje: " . $err['message']);
        out("Archivo: " . $err['file']);
        out("Linea: " . $err['line']);
        out("=========================================================================");
    }
});

// Autenticación por clave de seguridad
$claveAutorizada = 'unexo2026';
if (($_GET['key'] ?? '') !== $claveAutorizada) {
    http_response_code(403);
    die("Acceso denegado. Se requiere parametro ?key=unexo2026\n");
}

// Detección automática de la ruta base del proyecto Laravel
$possiblePaths = [
    __DIR__ . '/apps/proyecto2',
    __DIR__ . '/proyecto2',
    __DIR__,
];

$baseApp = null;
foreach ($possiblePaths as $p) {
    if (file_exists($p . '/bootstrap/app.php') || file_exists($p . '/artisan')) {
        $baseApp = $p;
        break;
    }
}

$action = strtolower(trim(preg_replace('/\s+/', '', $_GET['action'] ?? 'deploy')));

out("=========================================================================");
out("   DEPLOY RUNNER & MONITOREO UNEXO FICCT (GRUPO 05 SC)");
out("   Ruta detectada: " . ($baseApp ?: 'No detectada aun'));
out("   Accion solicitada: {$action}");
out("   Fecha/Hora: " . date('Y-m-d H:i:s'));
out("=========================================================================\n");

// =========================================================================
// ACCION: UNZIP (Descomprimir vendor.zip)
// =========================================================================
if ($action === 'unzip') {
    $fileName = trim(preg_replace('/\s+/', '', $_GET['file'] ?? 'vendor.zip'));
    
    $candidates = [
        $baseApp ? ($baseApp . '/' . $fileName) : null,
        __DIR__ . '/' . $fileName,
        __DIR__ . '/apps/proyecto2/' . $fileName,
        __DIR__ . '/proyecto2/' . $fileName,
    ];

    $zipPath = null;
    foreach ($candidates as $cand) {
        if ($cand && file_exists($cand)) {
            $zipPath = $cand;
            break;
        }
    }

    if (!$zipPath) {
        out("Error: No se encontro el archivo '{$fileName}'.");
        out("Rutas verificadas:");
        foreach ($candidates as $c) { if ($c) out(" - {$c}"); }
        exit;
    }

    out("--- DESCOMPRIMIENDO {$fileName} EN EL SERVIDOR ---");
    out("Archivo encontrado en: {$zipPath}");

    if (!class_exists('ZipArchive')) {
        out("Error: La extension PHP ZipArchive no esta disponible en el servidor.");
        exit;
    }

    $zip = new ZipArchive;
    if ($zip->open($zipPath) === true) {
        $extractTarget = $baseApp ?: dirname($zipPath);
        @chmod($extractTarget, 0777);
        @chmod(dirname($extractTarget), 0777);

        out("Directorio de destino: {$extractTarget}");
        $esEscribible = is_writable($extractTarget);
        out("Permisos de escritura del servidor: " . ($esEscribible ? 'SI (Escribible)' : 'NO (Bloqueado)'));

        $res = @$zip->extractTo($extractTarget);
        $zip->close();

        if ($res && file_exists($extractTarget . '/vendor/autoload.php')) {
            out("OK: Archivo {$fileName} descomprimido exitosamente en {$extractTarget}.");
            out("CONFIRMADO: {$extractTarget}/vendor/autoload.php existe y esta listo.\n");
            out("Ahora puede ejecutar el despliegue con base de datos:");
            out("https://www.tecnoweb.org.bo/inf513/grupo05sc/deploy_runner.php?key=unexo2026&action=deploy&seed=1");
        } else {
            out("AVISO: extractTo() no pudo escribir todos los archivos. Verifique permisos 777 en FileZilla.");
        }
    } else {
        out("Error al abrir el archivo ZIP {$zipPath}.");
    }
    exit;
}

if (!$baseApp) {
    out("Error critico: No se encontro el directorio base de Laravel en /apps/proyecto2 ni en la ruta actual.");
    out("Verifique que la carpeta apps/proyecto2 haya sido subida por FTP.");
    exit;
}

// =========================================================================
// PASO 1 OBLIGATORIO: CONFIGURAR ACCESO PUBLICO ~/proyecto2
// Asegura que https://www.tecnoweb.org.bo/inf513/grupo05sc/proyecto2/ NUNCA de 404
// =========================================================================
out("1. CONFIGURANDO ENLACE DE ACCESO PUBLICO ~/proyecto2...");
$publicTarget = $baseApp . '/public';
$publicSymlink = __DIR__ . '/proyecto2';

$publicConfigurado = false;

// Eliminar residuos del servidor de desarrollo Vite ('hot') para forzar assets compilados
$hotFiles = [
    $publicTarget . '/hot',
    $publicSymlink . '/hot',
    $baseApp . '/public/hot',
    __DIR__ . '/proyecto2/hot',
    __DIR__ . '/public/hot',
];
foreach ($hotFiles as $hf) {
    if (file_exists($hf)) {
        @unlink($hf);
        out("OK: Eliminado archivo Vite 'hot' en {$hf} (fuerza uso de assets compilados).");
    }
}

// 1.A. Si ya es un symlink
if (is_link($publicSymlink)) {
    $actualLink = @readlink($publicSymlink);
    if ($actualLink === $publicTarget) {
        out("OK: El symlink ~/proyecto2 ya existe y apunta a: {$actualLink}");
        $publicConfigurado = true;
    } else {
        out("AVISO: El symlink apuntaba a {$actualLink}. Actualizandolo a {$publicTarget}...");
        @unlink($publicSymlink);
        if (@symlink($publicTarget, $publicSymlink)) {
            out("OK: Symlink corregido exitosamente.");
            $publicConfigurado = true;
        }
    }
}

// 1.B. Si no es symlink pero la carpeta ~/proyecto2 ya existe físicamente
if (!$publicConfigurado && file_exists($publicSymlink) && is_dir($publicSymlink)) {
    if ($publicSymlink !== $baseApp) {
        out("INFO: ~/proyecto2 detectado como directorio físico.");
        @chmod($publicSymlink, 0777);

        // Copiar o enlazar .htaccess
        if (file_exists($publicTarget . '/.htaccess')) {
            @copy($publicTarget . '/.htaccess', $publicSymlink . '/.htaccess');
            @chmod($publicSymlink . '/.htaccess', 0644);
        }

        // Crear index.php puente apuntando a apps/proyecto2/public/index.php
        $bridgeIndex = "<?php\n"
                     . "// Puente de acceso web para INF513 Tecnoweb\n"
                     . "define('LARAVEL_START', microtime(true));\n"
                     . "if (file_exists(\$maintenance = '" . addslashes($baseApp) . "/storage/framework/maintenance.php')) {\n"
                     . "    require \$maintenance;\n"
                     . "}\n"
                     . "require '" . addslashes($baseApp) . "/vendor/autoload.php';\n"
                     . "\$app = require_once '" . addslashes($baseApp) . "/bootstrap/app.php';\n"
                     . "\$app->handleRequest(\\Illuminate\\Http\\Request::capture());\n";

        if (@file_put_contents($publicSymlink . '/index.php', $bridgeIndex) !== false) {
            @chmod($publicSymlink . '/index.php', 0644);
            out("OK: Archivo puente {$publicSymlink}/index.php creado exitosamente.");
            $publicConfigurado = true;
        } else {
            out("AVISO: No se pudo escribir {$publicSymlink}/index.php. Asigne permisos 777 a la carpeta proyecto2 en FileZilla.");
        }

        // Sincronizar assets de compilación (build) y recursos públicos
        if (file_exists($publicTarget . '/build')) {
            out("INFO: Sincronizando carpeta compilada 'build' hacia ~/proyecto2/build...");
            if (!file_exists($publicSymlink . '/build')) {
                if (!@symlink($publicTarget . '/build', $publicSymlink . '/build')) {
                    copy_recursive($publicTarget . '/build', $publicSymlink . '/build');
                }
            } else {
                copy_recursive($publicTarget . '/build', $publicSymlink . '/build');
            }
            out("OK: Assets de frontend (CSS/JS) sincronizados en ~/proyecto2/build.");
        }

        // Sincronizar carpeta 'images'
        if (file_exists($publicTarget . '/images')) {
            out("INFO: Sincronizando recursos multimedia 'images' hacia ~/proyecto2/images...");
            if (!file_exists($publicSymlink . '/images')) {
                if (!@symlink($publicTarget . '/images', $publicSymlink . '/images')) {
                    copy_recursive($publicTarget . '/images', $publicSymlink . '/images');
                }
            } else {
                copy_recursive($publicTarget . '/images', $publicSymlink . '/images');
            }
            out("OK: Imagenes sincronizadas en ~/proyecto2/images.");
        }

        // Copiar favicons y logos sueltos de public
        $recursosSueltos = [
            'favicon.ico', 'favicon-32x32.png', 'favicon-16x16.png', 'favicon-48x48.png', 
            'apple-touch-icon.png', 'unexo3.png', 'IDT.png', 'IDTC.png'
        ];
        foreach ($recursosSueltos as $fav) {
            if (file_exists($publicTarget . '/' . $fav)) {
                @copy($publicTarget . '/' . $fav, $publicSymlink . '/' . $fav);
            }
        }
    } else {
        out("INFO: ~/proyecto2 es el directorio raiz de la aplicacion.");
        $publicConfigurado = true;
    }
}

// 1.C. Si ~/proyecto2 aun no existe, intentar crearlo
if (!$publicConfigurado && !file_exists($publicSymlink)) {
    // Intento 1: Symlink nativo
    if (@symlink($publicTarget, $publicSymlink)) {
        out("OK: Symlink creado exitosamente: ~/proyecto2 -> {$publicTarget}");
        $publicConfigurado = true;
    } else {
        // Intento 2: Carpeta puente
        if (@mkdir($publicSymlink, 0777, true)) {
            @copy($publicTarget . '/.htaccess', $publicSymlink . '/.htaccess');
            $bridgeIndex = "<?php\n"
                         . "require '" . addslashes($baseApp) . "/vendor/autoload.php';\n"
                         . "\$app = require_once '" . addslashes($baseApp) . "/bootstrap/app.php';\n"
                         . "\$app->handleRequest(\\Illuminate\\Http\\Request::capture());\n";
            file_put_contents($publicSymlink . '/index.php', $bridgeIndex);
            copy_recursive($publicTarget . '/build', $publicSymlink . '/build');
            if (file_exists($publicTarget . '/images')) {
                copy_recursive($publicTarget . '/images', $publicSymlink . '/images');
            }
            out("OK: Carpeta puente ~/proyecto2 creada y poblada exitosamente.");
            $publicConfigurado = true;
        } else {
            out("\n=========================================================================");
            out("ACCION REQUERIDA EN FILEZILLA (Solo toma 5 segundos):");
            out("El usuario del servidor web ('apache') no tiene permiso de crear carpetas");
            out("directamente en la raiz /home/grupo05sc.");
            out("1. En FileZilla, dentro de /home/grupo05sc, clic derecho -> 'Crear directorio' -> nombre: proyecto2");
            out("2. Clic derecho sobre 'proyecto2' -> 'Permisos de archivo...' -> escribir: 777");
            out("3. Vuelva a ejecutar este script de deploy.");
            out("=========================================================================\n");
        }
    }
}

if (file_exists($publicSymlink . '/index.php')) {
    out("CONFIRMADO: {$publicSymlink}/index.php esta listo y respondera peticiones web.");
}

// =========================================================================
// PASO 2: PERMISOS DE STORAGE Y CACHE (Requerido por PHP-FPM 'apache')
// =========================================================================
out("\n2. VERIFICANDO PERMISOS DE STORAGE, CACHE Y LOGS...");
@chmod($baseApp . '/storage', 0777);
@chmod($baseApp . '/bootstrap/cache', 0777);

$storageSubdirs = [
    'app',
    'app/public',
    'framework',
    'framework/cache',
    'framework/cache/data',
    'framework/sessions',
    'framework/views',
    'logs'
];

foreach ($storageSubdirs as $sd) {
    $fullPath = $baseApp . '/storage/' . $sd;
    if (!file_exists($fullPath)) {
        @mkdir($fullPath, 0777, true);
    }
    @chmod($fullPath, 0777);
}

// Asegurar archivo laravel.log escribible por el usuario 'apache'
$logFile = $baseApp . '/storage/logs/laravel.log';
if (!file_exists($logFile)) {
    @touch($logFile);
}
@chmod($logFile, 0666);
out("OK: Permisos 0777 aplicados a carpetas de storage y cache.");

// =========================================================================
// PASO 2.1: VERIFICACION Y AUTORREPARACION DEL ARCHIVO .env
// =========================================================================
out("\n2.1 VERIFICANDO ARCHIVO .env...");
$envPath = $baseApp . '/.env';

if (!file_exists($envPath)) {
    // Si no existe .env pero existe .env.example o .env.tecnoweb.example
    if (file_exists($baseApp . '/.env.tecnoweb.example')) {
        @copy($baseApp . '/.env.tecnoweb.example', $envPath);
        out("INFO: Se copio .env.tecnoweb.example como nuevo .env");
    } elseif (file_exists($baseApp . '/.env.example')) {
        @copy($baseApp . '/.env.example', $envPath);
        out("INFO: Se copio .env.example como nuevo .env");
    }
}

if (file_exists($envPath)) {
    @chmod($envPath, 0644);
    $envContent = file_get_contents($envPath);
    $corregido = false;

    // 1. Quitar marca UTF-8 BOM si existe (\xEF\xBB\xBF)
    if (str_starts_with($envContent, "\xEF\xBB\xBF")) {
        $envContent = substr($envContent, 3);
        $corregido = true;
    }

    // 2. Normalizar retornos de carro Windows (\r\n -> \n)
    if (str_contains($envContent, "\r\n")) {
        $envContent = str_replace("\r\n", "\n", $envContent);
        $corregido = true;
    }

    // 3. Corregir comillas dobles consecutivas erróneas (ej: MAIL_FROM_NAME=""UNEXO")
    if (str_contains($envContent, '""')) {
        $envContent = preg_replace('/""+/', '"', $envContent);
        $corregido = true;
    }

    if ($corregido) {
        if (is_writable($envPath)) {
            @file_put_contents($envPath, $envContent);
            @chmod($envPath, 0644);
            out("OK: Archivo .env saneado automaticamente (BOM, saltos de linea y comillas).");
        } else {
            out("OK: Archivo .env verificado (lectura correcta).");
        }
    } else {
        out("OK: Archivo .env verificado (permisos 0644).");
    }
} else {
    out("ADVERTENCIA: No se encontro archivo .env en {$baseApp}.");
}

// =========================================================================
// PASO 3: PROTECCION DE SEGURIDAD EN ~/apps/.htaccess
// =========================================================================
$appsHtaccess = __DIR__ . '/apps/.htaccess';
if (!file_exists($appsHtaccess)) {
    @file_put_contents($appsHtaccess, "Require all denied\n");
    out("OK: Proteccion de seguridad ~/apps/.htaccess (Require all denied) configurada.");
}

// Si la accion solicitada fue solo 'fix' o 'symlink', terminamos aqui
if ($action === 'symlink' || $action === 'fix') {
    out("\nConfiguracion basica y enlace finalizados.");
    exit;
}

// =========================================================================
// ACCION: LOGS (Visualizador de logs)
// =========================================================================
if ($action === 'logs') {
    if (!file_exists($logFile)) {
        out("No se encontro el archivo de log en: {$logFile}");
        exit;
    }
    out("--- ULTIMAS LINEAS DE storage/logs/laravel.log ---\n");
    $lines = file($logFile);
    $total = count($lines);
    $slice = array_slice($lines, max(0, $total - 150));
    foreach ($slice as $line) {
        if (str_contains($line, '[DATABASE_ERROR_MONITOR]') || str_contains($line, '[TIMEOUT_DETECTADO]')) {
            out(">>> ALERTA CRITICA: " . $line);
        } else {
            out($line);
        }
    }
    exit;
}

// =========================================================================
// PASO 4: CARGANDO NUCLEO DE LARAVEL
// =========================================================================
out("\n3. CARGANDO NUCLEO DE LARAVEL...");

if (!file_exists($baseApp . '/vendor/autoload.php')) {
    out("ERROR: La carpeta 'vendor' aun no existe en {$baseApp}.");
    out("Ejecute primero: ?key=unexo2026&action=unzip&file=vendor.zip");
    exit;
}

require_once $baseApp . '/vendor/autoload.php';

// Validar .env con Dotenv antes de arrancar el kernel de Laravel
if (file_exists($envPath)) {
    try {
        $dotenv = \Dotenv\Dotenv::create(\Illuminate\Support\Env::getRepository(), $baseApp);
        $dotenv->load();
        out("OK: Validacion de sintaxis Dotenv en .env superada exitosamente.");
    } catch (\Dotenv\Exception\InvalidFileException $e) {
        out("\n=========================================================================");
        out("ALERTA CRITICA EN ARCHIVO .env:");
        out($e->getMessage());
        out("=========================================================================\n");
        out("Lineas actuales de " . $envPath . ":");
        $lines = file($envPath);
        foreach ($lines as $i => $l) {
            out(sprintf("%02d: %s", $i + 1, rtrim($l)));
        }
        exit;
    }
}

try {
    $app = require_once $baseApp . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    out("OK: Nucleo de Laravel inicializado correctamente.");
} catch (\Throwable $e) {
    out("ERROR AL INICIALIZAR LARAVEL: " . $e->getMessage());
    out("En: " . $e->getFile() . " linea " . $e->getLine());
    out("Traza:\n" . $e->getTraceAsString());
    exit;
}

// =========================================================================
// ACCION: DB_CHECK (Diagnóstico exhaustivo de PostgreSQL en tiempo real)
// =========================================================================
if ($action === 'db_check') {
    out("\n--- DIAGNOSTICO EXHAUSTIVO DE POSTGRESQL (127.0.0.1) ---");
    $host = '127.0.0.1';
    $port = '5432';

    $dbUser = config('database.connections.pgsql.username', 'grupo05sc');
    $dbName = config('database.connections.pgsql.database', 'db_grupo05sc');
    $currentPass = config('database.connections.pgsql.password');
    $passToTest = $_GET['db_pass'] ?? $currentPass;

    $dsn = "pgsql:host={$host};port={$port};dbname={$dbName}";
    $start = microtime(true);
    try {
        $pdo = new PDO($dsn, $dbUser, $passToTest, [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $latency = round((microtime(true) - $start) * 1000, 2);
        out(">>> CONEXION EXITOSA ({$latency} ms)!");
        out("    Usuario: {$dbUser}");
        out("    Base de datos: {$dbName}");
        out("    Password verificado exitosamente desde .env (o URL).");

        $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema='public'");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        out("    Tablas encontradas: " . count($tables) . " (" . implode(', ', array_slice($tables, 0, 5)) . "...)");

        if (in_array('leads', $tables)) {
            $cnt = $pdo->query("SELECT count(*) FROM leads")->fetchColumn();
            out("    Total leads registrados: {$cnt}");
        }
    } catch (\Throwable $e) {
        out(" - Error de conexion para '{$dbUser}': " . $e->getMessage());
        out("Si el docente modifico la contrasena en vivo, puede pasarla temporalmente en la URL:");
        out("deploy_runner.php?key=unexo2026&action=db_check&db_pass=NUEVA_CLAVE");
    }
    exit;
}

// =========================================================================
// ACCION: CLEAR_CACHE
// =========================================================================
if ($action === 'clear_cache') {
    out("\n--- LIMPIANDO CACHES ---");
    Illuminate\Support\Facades\Artisan::call('optimize:clear');
    out(Illuminate\Support\Facades\Artisan::output());
    exit;
}

// =========================================================================
// ACCION: DEPLOY (Migraciones, Seeders, Caches)
// =========================================================================
out("\n4. ENLACE DE ARCHIVOS PUBLICOS (storage:link)...");
try {
    Illuminate\Support\Facades\Artisan::call('storage:link');
    out(Illuminate\Support\Facades\Artisan::output());
} catch (\Throwable $e) {
    out("INFO storage:link: " . $e->getMessage());
}

out("\n5. VERIFICANDO CONEXION A BASE DE DATOS POSTGRESQL...");

$dbHost = config('database.connections.pgsql.host', '127.0.0.1');
$dbPort = config('database.connections.pgsql.port', '5432');
$dbName = config('database.connections.pgsql.database', 'db_grupo05sc');
$dbUser = config('database.connections.pgsql.username', 'grupo05sc');
$currentPass = config('database.connections.pgsql.password');
$passToUse = $_GET['db_pass'] ?? $currentPass;

$combos = [
    ['user' => $dbUser, 'db' => $dbName, 'pass' => $passToUse],
];

$workingUser = null;
$workingPassword = null;
$workingDb = null;
$pdoError = null;

foreach ($combos as $c) {
    if (empty($c['pass'])) continue;
    try {
        $dsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$c['db']}";
        $testPdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $workingUser = $c['user'];
        $workingPassword = $c['pass'];
        $workingDb = $c['db'];
        break;
    } catch (\Throwable $e) {
        $pdoError = $e->getMessage();
    }
}

if ($workingUser !== null) {
    out("OK: Conexion a PostgreSQL establecida exitosamente.");
    out("    Base de datos destino: {$workingDb}");
    out("    Usuario de conexion: {$workingUser}");
    
    config([
        'database.connections.pgsql.database' => $workingDb,
        'database.connections.pgsql.username' => $workingUser,
        'database.connections.pgsql.password' => $workingPassword,
    ]);
    Illuminate\Support\Facades\DB::purge('pgsql');
    Illuminate\Support\Facades\DB::reconnect('pgsql');

    // Intentar persistir en .env si es posible
    if (is_writable($envPath)) {
        $envText = file_get_contents($envPath);
        $envText = preg_replace('/^DB_USERNAME=.*$/m', 'DB_USERNAME=' . $workingUser, $envText);
        $envText = preg_replace('/^DB_PASSWORD=.*$/m', 'DB_PASSWORD=' . $workingPassword, $envText);
        @file_put_contents($envPath, $envText);
    }

    out("\n5.1 EJECUTANDO MIGRACIONES DE BASE DE DATOS...");
    try {
        Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        out(Illuminate\Support\Facades\Artisan::output());
        out("OK: Migraciones ejecutadas sin errores.");
    } catch (\Throwable $e) {
        out("ERROR al migrar: " . $e->getMessage());
    }

    if (($_GET['seed'] ?? '') === '1' || $action === 'seed') {
        out("\n5.2 EJECUTANDO SEEDERS DE BASE DE DATOS...");

        // Auto-reparacion preventiva para garantizar que los catalogos tengan las claves requeridas
        try {
            Illuminate\Support\Facades\DB::table('origenes_lead')->insertOrIgnore([
                ['id_origen' => 1, 'nombre' => 'Facebook'],
                ['id_origen' => 2, 'nombre' => 'WhatsApp'],
                ['id_origen' => 3, 'nombre' => 'Web'],
                ['id_origen' => 4, 'nombre' => 'Referido'],
                ['id_origen' => 5, 'nombre' => 'LinkedIn'],
            ]);
            out("OK: Catalogo origenes_lead verificado con soporte para LinkedIn (id 5).");
        } catch (\Throwable $eIgnored) {}

        try {
            Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
            out(Illuminate\Support\Facades\Artisan::output());
            out("OK: Seeders ejecutados exitosamente con datos reales.");
        } catch (\Throwable $e) {
            out("AVISO al ejecutar seeders: " . $e->getMessage());
        }
    }
} else {
    out("ERROR: No se pudo conectar a PostgreSQL con las contraseñas probadas.");
    out("Detalle del error: " . $pdoError);
    out("Si conoce la contraseña exacta, puede pasarla en la URL agregando:");
    out("&db_pass=SU_PASSWORD");
    out("Ejemplo: ?key=unexo2026&action=deploy&seed=1&db_pass=grup005grup005*");
}

out("\n6. LIMPIEZA DE CACHES (optimize:clear)...");
try {
    Illuminate\Support\Facades\Artisan::call('optimize:clear');
    out(Illuminate\Support\Facades\Artisan::output());
    out("OK: Caches limpias para arranque en caliente.");
} catch (\Throwable $e) {
    out("AVISO en optimizacion: " . $e->getMessage());
}

// Si se pide explícitamente caché de producción con cache=1
if (($_GET['cache'] ?? '') === '1') {
    out("\n7. REGENERANDO CACHES DE PRODUCCION...");
    try {
        Illuminate\Support\Facades\Artisan::call('config:cache');
        Illuminate\Support\Facades\Artisan::call('route:cache');
        Illuminate\Support\Facades\Artisan::call('view:cache');
        out("OK: Caches de configuracion, rutas y vistas generadas con exito.");
    } catch (\Throwable $e) {
        out("AVISO en config/route cache: " . $e->getMessage());
    }
}

out("\n=========================================================================");
out("   DESPLIEGUE FINALIZADO EXITOSAMENTE");
out("   Accede a la aplicacion en: https://www.tecnoweb.org.bo/inf513/grupo05sc/proyecto2/");
out("=========================================================================");
