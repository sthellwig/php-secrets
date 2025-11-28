<?php
require_once 'vendor/autoload.php';

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use GuzzleHttp\Client;
// Twig 1.18.0 verwendet Twig_ Namespace (alte Version)
require_once 'vendor/twig/twig/lib/Twig/Autoloader.php';
Twig_Autoloader::register();

// Schwachstelle 1: Monolog 1.7.0 - Log Injection
// CVE-2021-45046 ähnliche Probleme mit Log-Injection
$logger = new Logger('app');
$logger->pushHandler(new StreamHandler('logs/app.log', Logger::WARNING));

// Benutzereingabe wird direkt geloggt (Log Injection)
$userInput = $_GET['message'] ?? 'Default message';
$logger->warning('User message: ' . $userInput);

// Schwachstelle 2: Guzzle 6.0.0 - SSRF (Server-Side Request Forgery)
// Alte Version ohne ausreichende URL-Validierung
$client = new Client();
$url = $_GET['url'] ?? 'https://example.com';

try {
    // Keine Validierung der URL - SSRF möglich
    $response = $client->get($url);
    $body = $response->getBody()->getContents();
    echo "<h2>Response von $url:</h2>";
    echo "<pre>" . htmlspecialchars($body) . "</pre>";
} catch (Exception $e) {
    echo "<p>Fehler: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Schwachstelle 3: Twig 1.18.0 - Template Injection / Code Injection
// Alte Version mit bekannten Template-Injection-Schwachstellen
$loader = new Twig_Loader_Filesystem(__DIR__ . '/templates');
$twig = new Twig_Environment($loader, [
    'autoescape' => false, // Schwachstelle: Auto-Escape deaktiviert
    'debug' => true
]);

// Benutzereingabe wird direkt in Template verwendet
$templateName = $_GET['template'] ?? 'default.html';
$userData = [
    'name' => $_GET['name'] ?? 'Gast',
    'message' => $_GET['message'] ?? 'Keine Nachricht'
];

try {
    // Keine Validierung des Template-Namens - Path Traversal möglich
    echo $twig->render($templateName, $userData);
} catch (Exception $e) {
    echo "<p>Template Fehler: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Schwachstelle 4: Unsichere Deserialisierung
if (isset($_POST['data'])) {
    // Gefährlich: Deserialisierung von Benutzereingaben
    $data = unserialize($_POST['data']);
    echo "<h3>Deserialisierte Daten:</h3>";
    var_dump($data);
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Vulnerable PHP App</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ccc; }
        input, textarea { width: 300px; margin: 5px 0; }
    </style>
</head>
<body>
    <h1>Vulnerable PHP Application</h1>
    
    <div class="section">
        <h2>1. Log Injection Test</h2>
        <form method="GET">
            <input type="text" name="message" placeholder="Nachricht (wird geloggt)" value="<?php echo htmlspecialchars($_GET['message'] ?? ''); ?>">
            <button type="submit">Senden</button>
        </form>
    </div>
    
    <div class="section">
        <h2>2. SSRF Test</h2>
        <form method="GET">
            <input type="text" name="url" placeholder="URL (z.B. http://localhost:8080)" value="<?php echo htmlspecialchars($_GET['url'] ?? ''); ?>">
            <button type="submit">Anfrage senden</button>
        </form>
    </div>
    
    <div class="section">
        <h2>3. Template Injection Test</h2>
        <form method="GET">
            <input type="text" name="template" placeholder="Template Name" value="<?php echo htmlspecialchars($_GET['template'] ?? 'default.html'); ?>">
            <input type="text" name="name" placeholder="Name" value="<?php echo htmlspecialchars($_GET['name'] ?? ''); ?>">
            <input type="text" name="message" placeholder="Nachricht" value="<?php echo htmlspecialchars($_GET['message'] ?? ''); ?>">
            <button type="submit">Template rendern</button>
        </form>
    </div>
    
    <div class="section">
        <h2>4. Unsichere Deserialisierung</h2>
        <form method="POST">
            <textarea name="data" placeholder="Serialisierte Daten"><?php echo htmlspecialchars($_POST['data'] ?? ''); ?></textarea>
            <button type="submit">Deserialisieren</button>
        </form>
    </div>
    
    <div class="section">
        <h2>Hinweis</h2>
        <p><strong>Diese App enthält absichtlich Schwachstellen für Sicherheitstests!</strong></p>
        <p>Nicht in Produktion verwenden!</p>
    </div>
</body>
</html>

