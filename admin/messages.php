<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/sidebar.php';
require_once __DIR__ . '/topbar.php';

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$notice = '';
$error = '';

// Handle Delete Single Message
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM `messages` WHERE id = ?');
        $stmt->execute([$id]);
        $notice = 'Message deleted successfully.';
    }
}

// Handle Delete All Read Messages
if (isset($_GET['delete_read'])) {
    try {
        $stmt = $pdo->prepare('DELETE FROM `messages` WHERE `is_read` = 1');
        $stmt->execute();
        $notice = 'All read messages have been cleaned up.';
    } catch (Throwable $e) {
        $error = 'Failed to delete read messages.';
    }
}

// Handle Mark as Read
if (isset($_GET['mark_read'])) {
    $id = (int)$_GET['mark_read'];
    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE `messages` SET `is_read` = 1 WHERE id = ?');
        $stmt->execute([$id]);
        $notice = 'Message marked as read.';
    }
}

// Handle Mark as Unread
if (isset($_GET['mark_unread'])) {
    $id = (int)$_GET['mark_unread'];
    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE `messages` SET `is_read` = 0 WHERE id = ?');
        $stmt->execute([$id]);
        $notice = 'Message marked as unread.';
    }
}

// Handle Mark All Read
if (isset($_GET['mark_all_read'])) {
    try {
        $pdo->exec('UPDATE `messages` SET `is_read` = 1 WHERE `is_read` = 0');
        $notice = 'All messages marked as read.';
    } catch (Throwable $e) {}
}

