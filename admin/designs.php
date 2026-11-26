<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/designs.php';
require_once __DIR__ . '/sidebar.php';
require_once __DIR__ . '/topbar.php';

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

ensureGraphicDesignsTable($pdo);

$notice = '';
$error = '';
$editingDesign = null;

$categories = [
    'Branding & Logos',
    'Posters & Flyers',
    'Social Media',
    'UI & Web Graphics',
    'Illustrations',
    'Print & Editorial',
    'Typography',
    '3D & Motion',
    'Other',
];

$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM graphic_designs WHERE id = ?');
    $stmt->execute([$editId]);
    $editingDesign = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$editingDesign) {
        $error = 'The requested design was not found.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_design') {
    try {
        $designId   = (int) ($_POST['design_id'] ?? 0);
        $title      = trim($_POST['title'] ?? '');
        $category   = trim($_POST['category'] ?? 'Graphic Design');
        $tools      = trim($_POST['tools'] ?? '');
        $client     = trim($_POST['client_or_context'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $image      = trim($_POST['image'] ?? '');
        $externalUrl = trim($_POST['external_url'] ?? '');
        $sortOrder  = (int) ($_POST['sort_order'] ?? 0);
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;

        if ($title === '') {
            throw new InvalidArgumentException('Design title is required.');
        }
        if ($image === '') {
            throw new InvalidArgumentException('Please upload or provide a design image.');
        }
        if ($category === '') {
            $category = 'Graphic Design';
        }

        if ($designId > 0) {
            $stmt = $pdo->prepare('
                UPDATE graphic_designs
                SET title = ?, category = ?, tools = ?, client_or_context = ?, description = ?,
                    image = ?, external_url = ?, sort_order = ?, is_featured = ?
                WHERE id = ?
            ');
            $stmt->execute([
                $title, $category, $tools, $client, $description,
                $image, $externalUrl, $sortOrder, $isFeatured, $designId,
            ]);
            $notice = 'Design "' . htmlspecialchars($title) . '" updated successfully.';
            $stmt = $pdo->prepare('SELECT * FROM graphic_designs WHERE id = ?');
            $stmt->execute([$designId]);
            $editingDesign = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->prepare('
                INSERT INTO graphic_designs
                    (title, category, tools, client_or_context, description, image, external_url, sort_order, is_featured)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $title, $category, $tools, $client, $description,
                $image, $externalUrl, $sortOrder, $isFeatured,
            ]);
            $notice = 'Design "' . htmlspecialchars($title) . '" posted to your gallery.';
        }
    } catch (Throwable $e) {
        $error = 'Unable to save design. ' . $e->getMessage();
    }
}

if (isset($_GET['delete']) && $_GET['delete'] === 'design') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare('DELETE FROM graphic_designs WHERE id = ?')->execute([$id]);
        $notice = 'Design removed successfully.';
        if ($editId === $id) {
            $editingDesign = null;
        }
    }
}

$designs = fetchGraphicDesigns($pdo);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $editingDesign ? 'Edit Design' : 'Graphic Designs'; ?> - Admin</title>
  <link rel="icon" type="image/jpeg" href="../Tanui-Sila-Logo-v3.jpg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="../assets/css/admin.css?v=21">
  <?php require_once __DIR__ . '/datatables.php'; adminDataTablesHead(); ?>
  <style>
    .dropzone-container {
      border: 2px dashed var(--line);
      background: var(--panel-alt);
      padding: 24px 16px;
      text-align: center;
      cursor: pointer;
      transition: all 0.2s ease;
      position: relative;
      margin-bottom: 10px;
    }
    .dropzone-container:hover,
    .dropzone-container.dragover {
      border-color: var(--primary);
      background: rgba(234, 88, 12, 0.04);
    }
    .dropzone-icon {
      font-size: 2rem;
      color: var(--primary);
      margin-bottom: 8px;
    }
    .dropzone-text {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--text);
      margin-bottom: 4px;
    }
    .dropzone-sub {
      font-size: 0.78rem;
      color: var(--muted);
    }
    .image-preview-card {
      margin-top: 12px;
      border: 1px solid var(--line);
      background: var(--panel-alt);
      padding: 10px;
      display: flex;
      align-items: center;
      gap: 14px;
    }
    .image-preview-thumb {
      width: 96px;
      height: 72px;
      object-fit: cover;
      border: 1px solid var(--line);
      background: #fff;
    }
    .upload-progress {
      display: none;
      margin-top: 8px;
      font-size: 0.8rem;
      color: var(--primary);
      font-weight: 600;
    }
    .design-thumb {
      width: 64px;
      height: 48px;
      object-fit: cover;
      border: 1px solid var(--line);
      background: var(--panel-alt);
      display: block;
    }
    .featured-pill {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 0.72rem;
      font-weight: 700;
      padding: 2px 8px;
      background: rgba(234, 88, 12, 0.12);
      color: var(--primary);
      border: 1px solid rgba(234, 88, 12, 0.25);
    }
  </style>
