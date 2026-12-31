<?php
require_once __DIR__ . '/../link-watchdog.php';
require_role(admin_panel_roles(), 'admin-login');
if (!admin_panel_can($user, 'view_audit')) {
    http_response_code(403);
    exit('Access denied.');
}

$watchdogView = (string)($_GET['view'] ?? 'results');
if (!in_array($watchdogView, ['results', 'auto', 'registry', 'errors', 'platform'], true)) {
    $watchdogView = 'results';
}
$watchdogError = '';
$watchdogNotice = '';
$watchdogRuns = [];
$watchdogFindings = [];
$watchdogErrors = [];
$watchdogRunId = filter_var($_GET['run_id'] ?? null, FILTER_VALIDATE_INT);
$showAllRuns = (string)($_GET['all'] ?? '') === '1';
$watchdogStorageReady = true;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'run_full') {
            $run = link_watchdog_run($pdo, 'full', (int)$user['id']);
            $watchdogNotice = sprintf('Full scan %d finished with %d finding(s).', $run['id'], count($run['findings']));
        } elseif ($action === 'run_static') {
            $run = link_watchdog_run($pdo, 'static', (int)$user['id']);
            $watchdogNotice = sprintf('Static scan %d finished with %d finding(s).', $run['id'], count($run['findings']));
        } elseif ($action === 'run_auto') {
            $run = link_watchdog_run($pdo, 'auto', (int)$user['id']);
            $watchdogNotice = sprintf('Auto-audit %d finished with %d finding(s).', $run['id'], count($run['findings']));
        } elseif ($action === 'test_error_capture') {
            $errorId = link_watchdog_run_error_capture_test($pdo);
            $watchdogNotice = 'Test error capture was saved as log entry ' . $errorId . '.';
            $watchdogView = 'errors';
        } elseif ($action === 'clear_test_errors') {
            $deletedTestErrors = link_watchdog_clear_test_errors($pdo);
            $watchdogNotice = sprintf('Cleared %d intentional test error(s). Other Watchdog errors were kept.', $deletedTestErrors);
            $watchdogView = 'errors';
        } else {
            throw new InvalidArgumentException('Choose a valid Link Watchdog action.');
        }
    } catch (Throwable $e) {
        error_log('Admin Link Watchdog action failed: ' . get_class($e));
        $watchdogError = 'The Watchdog action could not complete. Check the Error Log and confirm migration 017 is applied.';
    }
}