// Fetch all messages
$messages = $pdo->query('SELECT * FROM `messages` ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;

// Calculate Stats
$totalCount  = count($messages);
$unreadCount = 0;
$readCount   = 0;
$messagesPayload = [];
foreach ($messages as $m) {
    if (empty($m['is_read'])) {
        $unreadCount++;
    } else {
        $readCount++;
    }
    $replySubject = 'Re: ' . ($m['subject'] ?: 'Inquiry regarding Tanui Sila portfolio');
    $replyBody = "Hi " . ($m['name'] ?? '') . ",\n\nThank you for reaching out.\n\nBest regards,\nTanui Sila";
    $messagesPayload[(int)$m['id']] = [
        'id' => (int)$m['id'],
        'name' => (string)($m['name'] ?? ''),
        'email' => (string)($m['email'] ?? ''),
        'subject' => (string)($m['subject'] ?? ''),
        'message' => (string)($m['message'] ?? ''),
        'is_read' => !empty($m['is_read']),
        'created_at' => (string)($m['created_at'] ?? ''),
        'mailto' => 'mailto:' . rawurlencode((string)($m['email'] ?? '')) . '?subject=' . rawurlencode($replySubject) . '&body=' . rawurlencode($replyBody),
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inbox Messages - Portfolio Admin</title>
  <link rel="icon" type="image/jpeg" href="../Tanui-Sila-Logo-v3.jpg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="../assets/css/admin.css?v=19">
  <?php require_once __DIR__ . '/datatables.php'; adminDataTablesHead(); ?>
  <style>
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }
    .kpi-card {
      background: var(--panel-alt);
      border: 1px solid var(--line);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .kpi-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.3rem;
      background: rgba(15, 23, 42, 0.05);
      color: var(--text);
    }
    .kpi-val {
      font-size: 1.8rem;
      font-weight: 800;
      color: var(--text);
      line-height: 1;
      margin-bottom: 4px;
    }
    .kpi-lbl {
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--muted);
    }
    .filter-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
      margin-bottom: 20px;
      padding-bottom: 16px;
      border-bottom: 1px solid var(--line);
    }
    .filter-tabs {
      display: flex;
      gap: 6px;
    }
    .tab-btn {
      padding: 6px 14px;
      font-size: 0.8rem;
      font-weight: 700;
      border: 1px solid var(--line);
      background: var(--panel-alt);
      color: var(--muted);
      cursor: pointer;
      text-decoration: none;
      transition: all 0.15s ease;
    }
    .tab-btn.active, .tab-btn:hover {
      background: var(--text);
      color: #fff;
      border-color: var(--text);
    }
    .search-input-wrap {
      position: relative;
      min-width: 260px;
    }
    .search-input-wrap input {
      width: 100%;
      padding: 8px 12px 8px 34px;
      font-size: 0.85rem;
      border: 1px solid var(--line);
      background: var(--bg);
      color: var(--text);
      outline: none;
    }
    .search-input-wrap i {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--muted);
      font-size: 0.8rem;
    }
    .message-card {
      background: var(--panel-alt);
      border: 1px solid var(--line);
      padding: 22px;
      margin-bottom: 16px;
      position: relative;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .message-card.unread {
      border-left: 4px solid var(--primary);
      background: rgba(234, 88, 12, 0.03);
    }
    .message-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 1px solid var(--line);
      padding-bottom: 12px;
      margin-bottom: 14px;
      flex-wrap: wrap;
      gap: 12px;
    }
    .avatar-circle {
      width: 42px;
      height: 42px;
      background: var(--text);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 1.1rem;
      flex-shrink: 0;
    }
    .message-body {
      font-size: 0.98rem;
      line-height: 1.7;
      color: var(--text);
      white-space: pre-wrap;
      word-break: break-word;
      background: var(--bg, #f8fafc);
      padding: 20px;
      border: 1px solid var(--line);
      max-height: 50vh;
      overflow-y: auto;
    }
    .msg-preview-btn {
      background: none;
      border: 0;
      padding: 0;
      margin: 0;
      font: inherit;
      color: var(--text);
      text-align: left;
      cursor: pointer;
      display: block;
      width: 100%;
      line-height: 1.45;
    }
    .msg-preview-btn:hover {
      color: var(--primary);
      text-decoration: underline;
    }
    .msg-modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.55);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
      z-index: 9999;
    }
    .msg-modal-backdrop.is-open {
      display: flex;
    }
    .msg-modal {
      background: var(--panel, #ffffff);
      border: 1px solid var(--line);
      width: 100%;
      max-width: 720px;
      max-height: 90vh;
      display: flex;
      flex-direction: column;
      box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
    }
    .msg-modal__head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      padding: 20px 24px 16px;
      border-bottom: 1px solid var(--line);
    }
    .msg-modal__sender {
      display: flex;
      align-items: center;
      gap: 14px;
      min-width: 0;
    }
    .msg-modal__title {
      margin: 0 0 4px;
      font-size: 1.15rem;
      font-weight: 700;
      color: var(--text);
      word-break: break-word;
    }
    .msg-modal__meta {
      font-size: 0.85rem;
      color: var(--muted);
      display: flex;
      flex-wrap: wrap;
      gap: 6px 14px;
      align-items: center;
    }
    .msg-modal__meta a {
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
    }
    .msg-modal__meta a:hover {
      text-decoration: underline;
    }
    .msg-modal__close {
      background: none;
      border: 1px solid var(--line);
      color: var(--muted);
      width: 36px;
      height: 36px;
      cursor: pointer;
      flex-shrink: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .msg-modal__close:hover {
      color: var(--text);
      border-color: var(--text);
    }
    .msg-modal__content {
      padding: 20px 24px;
      overflow-y: auto;
    }
    .msg-modal__subject {
      font-size: 0.8rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--muted);
      margin-bottom: 6px;
    }
    .msg-modal__subject-val {
      font-size: 1.05rem;
      font-weight: 700;
      color: var(--text);
      margin: 0 0 16px;
      word-break: break-word;
    }
    .msg-modal__foot {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      padding: 16px 24px;
      border-top: 1px solid var(--line);
      background: var(--panel-alt);
    }
    .msg-modal__actions {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
  </style>
</head>
<body>
  <div class="app-shell">
    <?php echo renderSidebar('messages.php'); ?>

    <main class="main-panel">
      <?php echo renderTopbar('Inbox Messages'); ?>

      <?php if (!empty($notice)): ?>
        <div class="notice"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($notice); ?></div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
        <div class="error-box"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <!-- ═══════════════════════════════════════════════════════ -->
      <!-- STATS OVERVIEW                                          -->
      <!-- ═══════════════════════════════════════════════════════ -->
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-icon" style="background: rgba(234, 88, 12, 0.1); color: var(--primary);">
            <i class="fa-solid fa-inbox"></i>
          </div>
          <div>
            <div class="kpi-val"><?php echo $totalCount; ?></div>
            <div class="kpi-lbl">Total Inquiries</div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-icon" style="background: rgba(239, 68, 68, 0.1); color: #dc2626;">
            <i class="fa-solid fa-envelope-open-text"></i>
          </div>
          <div>
            <div class="kpi-val" style="color: #dc2626;"><?php echo $unreadCount; ?></div>
            <div class="kpi-lbl">Unread Messages</div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-icon" style="background: rgba(34, 197, 94, 0.1); color: #16a34a;">
            <i class="fa-solid fa-circle-check"></i>
          </div>
          <div>
            <div class="kpi-val"><?php echo $readCount; ?></div>
            <div class="kpi-lbl">Completed / Read</div>
          </div>
        </div>
      </div>

      <!-- ═══════════════════════════════════════════════════════ -->
      <!-- MESSAGES PANEL                                          -->
      <!-- ═══════════════════════════════════════════════════════ -->
      <section class="panel">
        
        <div class="filter-bar">
          <div class="filter-tabs">
            <button type="button" class="tab-btn active" data-msg-filter="all">All (<?php echo $totalCount; ?>)</button>
            <button type="button" class="tab-btn" data-msg-filter="Unread">Unread (<?php echo $unreadCount; ?>)</button>
            <button type="button" class="tab-btn" data-msg-filter="Read">Read (<?php echo $readCount; ?>)</button>
          </div>
          <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <?php if ($unreadCount > 0): ?>
              <a href="messages.php?mark_all_read=1" class="btn small" style="background: var(--primary); color: #fff;">
                <i class="fa-solid fa-check-double"></i> Mark All Read
              </a>
            <?php endif; ?>
            <?php if ($readCount > 0): ?>
              <a href="messages.php?delete_read=1" class="btn small danger" onclick="return confirm('Delete all read messages?');">
                <i class="fa-solid fa-trash-can"></i> Clean Read
              </a>
            <?php endif; ?>
          </div>
        </div>

        <?php if (empty($messages)): ?>
          <div style="padding: 40px; text-align: center; color: var(--muted);">
            <i class="fa-solid fa-envelope-open" style="font-size: 2.5rem; opacity: 0.3; margin-bottom: 12px;"></i>
            <p style="margin: 0; font-size: 1rem; font-weight: 600;">Your inbox is clear. No visitor messages received yet.</p>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table id="messages-table" class="data-table display" style="width:100%" data-page-length="10" data-order='[[5,"desc"]]'>
              <thead>
                <tr>
                  <th>From</th>
                  <th>Email</th>
                  <th>Subject</th>
                  <th>Message</th>
                  <th>Status</th>
                  <th>Date</th>
                  <th class="no-sort">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($messages as $msg):
                  $isRead = !empty($msg['is_read']);
                  $replySubject = 'Re: ' . ($msg['subject'] ?: 'Inquiry regarding Tanui Sila portfolio');
                  $replyBody = "Hi " . ($msg['name'] ?? '') . ",\n\nThank you for reaching out.\n\nBest regards,\nTanui Sila";
                  $mailtoUrl = 'mailto:' . rawurlencode($msg['email']) . '?subject=' . rawurlencode($replySubject) . '&body=' . rawurlencode($replyBody);
                  $preview = trim((string)($msg['message'] ?? ''));
                  if (function_exists('mb_strlen') && mb_strlen($preview) > 100) {
                      $shortPreview = mb_substr($preview, 0, 97) . '…';
                  } elseif (strlen($preview) > 100) {
                      $shortPreview = substr($preview, 0, 97) . '…';
                  } else {
                      $shortPreview = $preview;
                  }
                  $dateTs = !empty($msg['created_at']) ? strtotime($msg['created_at']) : 0;
                ?>
                  <tr>
                    <td><strong><?php echo htmlspecialchars($msg['name']); ?></strong></td>
                    <td><a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" style="color:var(--primary);"><?php echo htmlspecialchars($msg['email']); ?></a></td>
                    <td><?php echo htmlspecialchars($msg['subject'] ?: '—'); ?></td>
                    <td>
                      <button type="button" class="msg-preview-btn" data-view-msg="<?php echo (int)$msg['id']; ?>" title="Click to read full message">
                        <?php echo htmlspecialchars($shortPreview !== '' ? $shortPreview : '(empty message)'); ?>
                      </button>
                    </td>
                    <td><span class="status-pill <?php echo $isRead ? 'read' : 'unread'; ?>"><?php echo $isRead ? 'Read' : 'Unread'; ?></span></td>
                    <td data-order="<?php echo (int)$dateTs; ?>"><?php echo htmlspecialchars($msg['created_at']); ?></td>
                    <td class="actions-cell">
                      <button type="button" class="btn small" data-view-msg="<?php echo (int)$msg['id']; ?>" title="Read full message"><i class="fa-solid fa-eye"></i></button>
                      <a href="<?php echo htmlspecialchars($mailtoUrl); ?>" class="btn small primary" title="Reply"><i class="fa-solid fa-reply"></i></a>
                      <?php if (!$isRead): ?>
                        <a href="messages.php?mark_read=<?php echo (int)$msg['id']; ?>" class="btn small" title="Mark read"><i class="fa-solid fa-check"></i></a>
                      <?php else: ?>
                        <a href="messages.php?mark_unread=<?php echo (int)$msg['id']; ?>" class="btn small" title="Mark unread"><i class="fa-solid fa-envelope"></i></a>
                      <?php endif; ?>
                      <a href="messages.php?delete=<?php echo (int)$msg['id']; ?>" class="btn small danger" onclick="return confirm('Delete message from <?php echo htmlspecialchars(addslashes($msg['name'])); ?>?');" title="Delete"><i class="fa-solid fa-trash"></i></a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

      </section>
    </main>
  </div>

  <!-- Full Message Reader Modal -->
  <div class="msg-modal-backdrop" id="msg-modal" role="dialog" aria-modal="true" aria-labelledby="msg-modal-sender" hidden>
    <div class="msg-modal">
      <div class="msg-modal__head">
        <div class="msg-modal__sender">
          <div class="avatar-circle" id="msg-modal-avatar">?</div>
          <div>
            <h2 class="msg-modal__title" id="msg-modal-sender">Sender</h2>
            <div class="msg-modal__meta">
              <a href="#" id="msg-modal-email"></a>
              <span id="msg-modal-date"></span>
              <span class="status-pill" id="msg-modal-status"></span>
            </div>
          </div>
        </div>
        <button type="button" class="msg-modal__close" id="msg-modal-close" aria-label="Close message">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <div class="msg-modal__content">
        <div class="msg-modal__subject">Subject</div>
        <p class="msg-modal__subject-val" id="msg-modal-subject"></p>
        <div class="msg-modal__subject">Message</div>
        <div class="message-body" id="msg-modal-body"></div>
      </div>
      <div class="msg-modal__foot">
        <div class="msg-modal__actions">
          <a href="#" class="btn small primary" id="msg-modal-reply"><i class="fa-solid fa-reply"></i> Reply</a>
          <a href="#" class="btn small" id="msg-modal-toggle-read"></a>
          <a href="#" class="btn small danger" id="msg-modal-delete"><i class="fa-solid fa-trash"></i> Delete</a>
        </div>
        <button type="button" class="btn small" id="msg-modal-close-btn">Close</button>
      </div>
    </div>
  </div>

  <?php adminDataTablesFooter(); ?>
  <script>
    window.__ADMIN_MESSAGES = <?php echo json_encode($messagesPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    window.__INITIAL_VIEW_MSG = <?php echo (int)$viewId; ?>;
  </script>
  <script>
    (function () {
      if (window.jQuery && jQuery.fn.DataTable) {
        var table = jQuery('#messages-table');
        if (table.length && jQuery.fn.DataTable.isDataTable(table)) {
          var dt = table.DataTable();
          document.querySelectorAll('[data-msg-filter]').forEach(function (btn) {
            btn.addEventListener('click', function () {
              document.querySelectorAll('.filter-tabs .tab-btn').forEach(function (b) { b.classList.remove('active'); });
              btn.classList.add('active');
              var val = btn.getAttribute('data-msg-filter') || 'all';
              dt.column(4).search(val === 'all' ? '' : '^' + val + '$', true, false).draw();
            });
          });
        }
      }

      var modal = document.getElementById('msg-modal');
      var messagesMap = window.__ADMIN_MESSAGES || {};
      if (!modal) return;

      var avatarEl = document.getElementById('msg-modal-avatar');
      var senderEl = document.getElementById('msg-modal-sender');
      var emailEl = document.getElementById('msg-modal-email');
      var dateEl = document.getElementById('msg-modal-date');
      var statusEl = document.getElementById('msg-modal-status');
      var subjectEl = document.getElementById('msg-modal-subject');
      var bodyEl = document.getElementById('msg-modal-body');
      var replyEl = document.getElementById('msg-modal-reply');
      var toggleReadEl = document.getElementById('msg-modal-toggle-read');
      var deleteEl = document.getElementById('msg-modal-delete');

      function openMessage(id) {
        var m = messagesMap[String(id)] || messagesMap[id];
        if (!m) return;

        var name = (m.name || 'Visitor').trim();
        avatarEl.textContent = name ? name.charAt(0).toUpperCase() : '?';
        senderEl.textContent = name;
        emailEl.textContent = m.email || '';
        emailEl.href = m.email ? ('mailto:' + m.email) : '#';
        dateEl.textContent = m.created_at || '';

        statusEl.textContent = m.is_read ? 'Read' : 'Unread';
        statusEl.className = 'status-pill ' + (m.is_read ? 'read' : 'unread');

        subjectEl.textContent = m.subject || '(no subject)';
        bodyEl.textContent = m.message || '(empty message)';

        replyEl.href = m.mailto || '#';
        if (m.is_read) {
          toggleReadEl.href = 'messages.php?mark_unread=' + m.id;
          toggleReadEl.innerHTML = '<i class="fa-solid fa-envelope"></i> Mark Unread';
        } else {
          toggleReadEl.href = 'messages.php?mark_read=' + m.id;
          toggleReadEl.innerHTML = '<i class="fa-solid fa-check"></i> Mark Read';
        }
        deleteEl.href = 'messages.php?delete=' + m.id;
        deleteEl.onclick = function () {
          return confirm('Delete message from ' + name + '?');
        };

        modal.removeAttribute('hidden');
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
      }

      function closeMessage() {
        modal.classList.remove('is-open');
        modal.setAttribute('hidden', '');
        document.body.style.overflow = '';
      }

      document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-view-msg]');
        if (trigger) {
          e.preventDefault();
          openMessage(trigger.getAttribute('data-view-msg'));
          return;
        }
        if (e.target === modal || e.target.closest('#msg-modal-close') || e.target.closest('#msg-modal-close-btn')) {
          closeMessage();
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) {
          closeMessage();
        }
      });

      if (window.__INITIAL_VIEW_MSG > 0) {
        openMessage(window.__INITIAL_VIEW_MSG);
      }
    })();
  </script>
</body>
</html>
