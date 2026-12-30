<?php
require_role(['admin', 'super_admin'], 'admin-login');
$contentError = '';
$contentSuccess = '';
$contentPages = site_content_supported_pages();
$contentPage = (string)($_GET['content_page'] ?? $_POST['content_page'] ?? 'about');
if (!isset($contentPages[$contentPage])) {
    http_response_code(400);
    exit(app_translate('Choose a supported content page.'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $newImage = null;
    try {
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('The content database is unavailable.');
        }
        $blocks = site_content_blocks_for_page($pdo, $contentPage);
        if ($blocks === null) {
            throw new RuntimeException('Apply migration 019-site-page-content.sql before managing page content.');
        }

        if ($action === 'add_content_block') {
            $type = (string)($_POST['block_type'] ?? '');
            $heading = trim((string)($_POST['heading'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            $alt = trim((string)($_POST['image_alt'] ?? ''));
            if (!in_array($type, ['text', 'image'], true) || strlen($heading) > 180 || strlen($body) > 6000 || strlen($alt) > 255) {
                throw new InvalidArgumentException('Check the block type and keep headings, text, and image descriptions within their limits.');
            }
            $imagePath = $type === 'image'
                ? site_content_store_image_upload($_FILES['image_file'] ?? null)
                : null;
            $newImage = $imagePath;
            if ($type === 'image' && ($imagePath === null || $alt === '')) {
                throw new InvalidArgumentException('Upload an image and provide its descriptive alt text.');
            }
            if ($type === 'text' && $body === '' && $heading === '') {
                throw new InvalidArgumentException('Enter a heading or text for the new block.');
            }
            $positionStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order),0)+10 FROM site_page_content WHERE page_key=?');
            $positionStmt->execute([$contentPage]);
            $position = (int)$positionStmt->fetchColumn();
            if ($position > 32767) {
                throw new InvalidArgumentException('This page has reached its block limit. Reorder or remove an existing block first.');
            }
            $insert = $pdo->prepare(
                'INSERT INTO site_page_content (page_key,block_key,block_type,heading,body,image_path,image_alt,sort_order,created_by_user_id,updated_by_user_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            $insert->execute([
                $contentPage,
                bin2hex(random_bytes(16)),
                $type,
                $heading,
                $body,
                $imagePath,
                $alt,
                $position,
                (int)$user['id'],
                (int)$user['id'],
            ]);
            audit_log('site_content_block_created', ['page' => $contentPage, 'block_type' => $type]);
            $contentSuccess = 'Page block added.';
        } elseif ($action === 'save_content_block') {
            $blockId = filter_var($_POST['block_id'] ?? null, FILTER_VALIDATE_INT);
            $position = filter_var($_POST['sort_order'] ?? null, FILTER_VALIDATE_INT);
            $heading = trim((string)($_POST['heading'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            $alt = trim((string)($_POST['image_alt'] ?? ''));
            if ($blockId === false || $blockId < 1 || $position === false || $position < 0 || $position > 32767
                || strlen($heading) > 180 || strlen($body) > 6000 || strlen($alt) > 255) {
                throw new InvalidArgumentException('Check the block position, heading, text, and image description.');
            }
            $lookup = $pdo->prepare('SELECT block_type,image_path FROM site_page_content WHERE id=? AND page_key=?');
            $lookup->execute([$blockId, $contentPage]);
            $existing = $lookup->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                throw new InvalidArgumentException('This page block no longer exists.');
            }
            $imagePath = (string)($existing['image_path'] ?? '');
            if ($existing['block_type'] === 'image') {
                $newImage = site_content_store_image_upload($_FILES['image_file'] ?? null);
                if ($newImage !== null) {
                    $imagePath = $newImage;
                } elseif (($_POST['remove_image'] ?? '') === '1') {
                    $imagePath = '';
                }
                if ($imagePath !== '' && $alt === '') {
                    throw new InvalidArgumentException('Images need descriptive alt text.');
                }
            } elseif ($heading === '' && $body === '') {
                throw new InvalidArgumentException('Text blocks need a heading or body.');
            }
            $update = $pdo->prepare(
                'UPDATE site_page_content
                 SET heading=?,body=?,image_path=?,image_alt=?,sort_order=?,is_visible=?,updated_by_user_id=?
                 WHERE id=? AND page_key=?'
            );
            $update->execute([
                $heading,
                $body,
                $imagePath !== '' ? $imagePath : null,
                $alt,
                $position,
                isset($_POST['is_visible']) ? 1 : 0,
                (int)$user['id'],
                $blockId,
                $contentPage,
            ]);
            $oldImage = (string)($existing['image_path'] ?? '');
            if ($oldImage !== '' && $oldImage !== $imagePath) {
                site_content_delete_image_if_unused($pdo, $oldImage);
            }
            audit_log('site_content_block_updated', ['page' => $contentPage, 'block_id' => $blockId]);
            $contentSuccess = 'Page block saved.';
        } elseif ($action === 'delete_content_block') {
            $blockId = filter_var($_POST['block_id'] ?? null, FILTER_VALIDATE_INT);
            if ($blockId === false || $blockId < 1) {
                throw new InvalidArgumentException('Choose a valid page block.');
            }
            if (($_POST['confirm_delete'] ?? '') !== '1') {
                throw new InvalidArgumentException('Confirm permanent deletion before removing this block.');
            }
            $lookup = $pdo->prepare('SELECT image_path FROM site_page_content WHERE id=? AND page_key=?');
            $lookup->execute([$blockId, $contentPage]);
            $existing = $lookup->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                throw new InvalidArgumentException('This page block no longer exists.');
            }
            $delete = $pdo->prepare('DELETE FROM site_page_content WHERE id=? AND page_key=?');
            $delete->execute([$blockId, $contentPage]);
            site_content_delete_image_if_unused($pdo, (string)($existing['image_path'] ?? ''));
            audit_log('site_content_block_deleted', ['page' => $contentPage, 'block_id' => $blockId]);
            $contentSuccess = 'Page block deleted.';
        } elseif ($action === 'move_content_block') {
            $blockId = filter_var($_POST['block_id'] ?? null, FILTER_VALIDATE_INT);
            $direction = (string)($_POST['direction'] ?? '');
            if ($blockId === false || $blockId < 1) {
                throw new InvalidArgumentException('Choose a valid page block.');
            }
            $pdo->beginTransaction();
            try {
                $orderQuery = $pdo->prepare(
                    'SELECT id,sort_order FROM site_page_content WHERE page_key=? ORDER BY sort_order,id FOR UPDATE'
                );
                $orderQuery->execute([$contentPage]);
                $orderedBlocks = site_content_reorder_blocks($orderQuery->fetchAll(PDO::FETCH_ASSOC), $blockId, $direction);
                $update = $pdo->prepare(
                    'UPDATE site_page_content SET sort_order=?,updated_by_user_id=? WHERE id=? AND page_key=?'
                );
                foreach ($orderedBlocks as $index => $block) {
                    $update->execute([($index + 1) * 10, (int)$user['id'], (int)$block['id'], $contentPage]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            audit_log('site_content_block_reordered', ['page' => $contentPage, 'block_id' => $blockId, 'direction' => $direction]);
            $contentSuccess = 'Page block moved.';
        } else {
            throw new InvalidArgumentException('This content action is not available.');
        }
    } catch (PDOException $e) {
        if ($newImage !== null && $pdo instanceof PDO) {
            site_content_delete_image_if_unused($pdo, $newImage);
        }
        error_log('Site content database action failed: ' . $e->getMessage());
        $contentError = 'The page content could not be saved because the database is unavailable.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        if ($newImage !== null && $pdo instanceof PDO) {
            site_content_delete_image_if_unused($pdo, $newImage);
        }
        $contentError = $e->getMessage();
    } catch (Throwable $e) {
        if ($newImage !== null && $pdo instanceof PDO) {
            site_content_delete_image_if_unused($pdo, $newImage);
        }
        error_log('Site content action failed: ' . $e->getMessage());
        $contentError = 'The page content could not be saved. Check the database and image-storage configuration.';
    }
}

$contentBlocks = [];
try {
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('The content database is unavailable.');
    }
    $contentBlocks = site_content_blocks_for_page($pdo, $contentPage);
    if ($contentBlocks === null) {
        $contentError = 'Apply migration 019-site-page-content.sql before managing page content.';
        $contentBlocks = [];
    }
} catch (Throwable $e) {
    error_log('Site content manager could not load blocks: ' . $e->getMessage());
    $contentError = 'Page content is temporarily unavailable.';
    $contentBlocks = [];
}
?>
<section class="page-head"><div class="container"><p class="section-label"><?= esc(app_translate('Admin tools')) ?></p><h1><?= esc(app_translate('Page content')) ?></h1></div></section>
<section class="section"><div class="container">
    <nav class="admin-tabs" aria-label="<?= esc(app_translate('Pages to edit')) ?>"><?php foreach ($contentPages as $pageKey => $pageLabel): ?><a href="<?= esc(app_url('', ['page' => 'content-manager', 'content_page' => $pageKey])) ?>"<?= $contentPage === $pageKey ? ' aria-current="page"' : '' ?>><?= esc(app_translate($pageLabel)) ?></a><?php endforeach; ?></nav>
    <p><a class="button ghost" href="<?= esc(app_url($contentPage)) ?>" target="_blank" rel="noopener"><?= esc(app_translate('Preview this page')) ?></a></p>
    <p><?= esc(app_translate('Manage text and images shown on')) ?> <?= esc(app_translate($contentPages[$contentPage])) ?>. <?= esc(app_translate('Use Move up/Move down or the position number to reorder blocks; hidden blocks stay saved but are not shown publicly. HTML is not accepted.')) ?> <code>[link:terms|Terms &amp; Conditions]</code> <?= esc(app_translate('to add a safe link to another managed page.')) ?></p>
    <?php if ($contentError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($contentError)) ?></p><?php endif; ?>
    <?php if ($contentSuccess !== ''): ?><p class="form-success" role="status"><?= esc(app_translate($contentSuccess)) ?></p><?php endif; ?>
    <?php foreach ($contentBlocks as $blockIndex => $block): ?>
        <article class="panel-card">
            <form method="post" enctype="multipart/form-data" class="form-grid">
                <?= csrf_field() ?><input type="hidden" name="action" value="save_content_block"><input type="hidden" name="content_page" value="<?= esc($contentPage) ?>"><input type="hidden" name="block_id" value="<?= (int)$block['id'] ?>">
                <label><span><?= esc(app_translate('Position')) ?></span><input type="number" name="sort_order" min="0" max="32767" value="<?= (int)$block['sort_order'] ?>" required></label>
                <label><span><?= esc(app_translate('Heading')) ?></span><input name="heading" maxlength="180" value="<?= esc($block['heading']) ?>"></label>
                <?php if ($block['block_type'] === 'image'): ?>
                    <?php if (($imagePath = site_content_image_path((string)$block['image_path'])) !== null && is_file($imagePath)): ?><img src="<?= esc(rtrim(app_base(), '/') . $block['image_path']) ?>" alt="<?= esc($block['image_alt']) ?>" loading="lazy"><?php endif; ?>
                    <label class="full"><span><?= esc(app_translate('Replace image (JPEG, PNG or WebP; max 5 MB)')) ?></span><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></label>
                    <label><span><?= esc(app_translate('Image description')) ?></span><input name="image_alt" maxlength="255" value="<?= esc($block['image_alt']) ?>"></label>
                    <label><span><input type="checkbox" name="remove_image" value="1"> <?= esc(app_translate('Remove current image')) ?></span></label>
                <?php else: ?>
                    <label class="full"><span><?= esc(app_translate('Text')) ?></span><textarea name="body" rows="5" maxlength="6000"><?= esc($block['body']) ?></textarea></label>
                <?php endif; ?>
                <label><span><input type="checkbox" name="is_visible" value="1" <?= (int)$block['is_visible'] === 1 ? 'checked' : '' ?>> <?= esc(app_translate('Visible on page')) ?></span></label>
                <button class="button primary" type="submit"><?= esc(app_translate('Save block')) ?></button>
            </form>
            <form method="post" class="form-grid">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_content_block"><input type="hidden" name="content_page" value="<?= esc($contentPage) ?>"><input type="hidden" name="block_id" value="<?= (int)$block['id'] ?>">
                <label><span><input type="checkbox" name="confirm_delete" value="1" required> <?= esc(app_translate('Confirm permanent deletion')) ?></span></label>
                <button class="button ghost" type="submit"><?= esc(app_translate('Delete block')) ?></button>
            </form>
            <form method="post" class="form-grid">
                <?= csrf_field() ?><input type="hidden" name="action" value="move_content_block"><input type="hidden" name="content_page" value="<?= esc($contentPage) ?>"><input type="hidden" name="block_id" value="<?= (int)$block['id'] ?>">
                <button class="button ghost" name="direction" value="up" type="submit" <?= $blockIndex === 0 ? 'disabled' : '' ?>><?= esc(app_translate('Move up')) ?></button>
                <button class="button ghost" name="direction" value="down" type="submit" <?= $blockIndex === count($contentBlocks) - 1 ? 'disabled' : '' ?>><?= esc(app_translate('Move down')) ?></button>
            </form>
        </article>
    <?php endforeach; ?>
    <article class="panel-card">
        <h2><?= esc(app_translate('Add a block')) ?></h2>
        <form method="post" enctype="multipart/form-data" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_content_block"><input type="hidden" name="content_page" value="<?= esc($contentPage) ?>">
            <label><span><?= esc(app_translate('Block type')) ?></span><select name="block_type"><option value="text"><?= esc(app_translate('Text')) ?></option><option value="image"><?= esc(app_translate('Image')) ?></option></select></label>
            <label><span><?= esc(app_translate('Heading')) ?></span><input name="heading" maxlength="180"></label>
            <label class="full"><span><?= esc(app_translate('Text (for text blocks)')) ?></span><textarea name="body" rows="4" maxlength="6000"></textarea></label>
            <label class="full"><span><?= esc(app_translate('Image (for image blocks; JPEG, PNG or WebP; max 5 MB)')) ?></span><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></label>
            <label><span><?= esc(app_translate('Image description')) ?></span><input name="image_alt" maxlength="255"></label>
            <button class="button primary" type="submit"><?= esc(app_translate('Add block')) ?></button>
        </form>
    </article>
</div></section>