try {
    if ($watchdogView === 'errors') {
        $watchdogErrors = $pdo->query(
            'SELECT id,run_id,error_type,message,created_at FROM link_watchdog_errors ORDER BY id DESC LIMIT 100'
        )->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $runFilter = $watchdogView === 'auto' ? "WHERE run_type='auto'" : '';
        $runLimit = $showAllRuns ? 100 : 20;
        $watchdogRuns = $pdo->query(
            "SELECT id,run_type,status,started_by_user_id,started_at,completed_at,pages_scanned,links_checked,findings_count,error_message
             FROM link_watchdog_runs $runFilter ORDER BY id DESC LIMIT $runLimit"
        )->fetchAll(PDO::FETCH_ASSOC);
        $selectedRunId = $watchdogRunId !== false && $watchdogRunId !== null && $watchdogRunId > 0
            ? (int)$watchdogRunId
            : (int)($watchdogRuns[0]['id'] ?? 0);
        if ($watchdogView === 'results' && $selectedRunId > 0) {
            $findingQuery = $pdo->prepare(
                'SELECT source_route,target_url,finding_type,http_status,details,created_at
                 FROM link_watchdog_findings WHERE run_id=? ORDER BY id DESC LIMIT 500'
            );
            $findingQuery->execute([$selectedRunId]);
            $watchdogFindings = $findingQuery->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    $watchdogStorageReady = false;
    if ($watchdogError === '') {
        $watchdogError = 'Watchdog storage is unavailable. Review and apply migration 017 before using this page.';
    }
    error_log('Admin Link Watchdog data lookup failed: ' . get_class($e));
}

$watchdogBaseUrl = '';
try {
    $watchdogBaseUrl = link_watchdog_site_base();
} catch (Throwable) {
    $watchdogBaseUrl = 'APP_URL is not configured';
}
$latestAutoRun = null;
foreach ($watchdogRuns as $runRow) {
    if ($runRow['run_type'] === 'auto') {
        $latestAutoRun = $runRow;
        break;
    }
}
?>
<section class="panel-page admin-panel link-watchdog">
    <div class="container">
        <div class="panel-heading">
            <div><p>Operations monitoring</p><h1>Link Watchdog</h1></div>
            <a class="button ghost" href="<?= esc(app_url('admin-dashboard')) ?>">Admin dashboard</a>
        </div>
        <?php if ($watchdogError): ?><p class="form-error" role="alert"><?= esc($watchdogError) ?></p><?php endif; ?>
        <?php if ($watchdogNotice): ?><p class="form-success" role="status"><?= esc($watchdogNotice) ?></p><?php endif; ?>
        <div class="panel-card">
            <div class="panel-card-head">
                <div><h2>Scan portal pages and internal links</h2><p>Full scans check registered routes and up to 250 same-site URLs per run. Static scans validate route registration and page files. Configure the hosting cron for 10-minute auto-audits.</p></div>
                <div class="watchdog-actions">
                    <form method="post"><?= csrf_field() ?><button class="button primary" name="action" value="run_full">Run Full Scan</button></form>
                    <form method="post"><?= csrf_field() ?><button class="button ghost" name="action" value="run_static">Static Scan Only</button></form>
                    <form method="post"><?= csrf_field() ?><button class="button ghost" name="action" value="run_auto">Run Auto-Audit Now</button></form>
                    <form method="post"><?= csrf_field() ?><button class="button ghost" name="action" value="test_error_capture">Test Error Capture</button></form>
                    <a class="button ghost" href="<?= esc(app_url('', ['page' => 'link-watchdog', 'view' => 'errors'])) ?>">Error Log / Show All</a>
                    <a class="button ghost" href="<?= esc(app_url('', ['page' => 'link-watchdog', 'view' => 'platform'])) ?>">Platform Status</a>
                </div>
            </div>
            <nav class="admin-tabs" aria-label="Link Watchdog sections">
                <a href="<?= esc(app_url('', ['page' => 'link-watchdog', 'view' => 'results'])) ?>"<?= $watchdogView === 'results' ? ' aria-current="page"' : '' ?>>Scan Results</a>
                <a href="<?= esc(app_url('', ['page' => 'link-watchdog', 'view' => 'auto'])) ?>"<?= $watchdogView === 'auto' ? ' aria-current="page"' : '' ?>>Auto Audit</a>
                <a href="<?= esc(app_url('', ['page' => 'link-watchdog', 'view' => 'registry'])) ?>"<?= $watchdogView === 'registry' ? ' aria-current="page"' : '' ?>>Page Registry</a>
            </nav>
        </div>

        <?php if ($watchdogView === 'registry'): ?>
            <div class="panel-card">
                <div class="panel-card-head"><h2>Page Registry</h2><span><?= count(link_watchdog_page_registry()) ?> registered routes</span></div>
                <div class="table-wrap"><table><thead><tr><th>Page</th><th>Route</th><th>Access</th><th>File</th></tr></thead><tbody>
                    <?php foreach (link_watchdog_page_registry() as $entry): ?>
                        <tr>
                            <td><?= esc($entry['label']) ?></td>
                            <td><code><?= esc($entry['path']) ?></code></td>
                            <td><?= esc(ucfirst($entry['access'])) ?></td>
                            <td><?= is_file(__DIR__ . '/' . $entry['page'] . '.php') ? 'Present' : 'Missing' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table></div>
            </div>
        <?php elseif ($watchdogView === 'platform'): ?>
            <div class="panel-card">
                <div class="panel-card-head"><h2>Platform Status</h2></div>
                <div class="stat-grid">
                    <article><span>Database storage</span><strong><?= $watchdogStorageReady ? 'Ready' : 'Needs setup' ?></strong><small>Requires migration 017</small></article>
                    <article><span>HTTP scanner</span><strong><?= function_exists('curl_init') ? 'Available' : 'Unavailable' ?></strong><small>PHP cURL extension</small></article>
                    <article><span>Site URL</span><strong><?= esc($watchdogBaseUrl) ?></strong><small>From APP_URL</small></article>
                    <article><span>Latest auto-audit</span><strong><?= $latestAutoRun ? esc(ucfirst((string)$latestAutoRun['status'])) : 'Not recorded' ?></strong><small><?= $latestAutoRun ? esc((string)$latestAutoRun['started_at']) : 'Cron has not run yet' ?></small></article>
                </div>
                <p>Adding the code does not create a hosting schedule automatically. Configure the 10-minute command from the Link Watchdog cron instructions.</p>
            </div>
        <?php elseif ($watchdogView === 'errors'): ?>
            <div class="panel-card">
                <div class="panel-card-head"><h2>Error Log</h2><span><?= count($watchdogErrors) ?> recent entries</span></div>
                <form method="post"><?= csrf_field() ?><button class="button ghost" name="action" value="clear_test_errors" data-confirm="Clear only intentional test_capture entries? Real Watchdog errors will be kept.">Clear test entries</button></form>
                <?php if (!$watchdogErrors): ?><p>No Watchdog errors recorded.</p><?php else: ?>
                    <div class="table-wrap"><table><thead><tr><th>Time</th><th>Type</th><th>Run</th><th>Message</th></tr></thead><tbody>
                        <?php foreach ($watchdogErrors as $entry): ?><tr><td><?= esc($entry['created_at']) ?></td><td><?= esc($entry['error_type']) ?></td><td><?= esc($entry['run_id'] ?? '—') ?></td><td><?= esc($entry['message']) ?></td></tr><?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="panel-card">
                <div class="panel-card-head">
                    <h2><?= $watchdogView === 'auto' ? 'Auto Audit' : 'Scan Results' ?></h2>
                    <a href="<?= esc(app_url('', ['page' => 'link-watchdog', 'view' => $watchdogView, 'all' => 1])) ?>">Show all</a>
                </div>
                <?php if (!$watchdogRuns): ?><p>No scans recorded yet. Run a scan or configure the cron job.</p><?php else: ?>
                    <div class="table-wrap"><table><thead><tr><th>Started</th><th>Type</th><th>Status</th><th>Pages</th><th>Links</th><th>Findings</th><th></th></tr></thead><tbody>
                        <?php foreach ($watchdogRuns as $runRow): ?>
                            <tr>
                                <td><?= esc($runRow['started_at']) ?></td><td><?= esc(strtoupper((string)$runRow['run_type'])) ?></td>
                                <td><?= esc(ucfirst((string)$runRow['status'])) ?></td><td><?= (int)$runRow['pages_scanned'] ?></td>
                                <td><?= (int)$runRow['links_checked'] ?></td><td><?= (int)$runRow['findings_count'] ?></td>
                                <td><a href="<?= esc(app_url('', ['page' => 'link-watchdog', 'view' => 'results', 'run_id' => (int)$runRow['id']])) ?>">Details</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </div>
            <?php if ($watchdogView === 'results' && $watchdogFindings): ?>
                <div class="panel-card">
                    <div class="panel-card-head"><h2>Findings</h2><span><?= count($watchdogFindings) ?> shown</span></div>
                    <div class="table-wrap"><table><thead><tr><th>Source</th><th>Problem URL</th><th>Type</th><th>HTTP</th><th>Details</th></tr></thead><tbody>
                        <?php foreach ($watchdogFindings as $finding): ?><tr>
                            <td><?= esc($finding['source_route']) ?></td><td><code><?= esc($finding['target_url']) ?></code></td>
                            <td><?= esc($finding['finding_type']) ?></td><td><?= esc($finding['http_status'] ?? '—') ?></td><td><?= esc($finding['details']) ?></td>
                        </tr><?php endforeach; ?>
                    </tbody></table></div>
                </div>
            <?php elseif ($watchdogView === 'results' && $watchdogRuns): ?>
                <div class="panel-card"><p>No findings for the selected run.</p></div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
