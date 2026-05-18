<?php $pageTitle = 'Application Tracking — TalentBridge'; ?>
<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
    <h1>📊 <?= t('applications_tab') ?></h1>
    <a href="<?= BASE_URL ?>/employer/dashboard" class="btn btn-outline"><?= t('back') ?></a>
</div>

<!-- Job selector + CSV export -->
<div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap">
    <form method="GET" action="<?= BASE_URL ?>/dashboard/employer" style="display:flex;gap:.8rem;align-items:center">
        <select name="job_id" onchange="this.form.submit()" style="min-width:280px">
            <?php foreach ($jobs as $j): ?>
                <option value="<?= $j['id'] ?>" <?= $j['id']==$selectedJobId?'selected':'' ?>>
                    <?= e($j['title']) ?> (<?= (int)$j['application_count'] ?> apps)
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if ($selectedJobId && !empty($applications)): ?>
        <a href="<?= BASE_URL ?>/dashboard/employer?job_id=<?= $selectedJobId ?>&export=1"
           class="btn btn-outline btn-sm"><?= t('export_csv') ?></a>
    <?php endif; ?>
    <?php if ($selectedJob && $selectedJob['blind_review']): ?>
        <span style="color:var(--accent2);font-size:.85rem">🎭 Blind review mode active — names hidden until Shortlisted</span>
    <?php endif; ?>
</div>

<!-- View toggle: Table / Kanban -->
<div class="tabs" style="margin-bottom:1.5rem">
    <div class="tab active" id="tab-table-btn" onclick="showView('table')"><?= t('applications_tab') ?></div>
    <div class="tab" id="tab-kanban-btn" onclick="showView('kanban')"><?= t('kanban_tab') ?></div>
</div>

<?php if ($selectedJobId && !empty($applications)): ?>

