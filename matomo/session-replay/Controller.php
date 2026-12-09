<?php

namespace Piwik\Plugins\SessionReplay;

use Piwik\Common;
use Piwik\Db;
use Piwik\Piwik;
use Piwik\Plugins\SitesManager\Model as SitesModel;
use Piwik\Request;
use Piwik\View;

class Controller extends \Piwik\Plugin\Controller
{
    private const MAX_PAYLOAD_BYTES = 65536;
    private const MAX_CHUNKS_PER_SESSION = 60;
    private const RETENTION_DAYS = 7;

    public function record(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->respond(['error' => 'POST required'], 405);
        }

        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($contentLength > self::MAX_PAYLOAD_BYTES) {
            $this->respond(['error' => 'Payload too large'], 413);
        }

        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $rawPayload = file_get_contents('php://input', false, null, 0, self::MAX_PAYLOAD_BYTES + 1);
        if ($rawPayload === false || strlen($rawPayload) > self::MAX_PAYLOAD_BYTES) {
            $this->respond(['error' => 'Payload too large'], 413);
        }

        try {
            $payload = json_decode($rawPayload, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $this->respond(['error' => 'Invalid JSON'], 400);
        }

        if (!is_array($payload)) {
            $this->respond(['error' => 'Invalid payload'], 400);
        }

        $idSite = filter_var($payload['siteId'] ?? null, FILTER_VALIDATE_INT);
        $sessionId = $payload['sessionId'] ?? '';
        $chunkIndex = filter_var($payload['chunkIndex'] ?? null, FILTER_VALIDATE_INT);
        $events = $payload['events'] ?? null;
        if (
            $idSite === false || $idSite < 1
            || !is_string($sessionId) || !preg_match('/\A[a-f0-9]{32}\z/', $sessionId)
            || $chunkIndex === false || $chunkIndex < 0 || $chunkIndex >= self::MAX_CHUNKS_PER_SESSION
            || !is_array($events) || !array_is_list($events) || count($events) > 1000
        ) {
            $this->respond(['error' => 'Invalid replay data'], 400);
        }

        if (!$this->originIsAllowed((int) $idSite, $origin)) {
            $this->respond(['error' => 'Origin is not registered for this site'], 403);
        }

        $pagePath = $payload['pagePath'] ?? '/';
        if (!is_string($pagePath)) {
            $pagePath = '/';
        }
        $pagePath = parse_url($pagePath, PHP_URL_PATH) ?: '/';
        $pagePath = mb_substr($pagePath, 0, 2048);

        $eventJson = json_encode($events, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $compressed = gzencode($eventJson, 6);
        if ($compressed === false) {
            $this->respond(['error' => 'Could not compress replay data'], 500);
        }

        $sessionsTable = Common::prefixTable('session_replay');
        $chunksTable = Common::prefixTable('session_replay_chunk');

        if ($chunkIndex === 0) {
            Db::query(
                "DELETE FROM `$chunksTable`
                 WHERE `created_at` < DATE_SUB(UTC_TIMESTAMP(), INTERVAL " . self::RETENTION_DAYS . " DAY)
                 LIMIT 1000"
            );
            Db::query(
                "DELETE FROM `$sessionsTable`
                 WHERE `updated_at` < DATE_SUB(UTC_TIMESTAMP(), INTERVAL " . self::RETENTION_DAYS . " DAY)
                 LIMIT 1000"
            );
            Db::query(
                "INSERT INTO `$sessionsTable`
                    (`idsite`, `session_id`, `started_at`, `updated_at`, `page_path`)
                 VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP(), ?)
                 ON DUPLICATE KEY UPDATE `updated_at` = UTC_TIMESTAMP(), `page_path` = VALUES(`page_path`)",
                [(int) $idSite, $sessionId, $pagePath]
            );
        } else {
            Db::query(
                "UPDATE `$sessionsTable`
                 SET `updated_at` = UTC_TIMESTAMP()
                 WHERE `idsite` = ? AND `session_id` = ?",
                [(int) $idSite, $sessionId]
            );
        }

        Db::query(
            "INSERT INTO `$chunksTable`
                (`idsite`, `session_id`, `chunk_index`, `created_at`, `payload`)
             VALUES (?, ?, ?, UTC_TIMESTAMP(), ?)
             ON DUPLICATE KEY UPDATE `created_at` = UTC_TIMESTAMP(), `payload` = VALUES(`payload`)",
            [(int) $idSite, $sessionId, (int) $chunkIndex, $compressed]
        );

        $this->respond(['ok' => true]);
    }

