<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
requireLogin('admin');

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $code   = trim($_POST['code']);
        $name   = trim($_POST['name']);
        $desc   = trim($_POST['description']);
        $status = $_POST['status'];

        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO courses (code, name, description, status) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $code, $name, $desc, $status);
            $stmt->execute();
            $msg = 'success:Course added successfully.';
        } else {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE courses SET code=?, name=?, description=?, status=? WHERE id=?");
            $stmt->bind_param('ssssi', $code, $name, $desc, $status, $id);
            $stmt->execute();
            $msg = 'success:Course updated successfully.';
        }
        $stmt->close();
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM courses WHERE id=$id");
        $msg = 'success:Course deleted.';
    }
}

$courses = $conn->query("SELECT * FROM courses ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$total_active   = count(array_filter($courses, fn($c) => $c['status'] === 'active'));
$total_inactive = count(array_filter($courses, fn($c) => $c['status'] === 'inactive'));

open_layout('Courses', 'courses');
[$type, $text] = $msg ? explode(':', $msg, 2) : ['', ''];
?>

<style>
.courses-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 24px;
}
.summary-card {
    background: #fff;
    border: 1px solid #e8e8e8;
    border-radius: 12px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
}
.summary-icon {
    width: 42px; height: 42px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.summary-label { font-size: 11px; font-weight: 600; color: #888; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 3px; }
.summary-value { font-size: 24px; font-weight: 700; color: #111; line-height: 1; }

.course-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.course-card {
    background: #fff;
    border: 1px solid #e8e8e8;
    border-radius: 12px;
    overflow: hidden;
    transition: box-shadow 0.15s, transform 0.15s;
}
.course-card:hover {
    box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    transform: translateY(-1px);
}
.course-card-top {
    padding: 18px 18px 14px;
    border-bottom: 1px solid #f5f5f5;
}
.course-code-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}
.course-code {
    font-size: 12px;
    font-weight: 700;
    color: #111;
    background: #f5f5f5;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    padding: 3px 10px;
    font-family: monospace;
    letter-spacing: .03em;
}
.course-name {
    font-size: 15px;
    font-weight: 700;
    color: #111;
    margin-bottom: 6px;
    line-height: 1.3;
}
.course-desc {
    font-size: 12px;
    color: #888;
    line-height: 1.5;
    min-height: 36px;
}
.course-card-bottom {
    padding: 12px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #fafafa;
}
.badge-active   { background: #111; color: #fff; font-size: 10px; font-weight: 700; padding: 3px 10px; border-radius: 999px; text-transform: uppercase; letter-spacing: .06em; }
.badge-inactive { background: #e8e8e8; color: #888; font-size: 10px; font-weight: 700; padding: 3px 10px; border-radius: 999px; text-transform: uppercase; letter-spacing: .06em; }

.empty-state {
    grid-column: 1/-1;
    text-align: center;
    padding: 60px 20px;
    color: #aaa;
    background: #fff;
    border: 1px solid #e8e8e8;
    border-radius: 12px;
}
.empty-state i { font-size: 40px; display: block; margin-bottom: 12px; opacity: .4; }
.empty-state p { font-size: 14px; margin-bottom: 16px; }
</style>

<div class="page-header">
    <div>
        <h1>Courses</h1>
        <p><?= count($courses) ?> course(s) total</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addModal')" style="gap:6px">
        <i class="ti ti-plus" style="font-size:15px"></i> Add Course
    </button>
</div>

<?php if ($text): ?>
<div class="alert alert-<?= $type ?>"><?= htmlspecialchars($text) ?></div>
<?php endif; ?>

<div class="courses-summary">
    <div class="summary-card">
        <div class="summary-icon" style="background:#f5f5f5">
            <i class="ti ti-books" style="font-size:22px;color:#333"></i>
        </div>
        <div>
            <div class="summary-label">Total Courses</div>
            <div class="summary-value"><?= count($courses) ?></div>
        </div>
    </div>
    <div class="summary-card">
        <div class="summary-icon" style="background:#f0fdf4">
            <i class="ti ti-circle-check" style="font-size:22px;color:#2e7d32"></i>
        </div>
        <div>
            <div class="summary-label">Active</div>
            <div class="summary-value"><?= $total_active ?></div>
        </div>
    </div>
    <div class="summary-card">
        <div class="summary-icon" style="background:#fafafa">
            <i class="ti ti-circle-x" style="font-size:22px;color:#888"></i>
        </div>
        <div>
            <div class="summary-label">Inactive</div>
            <div class="summary-value"><?= $total_inactive ?></div>
        </div>
    </div>
</div>

<div class="course-grid">
    <?php if (empty($courses)): ?>
    <div class="empty-state">
        <i class="ti ti-books"></i>
        <p>No courses yet. Add your first course to get started.</p>
        <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Course</button>
    </div>
    <?php else: ?>
    <?php foreach ($courses as $c): ?>
    <div class="course-card">
        <div class="course-card-top">
            <div class="course-code-row">
                <span class="course-code"><?= htmlspecialchars($c['code']) ?></span>
                <span class="<?= $c['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                    <?= $c['status'] ?>
                </span>
            </div>
            <div class="course-name"><?= htmlspecialchars($c['name']) ?></div>
            <div class="course-desc"><?= $c['description'] ? htmlspecialchars($c['description']) : '<span style="color:#ccc;font-style:italic">No description provided.</span>' ?></div>
        </div>
        <div class="course-card-bottom">
            <div style="font-size:11px;color:#bbb">
                <i class="ti ti-calendar" style="font-size:12px;vertical-align:-1px"></i>
                <?= date('M d, Y', strtotime($c['created_at'])) ?>
            </div>
            <div style="display:flex;gap:6px">
                <button class="btn btn-secondary btn-sm" onclick="editCourse(<?= htmlspecialchars(json_encode($c)) ?>)" style="gap:4px">
                    <i class="ti ti-edit" style="font-size:13px"></i> Edit
                </button>
                <form method="POST" onsubmit="return confirm('Delete this course?')" style="display:inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" style="gap:4px">
                        <i class="ti ti-trash" style="font-size:13px"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<div id="addModal" class="modal-overlay" style="display:none">
    <div class="modal">
        <h2>Add Course</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Course Code</label>
                    <input type="text" name="code" class="form-control" placeholder="e.g. CS101" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Course Name</label>
                <input type="text" name="name" class="form-control" placeholder="Full course name" required>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Short description (optional)"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Course</button>
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="modal-overlay" style="display:none">
    <div class="modal">
        <h2>Edit Course</h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Course Code</label>
                    <input type="text" name="code" id="edit_code" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Course Name</label>
                <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" id="edit_desc" class="form-control" rows="3"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Course</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
function editCourse(c) {
    document.getElementById('edit_id').value     = c.id;
    document.getElementById('edit_code').value   = c.code;
    document.getElementById('edit_name').value   = c.name;
    document.getElementById('edit_desc').value   = c.description;
    document.getElementById('edit_status').value = c.status;
    openModal('editModal');
}
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});
</script>
<?php close_layout(); ?>