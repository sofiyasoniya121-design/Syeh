<?php
require_once dirname(__DIR__) . '/support-ticket-operations.php';

$supportStaff = support_ticket_staff_can_manage($user ?? []);
if ($supportStaff) {
    require_role(admin_panel_roles(), 'admin-login');
} else {
    require_role(['customer', 'seller'], ($user['role'] ?? '') === 'seller' ? 'seller-login' : 'login');
}

$supportCategories = [
    'order' => app_translate('Order'),
    'payment' => app_translate('Payment'),
    'account' => app_translate('Account'),
    'returns' => app_translate('Return or refund'),
    'seller' => app_translate('Seller account'),
    'other' => app_translate('Other'),
];
$supportStatuses = [
    'open' => app_translate('Open'),
    'waiting_customer' => $supportStaff ? app_translate('Waiting for customer') : app_translate('Waiting for you'),
    'resolved' => app_translate('Resolved'),
    'closed' => app_translate('Closed'),
];
$supportStaffFilters = $supportStatuses + [
    'disputes' => app_translate('Order disputes'),
    'all' => app_translate('All'),
];
$supportContentHtml = site_content_blocks_html(site_content_public_blocks($pdo, 'support') ?? []);
$supportError = '';
$supportLoadError = '';
$supportSuccess = (string)($_SESSION['support_success'] ?? '');
unset($_SESSION['support_success']);
$selectedTicketId = filter_var($_GET['ticket_id'] ?? null, FILTER_VALIDATE_INT);
$selectedTicketId = $selectedTicketId !== false && $selectedTicketId !== null && $selectedTicketId > 0 ? $selectedTicketId : null;
$ticketFilter = (string)($_GET['status'] ?? 'open');
if (!$supportStaff || !isset($supportStaffFilters[$ticketFilter])) {
    $ticketFilter = $supportStaff ? 'open' : 'all';
}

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
            $orderId = support_ticket_resolve_order_link($pdo, $_POST['order_id'] ?? '', (string)($user['role'] ?? ''), (int)$user['id']);
            $ticketNumber = 'AE-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $ticketInsert = $pdo->prepare('INSERT INTO support_tickets (ticket_number,user_id,order_id,subject,category,first_response_due_at) VALUES (?,?,?,?,?,DATE_ADD(NOW(), INTERVAL 24 HOUR))');
            $ticketInsert->execute([$ticketNumber, (int)$user['id'], $orderId, $subject, $category]);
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

        if ($action === 'assign_support_ticket' && $supportStaff) {
            $assignedStaffId = trim((string)($_POST['assigned_staff_user_id'] ?? ''));
            if ($assignedStaffId === '') {
                $assignedStaffId = null;
            } else {
                $assignedStaffId = filter_var($assignedStaffId, FILTER_VALIDATE_INT);
                if ($assignedStaffId === false || $assignedStaffId < 1) {
                    throw new InvalidArgumentException('Choose an active support staff member or leave the ticket unassigned.');
                }
            }

            $pdo->beginTransaction();
            $ticketLock = $pdo->prepare('SELECT id FROM support_tickets WHERE id=? FOR UPDATE');
            $ticketLock->execute([$ticketId]);
            if (!$ticketLock->fetchColumn()) {
                throw new RuntimeException('Support ticket was not found.');
            }
            if ($assignedStaffId !== null) {
                $staffCheck = $pdo->prepare("SELECT id FROM users WHERE id=? AND role IN ('admin','super_admin','manager') AND status='active' FOR UPDATE");
                $staffCheck->execute([$assignedStaffId]);
                if (!$staffCheck->fetchColumn()) {
                    throw new InvalidArgumentException('Choose an active support staff member or leave the ticket unassigned.');
                }
            }
            $assignmentUpdate = $pdo->prepare('UPDATE support_tickets SET assigned_staff_user_id=? WHERE id=?');
            $assignmentUpdate->execute([$assignedStaffId, $ticketId]);
            $pdo->commit();
            audit_log('support_ticket_assigned', [
                'ticket_id' => $ticketId,
                'assigned_staff_user_id' => $assignedStaffId,
            ]);
            $_SESSION['support_success'] = $assignedStaffId === null ? 'Ticket unassigned.' : 'Ticket assigned.';
            header('Location: ' . app_url('support', ['ticket_id' => $ticketId, 'status' => $ticketFilter]));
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

try {
    if ($supportStaff) {
        $supportStaffSelect = ',t.order_id,o.order_number,t.assigned_staff_user_id,t.first_response_due_at,assigned_staff.name AS assigned_staff_name,assigned_staff.status AS assigned_staff_status,(SELECT MIN(sm.created_at) FROM support_ticket_messages sm WHERE sm.ticket_id=t.id AND sm.author_type=\'support\') AS first_support_reply_at';
        $supportStaffJoin = ' LEFT JOIN users assigned_staff ON assigned_staff.id=t.assigned_staff_user_id';
        $ticketsSql = 'SELECT t.id,t.ticket_number,t.user_id,t.subject,t.category,t.status,t.created_at,t.updated_at,u.name AS requester_name,u.email AS requester_email' . $supportStaffSelect . ' FROM support_tickets t INNER JOIN users u ON u.id=t.user_id LEFT JOIN orders o ON o.id=t.order_id' . $supportStaffJoin;
        $staffQuery = $pdo->query("SELECT id,name,email,role FROM users WHERE role IN ('admin','super_admin','manager') AND status='active' ORDER BY name,id");
        $supportStaffOptions = $staffQuery->fetchAll(PDO::FETCH_ASSOC);
        $staffFilter = support_ticket_staff_filter($ticketFilter);
        $ticketsStmt = $pdo->prepare($ticketsSql . ' ' . $staffFilter['where'] . ' ' . $staffFilter['order'] . ' LIMIT 100');
        $ticketsStmt->execute($staffFilter['params']);
    } else {
        $supportOrderOptions = [];
        if (($user['role'] ?? '') === 'customer') {
            $orderOptionsStmt = $pdo->prepare('SELECT id,order_number,created_at FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 50');
            $orderOptionsStmt->execute([(int)$user['id']]);
            $supportOrderOptions = $orderOptionsStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        $ticketsStmt = $pdo->prepare('SELECT t.id,t.ticket_number,t.user_id,t.subject,t.category,t.status,t.created_at,t.updated_at,o.order_number FROM support_tickets t LEFT JOIN orders o ON o.id=t.order_id WHERE t.user_id=? ORDER BY t.updated_at DESC LIMIT 100');
        $ticketsStmt->execute([(int)$user['id']]);
    }
    $supportTickets = $ticketsStmt->fetchAll(PDO::FETCH_ASSOC);

    $selectedTicket = null;
    $ticketMessages = [];
    if ($selectedTicketId !== null) {
        $supportStaffSelect = $supportStaff ? ',t.order_id,o.order_number,t.assigned_staff_user_id,t.first_response_due_at,assigned_staff.name AS assigned_staff_name,assigned_staff.status AS assigned_staff_status,(SELECT MIN(sm.created_at) FROM support_ticket_messages sm WHERE sm.ticket_id=t.id AND sm.author_type=\'support\') AS first_support_reply_at' : ',t.order_id,o.order_number';
        $supportStaffJoin = $supportStaff ? ' LEFT JOIN users assigned_staff ON assigned_staff.id=t.assigned_staff_user_id' : '';
        $ticketSql = 'SELECT t.id,t.ticket_number,t.user_id,t.subject,t.category,t.status,t.created_at,t.updated_at,u.name AS requester_name,u.email AS requester_email' . $supportStaffSelect . ' FROM support_tickets t INNER JOIN users u ON u.id=t.user_id LEFT JOIN orders o ON o.id=t.order_id' . $supportStaffJoin . ' WHERE t.id=?';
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
    <div class="container"><p class="section-label"><?= esc(app_translate($supportStaff ? 'Admin support inbox' : 'Customer care')) ?></p><h1><?= esc(app_translate($supportStaff ? 'Support tickets' : 'Support')) ?></h1></div>
</section>
<section class="section">
    <div class="container">
        <?php if ($supportContentHtml !== ''): ?><div class="auth-content-blocks"><?= $supportContentHtml ?></div><?php endif; ?>
        <?php if ($supportError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($supportError)) ?></p><?php endif; ?>
        <?php if ($supportSuccess !== ''): ?><p class="form-success" role="status"><?= esc(app_translate($supportSuccess)) ?></p><?php endif; ?>
        <?php if ($supportLoadError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($supportLoadError)) ?></p><?php endif; ?>
        <div class="support-layout<?= $selectedTicket ? '' : ' support-layout-inbox-only' ?>">
            <div class="panel-card">
                <?php if ($supportStaff): ?>
                    <div class="panel-card-head"><h2><?= esc(app_translate('Inbox')) ?></h2><span><?= esc(app_translate('Latest 100 tickets')) ?></span></div>
                    <nav class="pagination support-pagination" aria-label="<?= esc(app_translate('Filter support tickets')) ?>">
                        <?php foreach ($supportStaffFilters as $filter => $label): ?>
                            <a href="<?= esc(app_url('support', ['status' => $filter])) ?>"<?= $ticketFilter === $filter ? ' aria-current="page"' : '' ?>><?= esc($label) ?></a>
                        <?php endforeach; ?>
                    </nav>
                    <?php if ($ticketFilter === 'disputes'): ?><p><?= esc(app_translate('Unresolved order-linked order, payment, and return tickets appear here. Reply with the decision and mark the ticket resolved; refunds remain a separate payment-provider action.')) ?></p><?php endif; ?>
                <?php elseif ($supportLoadError === ''): ?>
                    <h2><?= esc(app_translate('Start a support request')) ?></h2>
                    <p><?= esc(app_translate('Describe the issue without sharing passwords, OTPs, or full payment-card details.')) ?></p>
                    <form method="post" action="<?= esc(app_url('support')) ?>" class="form-grid">
                        <?= csrf_field() ?><input type="hidden" name="action" value="create_support_ticket">
                        <label class="full"><span><?= esc(app_translate('Subject')) ?></span><input name="subject" maxlength="180" required></label>
                        <label class="full"><span><?= esc(app_translate('Topic')) ?></span><select name="category" required><?php foreach ($supportCategories as $value => $label): ?><option value="<?= esc($value) ?>"><?= esc($label) ?></option><?php endforeach; ?></select></label>
                        <?php if (($user['role'] ?? '') === 'customer'): ?>
                            <label class="full"><span><?= esc(app_translate('Related order (optional)')) ?></span><select name="order_id"><option value=""><?= esc(app_translate('No specific order')) ?></option><?php foreach ($supportOrderOptions as $orderOption): ?><option value="<?= (int)$orderOption['id'] ?>"><?= esc($orderOption['order_number']) ?> · <?= esc(date('d M Y', strtotime((string)$orderOption['created_at']))) ?></option><?php endforeach; ?></select></label>
                        <?php endif; ?>
                        <label class="full"><span><?= esc(app_translate('Message')) ?></span><textarea name="message" rows="5" maxlength="5000" required></textarea></label>
                        <button class="button primary" type="submit"><?= esc(app_translate('Submit request')) ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($supportLoadError === ''): ?>
                <?php if (!$supportTickets): ?><p><?= esc(app_translate('No support tickets yet.')) ?></p><?php else: ?>
                    <div class="support-ticket-list">
                        <?php foreach ($supportTickets as $ticket): ?>
                            <article class="support-ticket-row">
                                <div><strong><a href="<?= esc(app_url('support', ['ticket_id' => (int)$ticket['id'], 'status' => $ticketFilter])) ?>"><?= esc($ticket['ticket_number']) ?> · <?= esc($ticket['subject']) ?></a></strong>
                                    <small><?= esc(app_translate($supportCategories[$ticket['category']] ?? 'Other')) ?> · <?= esc(app_translate($supportStatuses[$ticket['status']] ?? 'Open')) ?> · <?= esc(app_translate('Updated')) ?> <?= esc(date('d M Y H:i', strtotime((string)$ticket['updated_at']))) ?></small>
                                    <?php if ($supportStaff): ?>
                                        <small><?= esc($ticket['requester_name']) ?> · <?= esc($ticket['requester_email'] ?? '') ?></small>
                                        <?php if (!empty($ticket['order_number'])): ?><small><?= esc(app_translate('Related order:')) ?> <?= esc($ticket['order_number']) ?></small><?php endif; ?>
                                        <small><?= esc(app_translate('Assigned:')) ?> <?= esc(app_translate($ticket['assigned_staff_name'] ?? 'Unassigned')) ?> · <?= esc(app_translate('First response:')) ?> <?= esc(app_translate(ucfirst(support_ticket_first_response_sla_state($ticket['first_response_due_at'] ?? null, $ticket['first_support_reply_at'] ?? null)))) ?></small>
                                    <?php elseif (!empty($ticket['order_number'])): ?>
                                        <small><?= esc(app_translate('Related order:')) ?> <?= esc($ticket['order_number']) ?></small>
                                    <?php endif; ?>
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
                    <?php if ($supportStaff): ?><p><?= esc(app_translate('Requester:')) ?> <?= esc($selectedTicket['requester_name']) ?> · <?= esc($selectedTicket['requester_email'] ?? '') ?></p>
                        <p><?= esc(app_translate('Assigned to:')) ?> <?= esc(app_translate($selectedTicket['assigned_staff_name'] ?? 'Unassigned')) ?><?= ($selectedTicket['assigned_staff_status'] ?? 'active') !== 'active' ? ' ' . esc(app_translate('(inactive)')) : '' ?> · <?= esc(app_translate('First response SLA:')) ?> <?= esc(app_translate(ucfirst(support_ticket_first_response_sla_state($selectedTicket['first_response_due_at'] ?? null, $selectedTicket['first_support_reply_at'] ?? null)))) ?><?= ($selectedTicket['first_response_due_at'] ?? '') !== '' ? ' · ' . esc(app_translate('due')) . ' ' . esc(date('d M Y H:i', strtotime((string)$selectedTicket['first_response_due_at']))) : '' ?></p>
                        <form method="post" action="<?= esc(app_url('support', ['ticket_id' => $selectedTicketId, 'status' => $ticketFilter])) ?>" class="form-grid">
                            <?= csrf_field() ?><input type="hidden" name="action" value="update_support_ticket"><input type="hidden" name="ticket_id" value="<?= (int)$selectedTicketId ?>">
                            <label><span><?= esc(app_translate('Ticket status')) ?></span><select name="status"><?php foreach ($supportStatuses as $value => $label): ?><option value="<?= esc($value) ?>" <?= $selectedTicket['status'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></label>
                            <button type="submit"><?= esc(app_translate('Update status')) ?></button>
                        </form>
                        <form method="post" action="<?= esc(app_url('support', ['ticket_id' => $selectedTicketId, 'status' => $ticketFilter])) ?>" class="form-grid">
                            <?= csrf_field() ?><input type="hidden" name="action" value="assign_support_ticket"><input type="hidden" name="ticket_id" value="<?= (int)$selectedTicketId ?>">
                            <label><span><?= esc(app_translate('Assign to support staff')) ?></span><select name="assigned_staff_user_id"><option value=""><?= esc(app_translate('Unassigned')) ?></option><?php if (!empty($selectedTicket['assigned_staff_user_id']) && ($selectedTicket['assigned_staff_status'] ?? 'active') !== 'active'): ?><option value="" selected disabled><?= esc(app_translate('Current assignee')) ?> <?= esc($selectedTicket['assigned_staff_name'] ?? '') ?> <?= esc(app_translate('is inactive')) ?></option><?php endif; ?><?php foreach ($supportStaffOptions as $staffOption): ?><option value="<?= (int)$staffOption['id'] ?>" <?= (int)($selectedTicket['assigned_staff_user_id'] ?? 0) === (int)$staffOption['id'] ? 'selected' : '' ?>><?= esc($staffOption['name']) ?> · <?= esc(app_translate(ucfirst((string)$staffOption['role']))) ?></option><?php endforeach; ?></select></label>
                            <button type="submit"><?= esc(app_translate('Save assignment')) ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if (!empty($selectedTicket['order_number'])): ?><p><?= esc(app_translate('Related order:')) ?> <?= esc($selectedTicket['order_number']) ?></p><?php endif; ?>
                    <div class="support-messages">
                        <?php foreach ($ticketMessages as $ticketMessage): ?>
                            <article class="support-message"><div><strong><?= esc($ticketMessage['author_name']) ?></strong><small><?= esc(date('d M Y H:i', strtotime((string)$ticketMessage['created_at']))) ?></small></div><p><?= nl2br(esc($ticketMessage['message'])) ?></p></article>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($selectedTicket['status'] !== 'closed'): ?>
                        <form method="post" action="<?= esc(app_url('support', ['ticket_id' => $selectedTicketId, 'status' => $ticketFilter])) ?>" class="form-grid">
                            <?= csrf_field() ?><input type="hidden" name="action" value="reply_support_ticket"><input type="hidden" name="ticket_id" value="<?= (int)$selectedTicketId ?>">
                            <?php if ($supportStaff): ?>
                                <div class="support-canned-replies full" aria-label="<?= esc(app_translate('Canned support replies')) ?>">
                                    <span><?= esc(app_translate('Quick replies · choose a draft to edit before sending')) ?></span>
                                    <button type="button" data-canned-reply="Hello, we are reviewing your request and will update this ticket shortly. Please do not share passwords, OTPs, or full payment-card details.">English · reviewing</button>
                                    <button type="button" data-canned-reply="नमस्ते, आपकी शिकायत की समीक्षा की जा रही है। हम जल्द ही इस टिकट पर अपडेट देंगे। कृपया पासवर्ड, OTP या पूरा कार्ड विवरण साझा न करें।">हिंदी · समीक्षा जारी</button>
                                    <button type="button" data-canned-reply="Please share your order number and a short description of the issue here so we can investigate. Do not share passwords, OTPs, or full payment-card details.">English · need order details</button>
                                    <button type="button" data-canned-reply="कृपया अपना ऑर्डर नंबर और समस्या का संक्षिप्त विवरण यहाँ साझा करें, ताकि हम जाँच कर सकें। पासवर्ड, OTP या पूरा कार्ड विवरण साझा न करें।">हिंदी · ऑर्डर विवरण</button>
                                </div>
                            <?php endif; ?>
                            <label class="full"><span><?= esc(app_translate($supportStaff ? 'Reply to customer' : 'Your reply')) ?></span><textarea name="message" rows="4" maxlength="5000" required></textarea></label>
                            <button class="button primary" type="submit"><?= esc(app_translate('Send reply')) ?></button>
                        </form>
                    <?php else: ?><p><?= esc(app_translate('This ticket is closed. Create a new request if you need more help.')) ?></p><?php endif; ?>
                </div>
            <?php elseif ($selectedTicketId !== null): ?>
                <p class="form-error" role="alert"><?= esc(app_translate('This support ticket is unavailable.')) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>