    public function index()
    {
        $idSite = Request::fromRequest()->getIntegerParameter('idSite', 0);
        Piwik::checkUserHasViewAccess($idSite);

        $sessionsTable = Common::prefixTable('session_replay');
        $sessions = Db::fetchAll(
            "SELECT `session_id`, `started_at`, `updated_at`, `page_path`
             FROM `$sessionsTable`
             WHERE `idsite` = ?
             ORDER BY `updated_at` DESC
             LIMIT 50",
            [$idSite]
        );

        $view = new View('@SessionReplay/index');
        $view->idSite = $idSite;
        $view->sessions = $sessions;
        return $view->render();
    }

    public function watch()
    {
        $request = Request::fromRequest();
        $idSite = $request->getIntegerParameter('idSite', 0);
        $sessionId = $request->getStringParameter('sessionId', '');
        Piwik::checkUserHasViewAccess($idSite);
        if (!preg_match('/\A[a-f0-9]{32}\z/', $sessionId)) {
            throw new \InvalidArgumentException('Invalid replay session');
        }

        $view = new View('@SessionReplay/watch');
        $view->idSite = $idSite;
        $view->sessionId = $sessionId;
        return $view->render();
    }

    public function load(): void
    {
        $request = Request::fromRequest();
        $idSite = $request->getIntegerParameter('idSite', 0);
        $sessionId = $request->getStringParameter('sessionId', '');
        Piwik::checkUserHasViewAccess($idSite);
        if (!preg_match('/\A[a-f0-9]{32}\z/', $sessionId)) {
            $this->respond(['error' => 'Invalid replay session'], 400);
        }

        $chunksTable = Common::prefixTable('session_replay_chunk');
        $rows = Db::fetchAll(
            "SELECT `payload` FROM `$chunksTable`
             WHERE `idsite` = ? AND `session_id` = ?
             ORDER BY `chunk_index` ASC
             LIMIT " . self::MAX_CHUNKS_PER_SESSION,
            [$idSite, $sessionId]
        );
        if (!$rows) {
            $this->respond(['error' => 'Replay not found'], 404);
        }

        $events = [];
        foreach ($rows as $row) {
            $json = gzdecode($row['payload']);
            if ($json === false) {
                throw new \RuntimeException('Stored replay chunk is corrupt');
            }
            $chunkEvents = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($chunkEvents) || !array_is_list($chunkEvents)) {
                throw new \RuntimeException('Stored replay chunk has an invalid format');
            }
            array_push($events, ...$chunkEvents);
        }

        $this->respond(['events' => $events]);
    }

    private function originIsAllowed(int $idSite, string $origin): bool
    {
        $originParts = parse_url($origin);
        if (
            !is_array($originParts)
            || !isset($originParts['scheme'], $originParts['host'])
            || !in_array(strtolower($originParts['scheme']), ['http', 'https'], true)
        ) {
            return false;
        }

        $originPort = $originParts['port'] ?? (strtolower($originParts['scheme']) === 'https' ? 443 : 80);
        $knownUrls = (new SitesModel())->getSiteUrlsFromId($idSite);
        foreach ($knownUrls as $knownUrl) {
            $siteParts = parse_url($knownUrl);
            if (!is_array($siteParts) || !isset($siteParts['scheme'], $siteParts['host'])) {
                continue;
            }
            $sitePort = $siteParts['port'] ?? (strtolower($siteParts['scheme']) === 'https' ? 443 : 80);
            if (
                strtolower($originParts['scheme']) === strtolower($siteParts['scheme'])
                && strtolower($originParts['host']) === strtolower($siteParts['host'])
                && $originPort === $sitePort
            ) {
                header('Access-Control-Allow-Origin: ' . $origin);
                header('Vary: Origin');
                return true;
            }
        }

        return false;
    }

    private function respond(array $body, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }
}
