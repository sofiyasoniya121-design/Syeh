<?php
$supportStaff = support_ticket_staff_can_manage($user ?? []);
if ($supportStaff) {
    require_role(admin_panel_roles(), 'admin-login');
} else {
    require_role(['customer', 'seller'], ($user['role'] ?? '') === 'seller' ? 'seller-login' : 'login');
}

$supportCategories = [
    'order' => 'Order',
    'payment' => 'Payment',
    'account' => 'Account',
    'returns' => 'Return or refund',
    'seller' => 'Seller account',
    'other' => 'Other',
];
$supportStatuses = [
    'open' => 'Open',
    'waiting_customer' => $supportStaff ? 'Waiting for customer' : 'Waiting for you',
    'resolved' => 'Resolved',
    'closed' => 'Closed',
];
$supportContentHtml = site_content_blocks_html(site_content_public_blocks($pdo, 'support') ?? []);
$supportError = '';
$supportLoadError = '';
$supportSuccess = (string)($_SESSION['support_success'] ?? '');
unset($_SESSION['support_success']);
$selectedTicketId = filter_var($_GET['ticket_id'] ?? null, FILTER_VALIDATE_INT);
$selectedTicketId = $selectedTicketId !== false && $selectedTicketId !== null && $selectedTicketId > 0 ? $selectedTicketId : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $ticketId = filter_var($_POST['ticket_id'] ?? null, FILTER_VALIDATE_INT);
    $message = trim((string)($_POST['message'] ?? ''));

    try {
        if ($action === 'create_support_ticket' && !$supportStaff) {
            $attempts = $_SESSION['support_ticket_attempts'] ?? ['count' => 0, 'started_at' => time()];
            if (!is_array($attempts) || !isset($attempts['count'], $attempts['started_at']) || time() - (int)$attempts['started_at'] >= 900) {
                $attempts = ['count' => 0, 'started_at' => time()];
            }
            $attempts['count'] = (int)$attempts['count'] + 1;
            $_SESSION['support_ticket_attempts'] = $attempts;
            if ($attempts['count'] > 5) {
                throw new InvalidArgumentException('Too many new tickets. Please wait 15 minutes before trying again.');
            }

            $subject = trim((string)($_POST['subject'] ?? ''));
            $category = (string)($_POST['category'] ?? '');
            if ($subject === '' || strlen($subject) > 180 || !isset($supportCategories[$category]) || $message === '' || strlen($message) > 5000) {
                throw new InvalidArgumentException('Enter a subject, choose a valid topic, and write a message of up to 5,000 characters.');
            }

            $pdo->beginTransaction();
            $ticketNumber = 'AE-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $ticketInsert = $pdo->prepare('INSERT INTO support_tickets (ticket_number,user_id,subject,category) VALUES (?,?,?,?)');
            $ticketInsert->execute([$ticketNumber, (int)$user['id'], $subject, $category]);
            $ticketId = (int)$pdo->lastInsertId();
            $messageInsert = $pdo->prepare('INSERT INTO support_ticket_messages (ticket_id,author_user_id,author_name,author_type,message) VALUES (?,?,?,?,?)');
            $messageInsert->execute([$ticketId, (int)$user['id'], (string)$user['name'], (string)$user['role'], $message]);
            $pdo->commit();
            audit_log('support_ticket_created', ['ticket_id' => $ticketId]);
            $_SESSION['support_success'] = 'Your support request has been submitted.';
            header('Location: ' . app_url('support', ['ticket_id' => $ticketId]));
            exit;
        }

        if ($ticketId === false || $ticketId < 1) {
            throw new InvalidArgumentException('Choose a valid support ticket.');
        }

        if ($action === 'reply_support_ticket') {
            if ($message === '' || strlen($message) > 5000) {
                throw new InvalidArgumentException('Write a message of up to 5,000 characters.');
            }
            $pdo->beginTransaction();
            $lockSql = 'SELECT id,status FROM support_tickets WHERE id=?' . ($supportStaff ? '' : ' AND user_id=?') . ' FOR UPDATE';
            $ticketLock = $pdo->prepare($lockSql);
            $ticketLock->execute($supportStaff ? [$ticketId] : [$ticketId, (int)$user['id']]);
            $ticket = $ticketLock->fetch(PDO::FETCH_ASSOC);
            if (!$ticket) {
                throw new RuntimeException('Support ticket was not found.');
            }
            if ($ticket['status'] === 'closed') {
                throw new InvalidArgumentException('This ticket is closed. Please create a new support request.');
            }
            $authorType = $supportStaff ? 'support' : (string)$user['role'];
            $authorName = $supportStaff ? 'Alien Enterprise Support' : (string)$user['name'];
            $messageInsert = $pdo->prepare('INSERT INTO support_ticket_messages (ticket_id,author_user_id,author_name,author_type,message) VALUES (?,?,?,?,?)');
            $messageInsert->execute([$ticketId, (int)$user['id'], $authorName, $authorType, $message]);
            $nextStatus = $supportStaff ? 'waiting_customer' : 'open';
            $ticketUpdate = $pdo->prepare('UPDATE support_tickets SET status=? WHERE id=?');
            $ticketUpdate->execute([$nextStatus, $ticketId]);
            $pdo->commit();
            audit_log($supportStaff ? 'support_ticket_replied' : 'support_ticket_customer_replied', ['ticket_id' => $ticketId]);
            $_SESSION['support_success'] = 'Your reply has been added.';
            header('Location: ' . app_url('support', ['ticket_id' => $ticketId]));
            exit;
        }

        if ($action === 'update_support_ticket' && $supportStaff) {
            $status = (string)($_POST['status'] ?? '');
            if (!isset($supportStatuses[$status])) {
                throw new InvalidArgumentException('Choose a valid ticket status.');
            }
            $ticketUpdate = $pdo->prepare('UPDATE support_tickets SET status=? WHERE id=?');
            $ticketUpdate->execute([$status, $ticketId]);
            if ($ticketUpdate->rowCount() === 0) {
                $ticketExists = $pdo->prepare('SELECT id FROM support_tickets WHERE id=?');
                $ticketExists->execute([$ticketId]);
                if (!$ticketExists->fetchColumn()) {
                    throw new RuntimeException('Support ticket was not found.');
                }
            }
            audit_log('support_ticket_status_updated', ['ticket_id' => $ticketId, 'status' => $status]);
            $_SESSION['support_success'] = 'Ticket status updated.';
            header('Location: ' . app_url('support', ['ticket_id' => $ticketId]));
            exit;
        }

        throw new InvalidArgumentException('This support action is not available.');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Support ticket database action failed: ' . $e->getMessage());
        $supportError = 'The support request could not be processed because the support service is unavailable.';
        $selectedTicketId = $ticketId !== false && $ticketId > 0 ? $ticketId : null;
    } catch (InvalidArgumentException | RuntimeException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $supportError = $e->getMessage();
        $selectedTicketId = $ticketId !== false && $ticketId > 0 ? $ticketId : null;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Support ticket action failed: ' . $e->getMessage());
        $supportError = 'The support request could not be processed. Please try again.';
        $selectedTicketId = $ticketId !== false && $ticketId > 0 ? $ticketId : null;
    }
}