<!-- ── TABLE VIEW ── -->
<div id="view-table">
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Applicant</th>
            <th>Headline</th>
            <th>Skills</th>
            <th>Applied</th>
            <th>Cover Letter</th>
            <th>Resume</th>
            <th>Interview</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($applications as $app):
        // BUG #4 FIX: $loop_i must be initialised before use. We track it here
        // so blind-mode shows stable "Applicant #1, #2…" labels.
        static $loop_i = 1;
        $blind      = !empty($selectedJob['blind_review']) && !in_array($app['status'], ['Shortlisted','Interviewed']);
        $dispName   = $blind ? 'Applicant #' . $loop_i++ : $app['seeker_name'];
        $dispEmail  = $blind ? '—' : $app['seeker_email'];
    ?>
    <tr id="row-<?= $app['id'] ?>">
        <td>
            <strong><?= e($dispName) ?></strong><br>
            <span style="color:var(--muted);font-size:.8rem"><?= e($dispEmail) ?></span>
        </td>
        <td style="font-size:.85rem"><?= e($app['headline']??'—') ?></td>
        <td style="font-size:.78rem;color:var(--muted);max-width:130px">
            <?= e(mb_substr($app['skills']??'—',0,60)) ?>
        </td>
        <td style="color:var(--muted);font-size:.82rem"><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
        <td style="max-width:180px;font-size:.8rem">
            <div style="max-height:48px;overflow:hidden;color:var(--muted)" title="<?= e($app['cover_letter']??'') ?>">
                <?= e(mb_substr($app['cover_letter']??'',0,100)) ?>…
            </div>
        </td>
        <td>
            <?php if ($app['resume_path']): ?>
                <a href="<?= UPLOAD_URL.e($app['resume_path']) ?>" target="_blank" class="btn btn-sm btn-outline">📄</a>
            <?php else: ?>—<?php endif; ?>
        </td>
        <td>
            <?php if (!empty($app['interview_at'])): ?>
                <span class="interview-badge">📅 <?= date('M j g:ia', strtotime($app['interview_at'])) ?></span>
            <?php else: ?>
                <button class="btn btn-sm btn-outline"
                        onclick="openInterviewModal(<?= $app['id'] ?>, '<?= e(addslashes($blind?'Applicant':'('.$app['seeker_name'].')')) ?>')">
                    📅 Schedule
                </button>
            <?php endif; ?>
        </td>
        <td>
            <select class="status-select" onchange="updateStatus(<?= $app['id'] ?>, this.value, this)">
                <?php foreach(['Submitted','Reviewed','Shortlisted','Interviewed','Rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= $app['status']===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <span class="badge badge-<?= strtolower($app['status']) ?>" id="badge-<?= $app['id'] ?>"
                  style="display:block;text-align:center;margin-top:.3rem">
                <?= $app['status'] ?>
            </span>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</div>

<!-- ── KANBAN VIEW ── -->
<div id="view-kanban" style="display:none">
<?php
$columns = ['Submitted'=>[],'Reviewed'=>[],'Shortlisted'=>[],'Interviewed'=>[],'Rejected'=>[]];
$loopIdx = 1;
foreach ($applications as $app) $columns[$app['status']][] = $app;
$colColors = ['Submitted'=>'#4f8ef7','Reviewed'=>'#f59e0b','Shortlisted'=>'#22c55e','Interviewed'=>'#7c5cfa','Rejected'=>'#ef4444'];
?>
<div class="kanban-board">
<?php foreach ($columns as $status => $cards): ?>
<div class="kanban-col" data-status="<?= $status ?>"
     ondragover="event.preventDefault();this.classList.add('drag-over')"
     ondragleave="this.classList.remove('drag-over')"
     ondrop="dropCard(event,'<?= $status ?>')">
    <div class="kanban-col-header">
        <span style="color:<?= $colColors[$status] ?>"><?= $status ?></span>
        <span style="background:<?= $colColors[$status]?>22;color:<?= $colColors[$status]?>;
                     padding:.1rem .5rem;border-radius:12px;font-size:.75rem">
            <?= count($cards) ?>
        </span>
    </div>
    <?php foreach ($cards as $idx => $card):
        $blind   = !empty($selectedJob['blind_review']) && !in_array($card['status'],['Shortlisted','Interviewed']);
        $dispN   = $blind ? 'Applicant' : $card['seeker_name'];
    ?>
    <div class="kanban-card"
         draggable="true"
         data-id="<?= $card['id'] ?>"
         ondragstart="dragStart(event,<?= $card['id'] ?>)">
        <div style="font-weight:600;font-size:.85rem"><?= e($dispN) ?></div>
        <div style="color:var(--muted);font-size:.78rem;margin-top:.2rem"><?= e($card['headline']??'') ?></div>
        <?php if (!empty($card['interview_at'])): ?>
            <div class="interview-badge" style="margin-top:.4rem;display:inline-block">
                📅 <?= date('M j g:ia', strtotime($card['interview_at'])) ?>
            </div>
        <?php endif; ?>
        <?php if ($card['resume_path']): ?>
            <a href="<?= UPLOAD_URL.e($card['resume_path']) ?>" target="_blank"
               style="font-size:.75rem;color:var(--accent);display:block;margin-top:.3rem">📄 Resume</a>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
</div>

<!-- Funnel Chart -->
<div class="chart-area" style="margin-top:1.5rem">
    <h3>Application Funnel</h3>
    <canvas id="funnelChart" height="100"></canvas>
</div>

<!-- Interview Modal -->
<div id="interview-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:1000;align-items:center;justify-content:center">
    <div style="background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:2rem;width:380px;max-width:90vw">
        <h3 style="margin-bottom:1.2rem">📅 <?= t('schedule_interview') ?></h3>
        <p id="modal-applicant-name" style="color:var(--muted);margin-bottom:1rem;font-size:.9rem"></p>
        <form method="POST" action="<?= BASE_URL ?>/dashboard/employer?job_id=<?= $selectedJobId ?>">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="schedule_app_id" id="modal-app-id">
            <div class="form-group">
                <label>Date & Time</label>
                <input type="datetime-local" name="interview_datetime" required
                       min="<?= date('Y-m-d\TH:i') ?>">
            </div>
            <div class="form-group">
                <label>Notes (optional)</label>
                <textarea name="interview_notes" rows="3" placeholder="Zoom link, instructions…"></textarea>
            </div>
            <div style="display:flex;gap:.8rem">
                <button type="submit" class="btn btn-primary">Schedule</button>
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($selectedJobId): ?>
<div class="card" style="text-align:center;padding:3rem;color:var(--muted)">
    <div style="font-size:3rem;margin-bottom:1rem">📭</div>
    <p>No applications yet for this job.</p>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const BASE = '<?= BASE_URL ?>';
const csrf = '<?= csrfToken() ?>';

// View toggle
function showView(v) {
    document.getElementById('view-table').style.display  = v==='table'  ? 'block' : 'none';
    document.getElementById('view-kanban').style.display = v==='kanban' ? 'block' : 'none';
    document.getElementById('tab-table-btn').className   = 'tab'  + (v==='table'  ? ' active' : '');
    document.getElementById('tab-kanban-btn').className  = 'tab'  + (v==='kanban' ? ' active' : '');
}

// AJAX status update with email notification
async function updateStatus(appId, status, sel) {
    const res  = await fetch(`${BASE}/api/applications/${appId}`, {
        method: 'PUT',
        headers: {'Content-Type':'application/json','X-CSRF-Token':csrf},
        body: JSON.stringify({status})
    });
    const data = await res.json();
    if (data.ok) {
        const badge = document.getElementById(`badge-${appId}`);
        if (badge) { badge.textContent = status; badge.className = `badge badge-${status.toLowerCase()}`; }
    }
}

// Kanban drag-and-drop
let draggedId = null;
function dragStart(e, id) { draggedId = id; e.target.classList.add('dragging'); }
async function dropCard(e, newStatus) {
    e.preventDefault();
    document.querySelectorAll('.kanban-col').forEach(c=>c.classList.remove('drag-over'));
    if (!draggedId) return;
    const card = document.querySelector(`[data-id="${draggedId}"]`);
    if (card) e.currentTarget.appendChild(card);
    await updateStatus(draggedId, newStatus, null);
    draggedId = null;
    document.querySelectorAll('.dragging').forEach(el=>el.classList.remove('dragging'));
}

// Interview modal
function openInterviewModal(appId, name) {
    document.getElementById('modal-app-id').value         = appId;
    document.getElementById('modal-applicant-name').textContent = 'Scheduling for: ' + name;
    document.getElementById('interview-modal').style.display = 'flex';
}
function closeModal() { document.getElementById('interview-modal').style.display = 'none'; }
document.getElementById('interview-modal')?.addEventListener('click', e => { if (e.target===e.currentTarget) closeModal(); });

// Chart.js funnel
<?php if (!empty($funnelData)): ?>
const labels = <?= json_encode(array_column($funnelData,'status')) ?>;
const counts = <?= json_encode(array_column($funnelData,'count')) ?>;
const palette = {Submitted:'#4f8ef7',Reviewed:'#f59e0b',Shortlisted:'#22c55e',Interviewed:'#7c5cfa',Rejected:'#ef4444'};
new Chart(document.getElementById('funnelChart'), {
    type: 'bar',
    data: {
        labels,
        datasets:[{
            label:'Applications', data:counts,
            backgroundColor: labels.map(l=>(palette[l]||'#6b7a99')+'44'),
            borderColor:     labels.map(l=>(palette[l]||'#6b7a99')),
            borderWidth:2, borderRadius:6
        }]
    },
    options:{
        indexAxis:'y', responsive:true,
        plugins:{legend:{display:false}},
        scales:{
            x:{grid:{color:'#2a3040'},ticks:{color:'#6b7a99',precision:0}},
            y:{grid:{display:false},ticks:{color:'#e2e8f0',font:{weight:'600'}}}
        }
    }
});
<?php endif; ?>
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