</head>
<body>
  <div class="app-shell">
    <?php echo renderSidebar('designs.php'); ?>

    <main class="main-panel">
      <?php echo renderTopbar('Graphic Designs'); ?>

      <?php if ($notice): ?>
        <div class="notice"><i class="fa-solid fa-circle-check"></i> <?php echo $notice; ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="error-box"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <section class="panel">
        <div class="admin-list-head">
          <div>
            <h2><i class="fa-solid fa-palette" style="color: var(--primary);"></i> Published Designs (<?php echo count($designs); ?>)</h2>
            <p class="muted-copy" style="margin:4px 0 0;">Upload posters, logos, social graphics, UI art, or illustrations to your public <a href="../designs.php" target="_blank" rel="noopener" style="color:var(--primary); font-weight:600;">Designs gallery</a>.</p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn small" href="../designs.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Gallery</a>
            <button
              type="button"
              class="btn primary small admin-form-toggle"
              data-form-target="design-form-panel"
              data-label-show="Post Design"
              data-label-hide="Hide form"
              aria-expanded="<?php echo $editingDesign ? 'true' : 'false'; ?>"
            ><i class="fa-solid fa-plus"></i> Post Design</button>
          </div>
        </div>

        <?php if (empty($designs)): ?>
          <div style="padding: 32px; text-align: center; color: var(--muted);">
            <i class="fa-solid fa-palette" style="font-size: 2rem; opacity: 0.3; margin-bottom: 10px;"></i>
            <p style="margin: 0; font-size: 0.95rem;">No graphic designs posted yet. Click <strong>Post Design</strong> to upload your first piece.</p>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table id="designs-table" class="data-table display" style="width:100%" data-page-length="10" data-order='[[4,"desc"]]'>
              <thead>
                <tr>
                  <th class="no-sort">Artwork</th>
                  <th>Title</th>
                  <th>Category</th>
                  <th>Tools</th>
                  <th>Order</th>
                  <th class="no-sort">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($designs as $item):
                  $thumbSrc = designResolveImageUrl((string)($item['image'] ?? ''), true);
                ?>
                  <tr>
                    <td>
                      <?php if ($thumbSrc !== ''): ?>
                        <img src="<?php echo htmlspecialchars($thumbSrc); ?>" alt="" class="design-thumb">
                      <?php else: ?>
                        <span class="muted-copy">—</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                      <?php if (!empty($item['is_featured'])): ?>
                        <div style="margin-top:4px;"><span class="featured-pill"><i class="fa-solid fa-star"></i> Featured</span></div>
                      <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($item['category'] ?: 'Graphic Design'); ?></td>
                    <td><?php echo htmlspecialchars($item['tools'] ?: '—'); ?></td>
                    <td><?php echo (int) $item['sort_order']; ?></td>
                    <td class="actions-cell">
                      <a class="btn small" href="?edit=<?php echo (int) $item['id']; ?>#design-form-panel" title="Edit"><i class="fa-solid fa-pen"></i></a>
                      <a class="btn danger small" href="?delete=design&id=<?php echo (int) $item['id']; ?>" onclick="return confirm('Delete design: <?php echo htmlspecialchars(addslashes($item['title'])); ?>?');" title="Delete"><i class="fa-solid fa-trash"></i></a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel admin-form-panel<?php echo $editingDesign ? ' is-open' : ''; ?>" id="design-form-panel" <?php echo $editingDesign ? '' : 'hidden'; ?>>
        <div class="admin-list-head">
          <h2>
            <?php if ($editingDesign): ?>
              <i class="fa-solid fa-pen-to-square" style="color: var(--primary);"></i> Edit Design
            <?php else: ?>
              <i class="fa-solid fa-plus" style="color: var(--primary);"></i> Post New Design
            <?php endif; ?>
          </h2>
          <div>
            <?php if ($editingDesign): ?>
              <a href="designs.php" class="btn small"><i class="fa-solid fa-xmark"></i> Cancel edit</a>
            <?php else: ?>
              <button type="button" class="btn small admin-form-close" data-form-target="design-form-panel">Hide</button>
            <?php endif; ?>
          </div>
        </div>

        <form method="post" id="design-form">
          <input type="hidden" name="action" value="save_design">
          <input type="hidden" name="design_id" value="<?php echo $editingDesign ? (int)$editingDesign['id'] : '0'; ?>">

          <div class="grid-form">
            <div class="field">
              <label>Design Title *</label>
              <input name="title" required value="<?php echo htmlspecialchars($editingDesign['title'] ?? ''); ?>" placeholder="e.g. Tech Summit 2026 Poster">
            </div>

            <div class="field">
              <label>Category</label>
              <input name="category" list="design-categories" value="<?php echo htmlspecialchars($editingDesign['category'] ?? 'Posters & Flyers'); ?>" placeholder="e.g. Branding & Logos">
              <datalist id="design-categories">
                <?php foreach ($categories as $cat): ?>
                  <option value="<?php echo htmlspecialchars($cat); ?>">
                <?php endforeach; ?>
              </datalist>
            </div>

            <div class="field">
              <label>Tools Used (Comma Separated)</label>
              <input name="tools" value="<?php echo htmlspecialchars($editingDesign['tools'] ?? ''); ?>" placeholder="e.g. Photoshop, Illustrator, Figma, Blender">
            </div>

            <div class="field">
              <label>Client / Context (Optional)</label>
              <input name="client_or_context" value="<?php echo htmlspecialchars($editingDesign['client_or_context'] ?? ''); ?>" placeholder="e.g. Personal concept, Event, Brand identity">
            </div>

            <div class="field">
              <label>External Link (Optional — Behance, Dribbble, Drive)</label>
              <input name="external_url" type="url" value="<?php echo htmlspecialchars($editingDesign['external_url'] ?? ''); ?>" placeholder="https://...">
            </div>

            <div class="field">
              <label>Sort Order</label>
              <input type="number" name="sort_order" value="<?php echo htmlspecialchars((string)($editingDesign['sort_order'] ?? '0')); ?>" placeholder="Higher numbers appear first">
            </div>

            <div class="field full">
              <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; text-transform:none; letter-spacing:0; font-size:0.9rem;">
                <input type="checkbox" name="is_featured" value="1" <?php echo !empty($editingDesign['is_featured']) ? 'checked' : ''; ?> style="width:auto;">
                Feature this design at the top of the gallery
              </label>
            </div>

            <!-- DRAG & DROP IMAGE UPLOAD AREA -->
            <div class="field full">
              <label>Design Artwork Image *</label>

              <div class="dropzone-container" id="design-dropzone" onclick="document.getElementById('design-file-input').click()">
                <input type="file" id="design-file-input" accept="image/*" style="display: none;">
                <div class="dropzone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                <div class="dropzone-text">Drag &amp; Drop your design here, or click to browse</div>
                <div class="dropzone-sub">Supports PNG, JPG, WebP, GIF, SVG up to 10MB</div>
                <div class="upload-progress" id="upload-progress-text"><i class="fa-solid fa-spinner fa-spin"></i> Uploading artwork...</div>
              </div>

              <div style="display: flex; gap: 8px; align-items: center; margin-top: 6px;">
                <input type="text" name="image" id="design-image-url" required value="<?php echo htmlspecialchars($editingDesign['image'] ?? ''); ?>" placeholder="Uploaded filename or image URL" style="flex: 1;">
                <button type="button" class="btn small" onclick="document.getElementById('design-file-input').click()">
                  <i class="fa-solid fa-folder-open"></i> Browse
                </button>
              </div>

              <div id="image-preview-wrap" style="<?php echo empty($editingDesign['image']) ? 'display:none;' : ''; ?>">
                <div class="image-preview-card">
                  <?php
                    $previewSrc = !empty($editingDesign['image']) ? designResolveImageUrl((string)$editingDesign['image'], true) : '';
                  ?>
                  <img id="preview-img" src="<?php echo htmlspecialchars($previewSrc); ?>" class="image-preview-thumb" alt="Preview">
                  <div style="flex: 1;">
                    <strong style="font-size: 0.85rem; display: block; color: var(--text);" id="preview-filename">
                      <?php echo htmlspecialchars($editingDesign['image'] ?? 'Design Artwork'); ?>
                    </strong>
                    <small style="color: var(--primary); font-weight: 600;">✓ Artwork ready for gallery</small>
                  </div>
                  <button type="button" class="btn small danger" onclick="clearDesignImage()">
                    <i class="fa-solid fa-trash"></i> Remove
                  </button>
                </div>
              </div>
            </div>

            <div class="field full">
              <label>Design Notes / Concept</label>
              <textarea name="description" rows="4" placeholder="Brief, concept, typography/color choices, or what you explored in this design..."><?php echo htmlspecialchars($editingDesign['description'] ?? ''); ?></textarea>
            </div>
          </div>

          <div class="form-actions" style="margin-top: 16px; display: flex; gap: 12px;">
            <button type="submit" class="btn primary">
              <i class="fa-solid fa-floppy-disk"></i> <?php echo $editingDesign ? 'Save Changes' : 'Publish Design'; ?>
            </button>
            <?php if ($editingDesign): ?>
              <a href="designs.php" class="btn" style="background: transparent; border: 1px solid var(--line);">Cancel</a>
            <?php endif; ?>
          </div>
        </form>
      </section>
    </main>
  </div>

  <script>
    const dropzone = document.getElementById('design-dropzone');
    const fileInput = document.getElementById('design-file-input');
    const urlInput = document.getElementById('design-image-url');
    const previewWrap = document.getElementById('image-preview-wrap');
    const previewImg = document.getElementById('preview-img');
    const previewFilename = document.getElementById('preview-filename');
    const progressText = document.getElementById('upload-progress-text');

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
      dropzone.addEventListener(eventName, e => {
        e.preventDefault();
        e.stopPropagation();
      }, false);
    });

    ['dragenter', 'dragover'].forEach(eventName => {
      dropzone.addEventListener(eventName, () => dropzone.classList.add('dragover'), false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
      dropzone.addEventListener(eventName, () => dropzone.classList.remove('dragover'), false);
    });

    dropzone.addEventListener('drop', e => {
      const files = e.dataTransfer.files;
      if (files && files.length > 0) {
        uploadDesignFile(files[0]);
      }
    });

    fileInput.addEventListener('change', e => {
      if (e.target.files && e.target.files.length > 0) {
        uploadDesignFile(e.target.files[0]);
      }
    });

    function uploadDesignFile(file) {
      if (!file.type.startsWith('image/')) {
        alert('Please select a valid image file (PNG, JPG, WebP, GIF, SVG).');
        return;
      }

      progressText.style.display = 'block';
      const formData = new FormData();
      formData.append('file', file);
      formData.append('type', 'designs');

      fetch('api_upload_image.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        progressText.style.display = 'none';
        if (data.error) {
          alert('Upload Error: ' + data.error);
          return;
        }
        urlInput.value = data.filename || data.url;
        previewImg.src = data.url;
        previewFilename.textContent = data.filename || 'Uploaded Artwork';
        previewWrap.style.display = 'block';
      })
      .catch(err => {
        progressText.style.display = 'none';
        alert('Upload failed. Please try again.');
        console.error(err);
      });
    }

    function clearDesignImage() {
      urlInput.value = '';
      fileInput.value = '';
      previewWrap.style.display = 'none';
    }
  </script>
  <?php adminDataTablesFooter(); ?>
</body>
</html>