$ticketFilter = (string)($_GET['status'] ?? 'open');
if (!$supportStaff || (!isset($supportStatuses[$ticketFilter]) && $ticketFilter !== 'all')) {
    $ticketFilter = $supportStaff ? 'open' : 'all';
}

try {
    if ($supportStaff) {
        $ticketsSql = 'SELECT t.id,t.ticket_number,t.user_id,t.subject,t.category,t.status,t.created_at,t.updated_at,u.name AS requester_name,u.email AS requester_email FROM support_tickets t INNER JOIN users u ON u.id=t.user_id';
        if ($ticketFilter !== 'all') {
            $ticketsStmt = $pdo->prepare($ticketsSql . ' WHERE t.status=? ORDER BY t.updated_at DESC LIMIT 100');
            $ticketsStmt->execute([$ticketFilter]);
        } else {
            $ticketsStmt = $pdo->query($ticketsSql . ' ORDER BY FIELD(t.status,\'open\',\'waiting_customer\',\'resolved\',\'closed\'),t.updated_at DESC LIMIT 100');
        }
    } else {
        $ticketsStmt = $pdo->prepare('SELECT id,ticket_number,user_id,subject,category,status,created_at,updated_at FROM support_tickets WHERE user_id=? ORDER BY updated_at DESC LIMIT 100');
        $ticketsStmt->execute([(int)$user['id']]);
    }
    $supportTickets = $ticketsStmt->fetchAll(PDO::FETCH_ASSOC);

    $selectedTicket = null;
    $ticketMessages = [];
    if ($selectedTicketId !== null) {
        $ticketSql = 'SELECT t.id,t.ticket_number,t.user_id,t.subject,t.category,t.status,t.created_at,t.updated_at,u.name AS requester_name,u.email AS requester_email FROM support_tickets t INNER JOIN users u ON u.id=t.user_id WHERE t.id=?';
        $ticketStmt = $pdo->prepare($ticketSql . ($supportStaff ? '' : ' AND t.user_id=?'));
        $ticketStmt->execute($supportStaff ? [$selectedTicketId] : [$selectedTicketId, (int)$user['id']]);
        $selectedTicket = $ticketStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($selectedTicket) {
            $messagesStmt = $pdo->prepare('SELECT author_name,author_type,message,created_at FROM support_ticket_messages WHERE ticket_id=? ORDER BY id ASC');
            $messagesStmt->execute([$selectedTicketId]);
            $ticketMessages = $messagesStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    error_log('Support ticket page load failed: ' . $e->getMessage());
    $supportLoadError = 'Support is temporarily unavailable. Please use the Contact page while the support service is restored.';
    $supportTickets = [];
    $selectedTicket = null;
    $ticketMessages = [];
}
?>
<section class="page-head">
    <div class="container"><p class="section-label"><?= $supportStaff ? 'Admin support inbox' : 'Customer care' ?></p><h1><?= $supportStaff ? 'Support tickets' : 'Support' ?></h1></div>
</section>
<section class="section">
    <div class="container">
        <?php if ($supportContentHtml !== ''): ?><div class="auth-content-blocks"><?= $supportContentHtml ?></div><?php endif; ?>
        <?php if ($supportError !== ''): ?><p class="form-error" role="alert"><?= esc($supportError) ?></p><?php endif; ?>
        <?php if ($supportSuccess !== ''): ?><p class="form-success" role="status"><?= esc($supportSuccess) ?></p><?php endif; ?>
        <?php if ($supportLoadError !== ''): ?><p class="form-error" role="alert"><?= esc($supportLoadError) ?></p><?php endif; ?>
        <div class="support-layout">
            <div class="panel-card">
                <?php if ($supportStaff): ?>
                    <div class="panel-card-head"><h2>Inbox</h2><span>Latest 100 tickets</span></div>
                    <nav class="pagination" aria-label="Filter support tickets">
                        <?php foreach (['open' => 'Open', 'waiting_customer' => 'Waiting for customer', 'resolved' => 'Resolved', 'closed' => 'Closed', 'all' => 'All'] as $filter => $label): ?>
                            <a href="<?= esc(app_url('support', ['status' => $filter])) ?>"<?= $ticketFilter === $filter ? ' aria-current="page"' : '' ?>><?= esc($label) ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php elseif ($supportLoadError === ''): ?>
                    <h2>Start a support request</h2>
                    <p>Describe the issue without sharing passwords, OTPs, or full payment-card details.</p>
                    <form method="post" action="<?= esc(app_url('support')) ?>" class="form-grid">
                        <?= csrf_field() ?><input type="hidden" name="action" value="create_support_ticket">
                        <label class="full"><span>Subject</span><input name="subject" maxlength="180" required></label>
                        <label class="full"><span>Topic</span><select name="category" required><?php foreach ($supportCategories as $value => $label): ?><option value="<?= esc($value) ?>"><?= esc($label) ?></option><?php endforeach; ?></select></label>
                        <label class="full"><span>Message</span><textarea name="message" rows="5" maxlength="5000" required></textarea></label>
                        <button class="button primary" type="submit">Submit request</button>
                    </form>
                <?php endif; ?>
                <?php if ($supportLoadError === ''): ?>
                <?php if (!$supportTickets): ?><p>No support tickets yet.</p><?php else: ?>
                    <div class="support-ticket-list">
                        <?php foreach ($supportTickets as $ticket): ?>
                            <article class="support-ticket-row">
                                <div><strong><a href="<?= esc(app_url('support', ['ticket_id' => (int)$ticket['id'], 'status' => $ticketFilter])) ?>"><?= esc($ticket['ticket_number']) ?> · <?= esc($ticket['subject']) ?></a></strong>
                                    <small><?= esc($supportCategories[$ticket['category']] ?? 'Other') ?> · <?= esc($supportStatuses[$ticket['status']] ?? 'Open') ?> · Updated <?= esc(date('d M Y H:i', strtotime((string)$ticket['updated_at']))) ?></small>
                                    <?php if ($supportStaff): ?><small><?= esc($ticket['requester_name']) ?> · <?= esc($ticket['requester_email'] ?? '') ?></small><?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if ($selectedTicket): ?>
                <div class="panel-card">
                    <div class="panel-card-head"><div><h2><?= esc($selectedTicket['subject']) ?></h2><small><?= esc($selectedTicket['ticket_number']) ?> · <?= esc($supportCategories[$selectedTicket['category']] ?? 'Other') ?></small></div><span class="status <?= in_array($selectedTicket['status'], ['resolved', 'closed'], true) ? 'live' : 'pending' ?>"><?= esc($supportStatuses[$selectedTicket['status']] ?? 'Open') ?></span></div>
                    <?php if ($supportStaff): ?><p>Requester: <?= esc($selectedTicket['requester_name']) ?> · <?= esc($selectedTicket['requester_email'] ?? '') ?></p>
                        <form method="post" action="<?= esc(app_url('support', ['ticket_id' => $selectedTicketId, 'status' => $ticketFilter])) ?>" class="form-grid">
                            <?= csrf_field() ?><input type="hidden" name="action" value="update_support_ticket"><input type="hidden" name="ticket_id" value="<?= (int)$selectedTicketId ?>">
                            <label><span>Ticket status</span><select name="status"><?php foreach ($supportStatuses as $value => $label): ?><option value="<?= esc($value) ?>" <?= $selectedTicket['status'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></label>
                            <button type="submit">Update status</button>
                        </form>
                    <?php endif; ?>
                    <div class="support-messages">
                        <?php foreach ($ticketMessages as $ticketMessage): ?>
                            <article class="support-message"><div><strong><?= esc($ticketMessage['author_name']) ?></strong><small><?= esc(date('d M Y H:i', strtotime((string)$ticketMessage['created_at']))) ?></small></div><p><?= nl2br(esc($ticketMessage['message'])) ?></p></article>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($selectedTicket['status'] !== 'closed'): ?>
                        <form method="post" action="<?= esc(app_url('support', ['ticket_id' => $selectedTicketId, 'status' => $ticketFilter])) ?>" class="form-grid">
                            <?= csrf_field() ?><input type="hidden" name="action" value="reply_support_ticket"><input type="hidden" name="ticket_id" value="<?= (int)$selectedTicketId ?>">
                            <label class="full"><span><?= $supportStaff ? 'Reply to customer' : 'Your reply' ?></span><textarea name="message" rows="4" maxlength="5000" required></textarea></label>
                            <button class="button primary" type="submit">Send reply</button>
                        </form>
                    <?php else: ?><p>This ticket is closed. Create a new request if you need more help.</p><?php endif; ?>
                </div>
            <?php elseif ($selectedTicketId !== null): ?>
                <p class="form-error" role="alert">This support ticket is unavailable.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
